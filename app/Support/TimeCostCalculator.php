<?php

namespace App\Support;

use App\Enums\DayType;
use App\Enums\HolidayKind;
use App\Enums\TimeEntryStatus;
use App\Models\CompanySetting;
use App\Models\EmployeeRate;
use App\Models\Holiday;
use App\Models\TimeEntry;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * NƠI DUY NHẤT chứa quy tắc tính giờ thường / làm thêm / hệ số / thành tiền (KT-09, CLAUDE.md quy tắc 4).
 *
 * - Loại ngày: ngày lễ → Holiday (× hệ số lễ, kể cả lễ rơi vào cuối tuần); ngày nghỉ bù, Thứ Bảy, Chủ nhật
 *   → Weekend (× hệ số cuối tuần); còn lại → Weekday.
 * - Ngày thường: "giờ chuẩn" (mặc định 8) tính trên TỔNG giờ của người đó trong ngày, cộng mọi dự án.
 *   Các dòng xếp theo thời điểm nhập: phần nằm trong giờ chuẩn là giờ thường (× 1), phần sau là làm thêm.
 *   Cuối tuần, ngày lễ: mọi giờ là làm thêm.
 * - Dòng bị trả lại không tính vào tổng giờ của ngày. Dòng đã duyệt giữ nguyên tiền nhưng vẫn chiếm chỗ trong ngày.
 * - Chỉ tính lại dòng CHƯA duyệt. Chưa có đơn giá vào ngày làm: rate_id rỗng, thành tiền 0 (không duyệt được).
 * - Thành tiền = đơn giá × (giờ thường + giờ làm thêm × hệ số), làm tròn đến đơn vị tiền.
 *
 * Bên trong tính bằng số nguyên (giờ và hệ số nhân 100) để không có sai số số thực.
 * Tính lại chạy ngay khi lưu (KT-08, bản đầu); muốn chuyển sang hàng đợi thì sửa ở recalculateUnapproved().
 */
class TimeCostCalculator
{
    public function dayType(CarbonInterface|string $date): DayType
    {
        $day = CarbonImmutable::parse($date);
        $kind = Holiday::query()->whereDate('holiday_date', $day->toDateString())->first()?->kind;

        return match (true) {
            $kind === HolidayKind::Holiday => DayType::Holiday,
            $kind === HolidayKind::Compensatory, $day->isWeekend() => DayType::Weekend,
            default => DayType::Weekday,
        };
    }

    /**
     * Tính lại mọi dòng chưa duyệt (trạng thái Chờ duyệt) của một người trong một ngày.
     */
    public function recalculateDay(int $userId, CarbonInterface|string $date): void
    {
        $day = CarbonImmutable::parse($date)->toDateString();
        $settings = $this->settings();
        $type = $this->dayType($day);
        $rate = EmployeeRate::query()->where('user_id', $userId)->activeOn($day)->orderByDesc('effective_from')->first();

        DB::transaction(function () use ($userId, $day, $settings, $type, $rate) {
            $entries = TimeEntry::query()
                ->where('user_id', $userId)
                ->whereDate('work_date', $day)
                ->where('status', '!=', TimeEntryStatus::Rejected)
                ->orderBy('created_at')->orderBy('id')
                ->lockForUpdate()
                ->get();

            $before = 0; // giờ × 100 đã có trong ngày, trước dòng đang xét
            foreach ($entries as $entry) {
                $hours = self::toHundredths($entry->hours);

                if ($entry->status === TimeEntryStatus::Submitted) {
                    [$regular, $overtime, $multiplier] = $this->split($type, $before, $hours, $settings);
                    $hourlyRate = $rate?->hourly_rate ?? 0;

                    $entry->forceFill([
                        'day_type' => $type,
                        'regular_hours' => $regular / 100,
                        'overtime_hours' => $overtime / 100,
                        'multiplier' => $multiplier / 100,
                        'rate_id' => $rate?->id,
                        'hourly_rate' => $hourlyRate,
                        'cost_amount' => self::cost($hourlyRate, $regular, $overtime, $multiplier),
                    ])->saveQuietly();
                }

                $before += $hours;
            }
        });
    }

    /**
     * Tính lại mọi dòng chưa duyệt (lọc theo người, khoảng ngày) — dùng khi đổi ngày lễ, đơn giá, hệ số.
     * Trả về số cặp (người, ngày) đã tính lại.
     */
    public function recalculateUnapproved(?int $userId = null, CarbonInterface|string|null $from = null, CarbonInterface|string|null $to = null): int
    {
        $pairs = TimeEntry::query()
            ->where('status', TimeEntryStatus::Submitted)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($from, fn ($q) => $q->whereDate('work_date', '>=', CarbonImmutable::parse($from)->toDateString()))
            ->when($to, fn ($q) => $q->whereDate('work_date', '<=', CarbonImmutable::parse($to)->toDateString()))
            ->select('user_id', 'work_date')->distinct()
            ->get();

        foreach ($pairs as $pair) {
            $this->recalculateDay($pair->user_id, $pair->work_date);
        }

        return $pairs->count();
    }

    /**
     * Xem trước một dòng sắp nhập (hoặc đang sửa, bỏ qua dòng $ignoreEntryId) như thể nhập sau cùng trong ngày.
     *
     * @return array{day_type: DayType, hours_before: float, regular: float, overtime: float, multiplier: float, hourly_rate: ?int, cost: int}
     */
    public function preview(int $userId, CarbonInterface|string $date, float $hours, ?int $ignoreEntryId = null): array
    {
        $day = CarbonImmutable::parse($date)->toDateString();
        $settings = $this->settings();
        $type = $this->dayType($day);
        $rate = EmployeeRate::query()->where('user_id', $userId)->activeOn($day)->orderByDesc('effective_from')->first();

        $before = (int) TimeEntry::query()
            ->where('user_id', $userId)
            ->whereDate('work_date', $day)
            ->where('status', '!=', TimeEntryStatus::Rejected)
            ->when($ignoreEntryId, fn ($q) => $q->whereKeyNot($ignoreEntryId))
            ->get(['hours'])
            ->sum(fn (TimeEntry $e) => self::toHundredths($e->hours));

        [$regular, $overtime, $multiplier] = $this->split($type, $before, self::toHundredths($hours), $settings);

        return [
            'day_type' => $type,
            'hours_before' => $before / 100.0,
            'regular' => $regular / 100.0,
            'overtime' => $overtime / 100.0,
            'multiplier' => $multiplier / 100.0,
            'hourly_rate' => $rate?->hourly_rate,
            'cost' => self::cost($rate?->hourly_rate ?? 0, $regular, $overtime, $multiplier),
        ];
    }

    /**
     * Thành tiền, làm tròn đến đơn vị tiền. Giờ và hệ số tính bằng phần trăm (3,5 giờ = 350; × 1,5 = 150).
     */
    public static function cost(int $hourlyRate, int $regular, int $overtime, int $multiplier): int
    {
        $units = $regular * 100 + $overtime * $multiplier; // giờ quy đổi × 10.000

        return intdiv($hourlyRate * $units + 5000, 10000);
    }

    /**
     * Chia giờ của một dòng thành [giờ thường, giờ làm thêm, hệ số], cùng đơn vị × 100.
     *
     * @param  array{standard: int, weekday: int, weekend: int, holiday: int}  $settings
     * @return array{0: int, 1: int, 2: int}
     */
    private function split(DayType $type, int $before, int $hours, array $settings): array
    {
        return match ($type) {
            DayType::Holiday => [0, $hours, $settings['holiday']],
            DayType::Weekend => [0, $hours, $settings['weekend']],
            DayType::Weekday => (function () use ($before, $hours, $settings) {
                $regular = min($hours, max(0, $settings['standard'] - $before));

                return [$regular, $hours - $regular, $settings['weekday']];
            })(),
        };
    }

    /** @return array{standard: int, weekday: int, weekend: int, holiday: int} */
    private function settings(): array
    {
        $s = CompanySetting::query()->first();

        return [
            'standard' => self::toHundredths($s?->standard_daily_hours ?? 8),
            'weekday' => self::toHundredths($s?->ot_weekday_multiplier ?? 1.5),
            'weekend' => self::toHundredths($s?->ot_weekend_multiplier ?? 2),
            'holiday' => self::toHundredths($s?->ot_holiday_multiplier ?? 3),
        ];
    }

    private static function toHundredths(string|int|float $value): int
    {
        return (int) round(((float) $value) * 100);
    }
}

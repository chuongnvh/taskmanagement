<?php

namespace App\Actions\Holidays;

use App\Enums\HolidayKind;
use App\Enums\PermissionCode;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Holiday;
use App\Models\Task;
use App\Models\User;
use App\Support\TimeCostCalculator;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * F-HOL-01 Thiết lập ngày lễ (chỉ Quản lý, admin.manage): thêm, sửa, xóa ngày lễ và ngày nghỉ bù, sao chép lễ lặp lại.
 *
 * Quy tắc (database.md mục holidays):
 * - Không trùng ngày đã có (holiday_date duy nhất).
 * - Ngày nghỉ bù: Thứ Hai đến Thứ Sáu, không lặp lại, trỏ về đúng một ngày lễ (mỗi ngày lễ một ngày nghỉ bù).
 *   Khi thêm, ngày lễ được bù phải rơi vào Thứ Bảy, Chủ nhật và chưa có nghỉ bù.
 * - Xóa ngày lễ thì xóa luôn ngày nghỉ bù đi kèm (ON DELETE CASCADE).
 * - Sau mỗi thay đổi: tính lại planned_days của việc chưa xong (trừ việc đã sửa tay trọng số, trừ quá trình đã đóng)
 *   có khoảng ngày chứa ngày bị đổi, và tính lại giờ CHƯA DUYỆT của các ngày đó. Ghi nhật ký holiday.*.
 */
class ManageHolidays
{
    public function __construct(private TimeCostCalculator $calculator) {}

    /** Thêm ngày lễ. */
    public function addHoliday(User $actor, ?string $date, ?string $name, bool $repeats): Holiday
    {
        $this->authorize($actor);
        [$day, $title] = $this->validDateAndName($date, $name, 'fDate', 'fName');

        return DB::transaction(function () use ($actor, $day, $title, $repeats) {
            $this->ensureFree($day, 'fDate');
            $holiday = Holiday::create([
                'holiday_date' => $day, 'name' => $title, 'repeats_yearly' => $repeats,
                'kind' => HolidayKind::Holiday, 'created_by' => $actor->id,
            ]);
            $this->afterChange([$day]);
            ActivityLog::record('holiday.create', $holiday, self::snapshot($holiday), actor: $actor);

            return $holiday;
        });
    }

    /** Thêm ngày nghỉ bù cho một ngày lễ rơi vào cuối tuần (nút "Đặt nghỉ bù vào …" hoặc thêm tay). */
    public function addCompensatory(User $actor, ?int $holidayId, ?string $date, ?string $name = null): Holiday
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $holidayId, $date, $name) {
            $target = $holidayId ? Holiday::query()->lockForUpdate()->find($holidayId) : null;
            if ($target === null || $target->kind !== HolidayKind::Holiday || ! $target->holiday_date->isWeekend()) {
                throw ValidationException::withMessages(['fOf' => __('holiday.errors.compensatory_target')]);
            }
            if ($target->compensatoryDay()->exists()) {
                throw ValidationException::withMessages(['fOf' => __('holiday.errors.already_compensated')]);
            }

            $name = trim((string) $name) !== '' ? $name : __('holiday.compensatory_name', ['name' => $target->name]);
            [$day, $title] = $this->validDateAndName($date, $name, 'fDate', 'fName');
            $this->ensureFree($day, 'fDate');
            $this->ensureWeekday($day, 'fDate');

            $comp = Holiday::create([
                'holiday_date' => $day, 'name' => $title, 'repeats_yearly' => false,
                'kind' => HolidayKind::Compensatory, 'compensates_holiday_id' => $target->id, 'created_by' => $actor->id,
            ]);
            $this->afterChange([$day]);
            ActivityLog::record('holiday.create', $comp, self::snapshot($comp), actor: $actor);

            return $comp;
        });
    }

    /** Sửa ngày, tên, cờ lặp lại (ngày nghỉ bù không lặp lại). Ngày nghỉ bù đi kèm ngày lễ vẫn gắn với nó. */
    public function update(User $actor, Holiday $holiday, ?string $date, ?string $name, bool $repeats): Holiday
    {
        $this->authorize($actor);
        [$day, $title] = $this->validDateAndName($date, $name, 'eDate', 'eName');

        return DB::transaction(function () use ($actor, $holiday, $day, $title, $repeats) {
            $holiday = Holiday::query()->lockForUpdate()->findOrFail($holiday->id);
            $old = $holiday->holiday_date->toDateString();
            if ($day !== $old) {
                $this->ensureFree($day, 'eDate');
            }
            $isComp = $holiday->kind === HolidayKind::Compensatory;
            if ($isComp) {
                $this->ensureWeekday($day, 'eDate');
            }

            $before = self::snapshot($holiday);
            $holiday->update(['holiday_date' => $day, 'name' => $title, 'repeats_yearly' => $isComp ? false : $repeats]);
            $this->afterChange([$old, $day]);
            ActivityLog::record('holiday.update', $holiday, ['before' => $before, 'after' => self::snapshot($holiday)], actor: $actor);

            return $holiday;
        });
    }

    /** Xóa (hẳn) một ngày; xóa ngày lễ thì ngày nghỉ bù đi kèm cũng bị xóa. Trả về số ngày đã xóa. */
    public function delete(User $actor, Holiday $holiday): int
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $holiday) {
            $holiday = Holiday::query()->lockForUpdate()->findOrFail($holiday->id);
            $comp = $holiday->compensatoryDay()->first();
            $dates = array_filter([$holiday->holiday_date->toDateString(), $comp?->holiday_date->toDateString()]);

            $data = self::snapshot($holiday) + ['compensatory' => $comp ? self::snapshot($comp) : null];
            $holiday->delete(); // ON DELETE CASCADE xóa ngày nghỉ bù
            $this->afterChange($dates);
            ActivityLog::record('holiday.delete', $holiday, $data, actor: $actor);

            return count($dates);
        });
    }

    /**
     * Sao chép lễ lặp lại của năm $year sang năm sau (không chép nghỉ bù; bỏ qua ngày đã có).
     *
     * @return array{copied: int, weekend: int}
     */
    public function copyRepeating(User $actor, int $year): array
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($actor, $year) {
            $next = $year + 1;
            $sources = Holiday::query()->where('kind', HolidayKind::Holiday)->where('repeats_yearly', true)
                ->whereYear('holiday_date', $year)->orderBy('holiday_date')->get();
            $taken = Holiday::query()->whereYear('holiday_date', $next)->pluck('holiday_date')
                ->map(fn ($d) => $d->toDateString())->flip();

            $copied = collect();
            foreach ($sources as $h) {
                $md = $h->holiday_date->format('m-d');
                if ($md === '02-29' || $taken->has("{$next}-{$md}")) {
                    continue;
                }
                $copied->push(Holiday::create([
                    'holiday_date' => "{$next}-{$md}", 'name' => $h->name, 'repeats_yearly' => true,
                    'kind' => HolidayKind::Holiday, 'created_by' => $actor->id,
                ]));
            }

            $dates = $copied->map(fn (Holiday $h) => $h->holiday_date->toDateString())->all();
            if ($dates !== []) {
                $this->afterChange($dates);
                ActivityLog::record('holiday.copy', null, ['from_year' => $year, 'to_year' => $next, 'dates' => $dates], actor: $actor);
            }

            return ['copied' => count($dates), 'weekend' => $copied->filter(fn (Holiday $h) => $h->holiday_date->isWeekend())->count()];
        });
    }

    /** Ngày nghỉ bù gợi ý: ngày làm việc đầu tiên sau ngày lễ, bỏ qua cuối tuần và ngày đã có trong danh sách. */
    public static function suggestCompensatory(Holiday $holiday): string
    {
        $from = $holiday->holiday_date->toImmutable();
        $taken = Holiday::query()->whereBetween('holiday_date', [$from->toDateString(), $from->addDays(40)->toDateString()])
            ->pluck('holiday_date')->map(fn ($d) => $d->toDateString())->flip();

        $day = $from->addDay();
        while ($day->isWeekend() || $taken->has($day->toDateString())) {
            $day = $day->addDay();
        }

        return $day->toDateString();
    }

    // ------------------------------------------------------------------

    private function authorize(User $actor): void
    {
        Gate::forUser($actor)->authorize(PermissionCode::AdminManage->value);
    }

    /** @return array{0: string, 1: string} ngày Y-m-d và tên đã cắt khoảng trắng */
    private function validDateAndName(?string $date, ?string $name, string $dateKey, string $nameKey): array
    {
        $errors = [];
        $day = null;
        try {
            $day = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? CarbonImmutable::createFromFormat('!Y-m-d', $date) : null;
        } catch (\Throwable) {
            $day = null;
        }
        if ($day === null || $day->format('Y-m-d') !== $date) {
            $errors[$dateKey] = __('holiday.errors.date');
        }
        $title = trim((string) $name);
        if ($title === '') {
            $errors[$nameKey] = __('holiday.errors.name');
        } elseif (mb_strlen($title) > 100) {
            $errors[$nameKey] = __('holiday.errors.name_long');
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [$date, $title];
    }

    private function ensureFree(string $day, string $key): void
    {
        if (Holiday::query()->whereDate('holiday_date', $day)->exists()) {
            throw ValidationException::withMessages([$key => __('holiday.errors.duplicate')]);
        }
    }

    private function ensureWeekday(string $day, string $key): void
    {
        if (CarbonImmutable::parse($day)->isWeekend()) {
            throw ValidationException::withMessages([$key => __('holiday.errors.compensatory_weekend')]);
        }
    }

    /**
     * Ảnh hưởng khi thay đổi: tính lại số ngày làm việc (trọng số tự động) của việc chưa xong có khoảng ngày
     * chứa một trong các ngày; tính lại giờ chưa duyệt của các ngày đó.
     *
     * @param  array<int, string>  $dates
     */
    private function afterChange(array $dates): void
    {
        $dates = array_values(array_unique($dates));

        Task::query()
            ->whereNull('weight_override')
            ->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Cancelled->value])
            ->whereHas('process', fn ($q) => $q->whereNull('locked_at'))
            ->whereNotNull('start_date')->whereNotNull('due_date')
            ->where(function ($q) use ($dates) {
                foreach ($dates as $d) {
                    $q->orWhere(fn ($w) => $w->whereDate('start_date', '<=', $d)->whereDate('due_date', '>=', $d));
                }
            })
            ->each(function (Task $task) {
                $days = WorkingDays::count($task->start_date, $task->due_date);
                if ($days !== (int) $task->planned_days) {
                    $task->planned_days = $days;
                    $task->saveQuietly();
                }
            });

        foreach ($dates as $d) {
            $this->calculator->recalculateUnapproved(null, $d, $d);
        }
    }

    private static function snapshot(Holiday $h): array
    {
        return [
            'date' => $h->holiday_date->toDateString(),
            'name' => $h->name,
            'repeats_yearly' => (bool) $h->repeats_yearly,
            'kind' => $h->kind->value,
            'compensates_holiday_id' => $h->compensates_holiday_id,
        ];
    }
}

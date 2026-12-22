<?php

namespace App\Actions\Time;

use App\Enums\PermissionCode;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\User;
use App\Support\TimeCostCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * F-COST-01 thẻ "Hệ số và loại tiền": lưu số giờ chuẩn một ngày và ba hệ số làm thêm (chỉ Quản lý).
 * Lưu xong tính lại mọi dòng giờ CHƯA DUYỆT (giờ đã duyệt giữ nguyên chi phí); ghi nhật ký settings.ot_change.
 */
class UpdateOvertimeSettings
{
    /** Tên ô trên màn hình => [cột company_settings, nhỏ nhất, lớn nhất]. */
    public const FIELDS = [
        'oStd' => ['standard_daily_hours', 1, 24],
        'oWeekday' => ['ot_weekday_multiplier', 1, 10],
        'oWeekend' => ['ot_weekend_multiplier', 1, 10],
        'oHoliday' => ['ot_holiday_multiplier', 1, 10],
    ];

    public function __construct(private TimeCostCalculator $calculator) {}

    /**
     * @param  array<string, string|int|float|null>  $values  theo khóa của FIELDS (oStd, oWeekday…), nhận "1,5" hoặc "1.5"
     * @return int số ngày (người × ngày) đã tính lại
     */
    public function handle(User $actor, array $values): int
    {
        Gate::forUser($actor)->authorize(PermissionCode::AdminManage->value);

        $parsed = [];
        $errors = [];
        foreach (self::FIELDS as $key => [$column, $min, $max]) {
            $number = self::parse($values[$key] ?? null);
            if ($number === null || $number < $min || $number > $max) {
                $errors[$key] = __('costs.errors.ot_range', ['min' => $min, 'max' => $max]);

                continue;
            }
            $parsed[$column] = $number;
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($actor, $parsed) {
            $settings = CompanySetting::query()->lockForUpdate()->firstOrFail();
            $before = collect(array_keys($parsed))->mapWithKeys(fn ($c) => [$c => (float) $settings->{$c}])->all();
            if ($before == $parsed) {
                return 0;
            }

            $settings->update(collect($parsed)->map(fn ($v) => number_format($v, 2, '.', ''))->all());
            $count = $this->calculator->recalculateUnapproved();

            ActivityLog::record('settings.ot_change', $settings, ['before' => $before, 'after' => $parsed], actor: $actor);

            return $count;
        });
    }

    /** "1,5" → 1.5; tối đa 2 số lẻ; sai dạng → null. */
    public static function parse(string|int|float|null $value): ?float
    {
        $text = str_replace(',', '.', trim((string) $value));

        return preg_match('/^\d{1,3}(\.\d{1,2})?$/', $text) === 1 ? (float) $text : null;
    }
}

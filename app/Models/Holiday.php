<?php

namespace App\Models;

use App\Enums\HolidayKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

/**
 * Ngày lễ hoặc ngày nghỉ bù (database.md mục 3). Màn hình làm ở giai đoạn 4 (F-HOL-01).
 * Quy tắc ngày nghỉ bù: Thứ Hai đến Thứ Sáu, không lặp lại hằng năm, trỏ về đúng một ngày lễ.
 */
class Holiday extends Model
{
    protected $fillable = ['holiday_date', 'name', 'repeats_yearly', 'kind', 'compensates_holiday_id', 'created_by'];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'repeats_yearly' => 'boolean',
            'kind' => HolidayKind::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Holiday $holiday) {
            if ($holiday->kind !== HolidayKind::Compensatory) {
                $holiday->compensates_holiday_id = null;

                return;
            }

            if ($holiday->holiday_date->isWeekend()) {
                throw ValidationException::withMessages(['holiday_date' => __('holiday.errors.compensatory_weekend')]);
            }

            if ($holiday->compensates_holiday_id === null) {
                throw ValidationException::withMessages(['compensates_holiday_id' => __('holiday.errors.compensatory_target')]);
            }

            $holiday->repeats_yearly = false;
        });
    }

    /** Ngày lễ mà ngày nghỉ bù này bù cho. */
    public function compensates(): BelongsTo
    {
        return $this->belongsTo(self::class, 'compensates_holiday_id');
    }

    /** Ngày nghỉ bù của ngày lễ này (nếu có). */
    public function compensatoryDay(): HasOne
    {
        return $this->hasOne(self::class, 'compensates_holiday_id');
    }
}

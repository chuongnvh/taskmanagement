<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Cài đặt chung của công ty. Bảng chỉ có MỘT dòng (tạo khi cài đặt).
 * Đọc bằng CompanySetting::current().
 */
class CompanySetting extends Model
{
    protected $fillable = [
        'name', 'default_locale', 'currency', 'timezone', 'standard_daily_hours',
        'ot_weekday_multiplier', 'ot_weekend_multiplier', 'ot_holiday_multiplier',
    ];

    protected function casts(): array
    {
        return [
            'standard_daily_hours' => 'decimal:2',
            'ot_weekday_multiplier' => 'decimal:2',
            'ot_weekend_multiplier' => 'decimal:2',
            'ot_holiday_multiplier' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Không cho tạo dòng thứ hai: mỗi bản cài chỉ phục vụ một công ty.
        static::creating(function () {
            if (static::query()->exists()) {
                throw new LogicException('company_settings chỉ được có một dòng.');
            }
        });

        static::deleting(function () {
            throw new LogicException('Không được xóa company_settings.');
        });
    }

    public static function current(): self
    {
        return static::query()->firstOrFail();
    }

    /**
     * Múi giờ hiển thị của công ty (CLAUDE.md quy tắc 7: lưu UTC, hiển thị theo giờ công ty).
     * Dùng: $model->created_at->timezone(CompanySetting::timezone())->format('d/m/Y H:i').
     */
    public static function timezone(): string
    {
        return once(fn () => static::query()->value('timezone') ?? 'Asia/Ho_Chi_Minh');
    }
}

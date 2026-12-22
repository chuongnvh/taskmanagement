<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Định dạng ngày theo ngôn ngữ đang chọn (đặc tả mục "Ngày giờ", KT-11):
 * Tiếng Việt dd/mm/yyyy · English mm/dd/yyyy · 日本語 yyyy/mm/dd.
 *
 * Mọi chỗ hiển thị ngày dùng lớp này, không viết cứng format('d/m/Y').
 * Cách gọi ngắn trên đối tượng ngày (đăng ký ở AppServiceProvider):
 *   $d->localDate()       ngày            10/12/2026 · 12/10/2026 · 2026/12/10
 *   $d->localDateTime()   ngày + giờ      10/12/2026 14:30
 *   $d->localDayMonth()   ngày/tháng ngắn 10/12 · 12/10 · 12/10
 *   $d->localMonth()      tháng/năm       12/2026 · 12/2026 · 2026/12
 * Lớp này không đổi múi giờ: thời điểm (UTC) phải ->timezone(...) trước khi định dạng.
 *
 * Ô nhập ngày (<x-date-input>) dùng cùng mẫu 'date' để hiện và nhận ngày gõ tay.
 */
class DateFormat
{
    /** Mẫu định dạng theo ngôn ngữ; ký hiệu d, m, Y, H, i dùng chung cho PHP và flatpickr. */
    public const PATTERNS = [
        'vi' => ['date' => 'd/m/Y', 'datetime' => 'd/m/Y H:i', 'day_month' => 'd/m', 'month' => 'm/Y'],
        'en' => ['date' => 'm/d/Y', 'datetime' => 'm/d/Y H:i', 'day_month' => 'm/d', 'month' => 'm/Y'],
        'ja' => ['date' => 'Y/m/d', 'datetime' => 'Y/m/d H:i', 'day_month' => 'm/d', 'month' => 'Y/m'],
    ];

    /** Mẫu của một kiểu (date, datetime, day_month, month) theo ngôn ngữ; ngôn ngữ lạ dùng tiếng Việt. */
    public static function pattern(string $kind = 'date', ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return (self::PATTERNS[$locale] ?? self::PATTERNS['vi'])[$kind];
    }

    public static function date(DateTimeInterface|string|null $value): ?string
    {
        return self::apply('date', $value);
    }

    public static function dateTime(DateTimeInterface|string|null $value): ?string
    {
        return self::apply('datetime', $value);
    }

    public static function dayMonth(DateTimeInterface|string|null $value): ?string
    {
        return self::apply('day_month', $value);
    }

    public static function month(DateTimeInterface|string|null $value): ?string
    {
        return self::apply('month', $value);
    }

    /** Đăng ký cách gọi ngắn $d->localDate()… cho mọi lớp ngày của Carbon. */
    public static function registerMacros(): void
    {
        $macros = [
            'localDate' => 'date',
            'localDateTime' => 'datetime',
            'localDayMonth' => 'day_month',
            'localMonth' => 'month',
        ];

        foreach ($macros as $name => $kind) {
            // Carbon (và Illuminate\Support\Carbon) lẫn CarbonImmutable đều nhận macro qua lớp gốc.
            Carbon::macro($name, function () use ($kind): string {
                /** @var CarbonInterface $this */
                return $this->format(DateFormat::pattern($kind));
            });
            \Carbon\CarbonImmutable::macro($name, function () use ($kind): string {
                /** @var CarbonInterface $this */
                return $this->format(DateFormat::pattern($kind));
            });
        }
    }

    private static function apply(string $kind, DateTimeInterface|string|null $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof DateTimeInterface ? $value : Carbon::parse($value);

        return $date->format(self::pattern($kind));
    }
}

<?php

namespace App\Support;

use App\Enums\DayType;

/** Hiển thị số giờ kiểu Việt Nam: 3.50 → "3,5"; 6.00 → "6"; 1.25 → "1,25". Dùng cả cho hệ số (1.50 → "1,5"). */
class Hours
{
    public static function format(string|int|float|null $value): string
    {
        $text = rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');

        return $text === '' ? '0' : $text;
    }

    /** Cách chia giờ của một dòng: "2 giờ thường + 1,5 giờ làm thêm × 1,5" hoặc "3 giờ × 2". */
    public static function split(DayType $type, float|string $regular, float|string $overtime, float|string $multiplier): string
    {
        $parts = [];
        if ((float) $regular > 0) {
            $parts[] = __('time.part_regular', ['hours' => self::format($regular)]);
        }
        if ((float) $overtime > 0) {
            $key = $type === DayType::Weekday ? 'time.part_overtime' : 'time.part_all';
            $parts[] = __($key, ['hours' => self::format($overtime), 'm' => self::format($multiplier)]);
        }

        return implode(' + ', $parts);
    }
}

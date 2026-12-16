<?php

namespace App\Support;

/** Hiển thị số giờ kiểu Việt Nam: 3.50 → "3,5"; 6.00 → "6"; 1.25 → "1,25". Dùng cả cho hệ số (1.50 → "1,5"). */
class Hours
{
    public static function format(string|int|float|null $value): string
    {
        $text = rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');

        return $text === '' ? '0' : $text;
    }
}

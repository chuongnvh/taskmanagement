<?php

namespace App\Enums;

/** Loại ngày (holidays.kind): ngày lễ hoặc ngày nghỉ bù. Tên hiển thị dịch qua lang/vi/holiday.kind. */
enum HolidayKind: string
{
    case Holiday = 'holiday';
    case Compensatory = 'compensatory';

    public function label(): string
    {
        return __('holiday.kind.'.$this->value);
    }
}

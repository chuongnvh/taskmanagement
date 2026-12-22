<?php

namespace App\Enums;

/**
 * Loại ngày của một dòng giờ (time_entries.day_type). Ngày nghỉ bù xếp vào Weekend (× hệ số cuối tuần).
 * Tên hiển thị dịch qua lang/vi/time.day_type.
 */
enum DayType: string
{
    case Weekday = 'weekday';
    case Weekend = 'weekend';
    case Holiday = 'holiday';

    public function label(): string
    {
        return __('time.day_type.'.$this->value);
    }
}

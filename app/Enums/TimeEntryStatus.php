<?php

namespace App\Enums;

/** Trạng thái dòng giờ (time_entries.status). Tên hiển thị dịch qua lang/vi/time.status. */
enum TimeEntryStatus: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('time.status.'.$this->value);
    }
}

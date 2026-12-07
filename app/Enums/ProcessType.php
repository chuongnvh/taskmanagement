<?php

namespace App\Enums;

/** Loại giai đoạn (processes.type); 'other' cho gõ tự do. Tên hiển thị dịch qua lang/vi/process.type. */
enum ProcessType: string
{
    case Build = 'build';
    case Edit = 'edit';
    case Request = 'request';
    case Other = 'other';

    public function label(): string
    {
        return __('process.type.'.$this->value);
    }
}

<?php

namespace App\Enums;

/** Nguồn yêu cầu (processes.source); 'other' cho gõ tự do. Tên hiển thị dịch qua lang/vi/process.source. */
enum ProcessSource: string
{
    case Customer = 'customer';
    case Management = 'management';
    case Partner = 'partner';
    case Defect = 'defect';
    case Regulation = 'regulation';
    case Other = 'other';

    public function label(): string
    {
        return __('process.source.'.$this->value);
    }
}

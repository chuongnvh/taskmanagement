<?php

namespace App\Enums;

/** Trạng thái quá trình (processes.status). Tên hiển thị dịch qua lang/vi/process.status. */
enum ProcessStatus: string
{
    case Draft = 'draft';
    case Doing = 'doing';
    case Done = 'done';

    public function label(): string
    {
        return __('process.status.'.$this->value);
    }
}

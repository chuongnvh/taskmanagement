<?php

namespace App\Enums;

/** Loại dòng nhật ký tiến độ (task_progress_logs.action). Tên hiển thị dịch qua lang/vi/task.action. */
enum TaskLogAction: string
{
    case Progress = 'progress';
    case Submit = 'submit';
    case Confirm = 'confirm';
    case Return = 'return';
    case Cancel = 'cancel';
    case Reopen = 'reopen';

    public function label(): string
    {
        return __('task.action.'.$this->value);
    }
}

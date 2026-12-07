<?php

namespace App\Enums;

/** Mức ưu tiên công việc (tasks.priority). Tên hiển thị dịch qua lang/vi/task.priority. */
enum TaskPriority: string
{
    case Urgent = 'urgent';
    case High = 'high';
    case Normal = 'normal';
    case Low = 'low';

    public function label(): string
    {
        return __('task.priority.'.$this->value);
    }
}

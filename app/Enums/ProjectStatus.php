<?php

namespace App\Enums;

/** Trạng thái dự án (projects.status). */
enum ProjectStatus: string
{
    case Active = 'active';     // Đang làm
    case Done = 'done';         // Đã hoàn thành
    case Archived = 'archived'; // Lưu trữ

    public function label(): string
    {
        return __('project.status.'.$this->value);
    }
}

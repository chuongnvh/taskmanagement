<?php

namespace App\Enums;

/** Quyền của một người trong một dự án (project_members.project_role). */
enum ProjectRole: string
{
    case View = 'view';     // Chỉ xem
    case Member = 'member'; // Thành viên

    public function label(): string
    {
        return __('project.role.'.$this->value);
    }
}

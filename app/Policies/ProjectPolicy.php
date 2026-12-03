<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Quyền trên một dự án (KT-06, database.md quy tắc 9):
 * Quản lý thấy mọi dự án; người khác chỉ thấy dự án có tên mình trong project_members.
 */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->isAdmin()
            || $project->members()->whereKey($user->id)->exists();
    }
}

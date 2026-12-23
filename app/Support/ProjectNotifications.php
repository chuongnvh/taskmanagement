<?php

namespace App\Support;

use App\Models\Project;
use App\Models\User;

/** Thông báo "được mời vào dự án" (F-NTF-01): khi một người mới có tên trong dự án. */
class ProjectNotifications
{
    public static function invited(Project $project, int $userId, ?User $actor): void
    {
        Notify::send($userId, 'project.invited', [
            'actor' => $actor?->full_name ?? config('app.name'),
            'project' => $project->name,
        ], route('projects.show', $project, false), $actor);
    }
}

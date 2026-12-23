<?php

namespace App\Support;

use App\Models\Task;
use App\Models\User;

/**
 * Thông báo về công việc (F-NTF-01): ghép tham số chung (tên việc, dự án, quá trình, người làm) và chọn trang mở.
 * - Người được giao mở việc ở "Việc của tôi"; trưởng nhóm mở "Bảng phân công việc" của quá trình.
 */
class TaskNotifications
{
    /** Được giao việc (tạo việc mới hoặc đổi người được giao). */
    public static function assigned(Task $task, ?User $actor): void
    {
        self::toAssignee($task, 'task.assigned', $actor);
    }

    /** Gửi người được giao việc, mở việc đó ở Việc của tôi. */
    public static function toAssignee(Task $task, string $type, ?User $actor, array $extra = []): void
    {
        Notify::send($task->assignee_id, $type, self::params($task, $actor) + $extra,
            route('my-tasks', ['viec' => $task->id], false), $actor);
    }

    /** Gửi trưởng nhóm của quá trình chứa việc, mở Bảng phân công việc. */
    public static function toLead(Task $task, string $type, ?User $actor, array $extra = []): void
    {
        $process = $task->process;

        Notify::send($process->lead_id, $type, self::params($task, $actor) + $extra,
            route('processes.board', [$process->project, $process], false), $actor);
    }

    public static function params(Task $task, ?User $actor): array
    {
        $process = $task->process;

        return [
            'actor' => $actor?->full_name ?? config('app.name'),
            'task' => $task->title,
            'project' => $process->project->name,
            'process' => $process->code,
            'due' => $task->due_date?->toDateString(),
        ];
    }
}

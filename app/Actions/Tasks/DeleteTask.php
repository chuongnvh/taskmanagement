<?php

namespace App\Actions\Tasks;

use App\Exceptions\ProcessLockedException;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Xóa việc (F-TSK-01; giao diện bắt bấm hai lần). Xóa mềm: tác vụ hằng ngày xóa hẳn sau 90 ngày (gonviec:purge-trashed).
 * Chỉ trưởng nhóm của quá trình hoặc Quản lý, khi quá trình chưa đóng. Ghi nhật ký task.delete để truy vết.
 */
class DeleteTask
{
    public function handle(User $actor, Task $task): void
    {
        $process = $task->process;
        Gate::forUser($actor)->authorize('manage', $process);

        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }

        $task->delete();

        ActivityLog::record('task.delete', $task, [
            'title' => $task->title,
            'process' => $process->code,
            'status' => $task->status->value,
            'progress_pct' => $task->progress_pct,
        ], $process->project_id, $actor);
    }
}

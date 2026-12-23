<?php

namespace App\Actions\Tasks;

use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Exceptions\ProcessLockedException;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\User;
use App\Support\TaskNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Các lần chuyển trạng thái do trưởng nhóm của quá trình hoặc Quản lý thực hiện (database.md "Trạng thái công việc"):
 * - Xác nhận hoàn thành: Chờ kiểm tra → Hoàn thành, ghi completed_at.
 * - Trả lại (bắt buộc lý do): Chờ kiểm tra → Lỗi, sửa lại; % giữ nguyên.
 * - Hủy (bắt buộc lý do): mọi trạng thái trừ Hoàn thành → Hủy.
 * - Mở lại (bắt buộc lý do): Hoàn thành → Lỗi, sửa lại (xóa completed_at); Hủy → theo % hiện tại.
 * Xác nhận hoàn thành và Hủy thì cờ vướng mắc (needs_help) tự tắt.
 * Quá trình đã đóng thì không chuyển được. Mỗi lần chuyển ghi một dòng task_progress_logs (chỉ thêm).
 * Thông báo cho người làm khi trả lại, hủy, mở lại (F-NTF-01); xác nhận hoàn thành không có trong danh sách sự kiện.
 */
class ChangeTaskStatus
{
    public function confirm(User $actor, Task $task): Task
    {
        return $this->apply($actor, $task, TaskLogAction::Confirm, [TaskStatus::Review], fn () => TaskStatus::Done, null);
    }

    public function returnTask(User $actor, Task $task, ?string $reason): Task
    {
        return $this->apply($actor, $task, TaskLogAction::Return, [TaskStatus::Review], fn () => TaskStatus::Rework, $reason);
    }

    public function cancel(User $actor, Task $task, ?string $reason): Task
    {
        $from = array_values(array_filter(TaskStatus::cases(), fn ($s) => ! in_array($s, [TaskStatus::Done, TaskStatus::Cancelled], true)));

        return $this->apply($actor, $task, TaskLogAction::Cancel, $from, fn () => TaskStatus::Cancelled, $reason);
    }

    public function reopen(User $actor, Task $task, ?string $reason): Task
    {
        return $this->apply($actor, $task, TaskLogAction::Reopen, [TaskStatus::Done, TaskStatus::Cancelled],
            fn (Task $t) => $t->status === TaskStatus::Done ? TaskStatus::Rework : TaskStatus::fromProgress($t->progress_pct), $reason);
    }

    /**
     * @param  array<int, TaskStatus>  $allowedFrom
     * @param  callable(Task): TaskStatus  $to
     */
    private function apply(User $actor, Task $task, TaskLogAction $action, array $allowedFrom, callable $to, ?string $reason): Task
    {
        $process = $task->process;
        Gate::forUser($actor)->authorize('manage', $process);

        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }
        if (! in_array($task->status, $allowedFrom, true)) {
            throw ValidationException::withMessages(['actionReason' => __('board.status.errors.not_allowed', ['status' => $task->status->label()])]);
        }

        $reason = trim((string) $reason);
        if ($action !== TaskLogAction::Confirm && $reason === '') {
            throw ValidationException::withMessages(['actionReason' => __('board.status.errors.reason_required')]);
        }

        return DB::transaction(function () use ($actor, $task, $action, $to, $reason) {
            $before = $task->status;
            $after = $to($task);
            // Xác nhận hoàn thành hoặc hủy thì cờ vướng mắc tự tắt (F-TSK-02); trả lại, mở lại giữ nguyên.
            $needsHelp = in_array($after, [TaskStatus::Done, TaskStatus::Cancelled], true) ? false : (bool) $task->needs_help;

            TaskProgressLog::create([
                'task_id' => $task->id,
                'user_id' => $actor->id,
                'action' => $action,
                'pct_before' => $task->progress_pct,
                'pct_after' => $task->progress_pct,
                'status_before' => $before,
                'status_after' => $after,
                'note' => $reason !== '' ? $reason : null,
                'needs_help' => $needsHelp,
            ]);

            $task->update([
                'status' => $after,
                'needs_help' => $needsHelp,
                'completed_at' => $after === TaskStatus::Done ? now() : null,
            ]);

            $type = match ($action) {
                TaskLogAction::Return => 'task.returned',
                TaskLogAction::Cancel => 'task.cancelled',
                TaskLogAction::Reopen => 'task.reopened',
                default => null,
            };
            if ($type !== null) {
                TaskNotifications::toAssignee($task, $type, $actor, ['reason' => $reason]);
            }

            return $task;
        });
    }
}

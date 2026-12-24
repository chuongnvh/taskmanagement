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
 * Người được giao cập nhật tiến độ ở Việc của tôi (F-TSK-02, database.md "Trạng thái công việc"):
 * - % từ 0 đến 100, bước 5. Giảm % thì bắt buộc ghi chú.
 * - Chưa làm / Đang làm: 0% → Chưa làm, 1–99% → Đang làm. Lỗi, sửa lại: giữ nguyên khi cập nhật %.
 * - Lên 100% là "Báo hoàn thành": việc sang Đã làm, chờ kiểm tra (không tự thành Hoàn thành).
 * - Việc chờ kiểm tra, Hoàn thành, Hủy, hoặc quá trình đã đóng: không cập nhật được.
 * Mỗi lần lưu thêm một dòng task_progress_logs (chỉ thêm) và cập nhật progress_pct, status, needs_help của việc.
 * Báo hoàn thành thì needs_help tự về 0.
 * Thông báo cho trưởng nhóm khi báo hoàn thành, hoặc khi mới bật báo vướng mắc (F-NTF-01).
 */
class UpdateTaskProgress
{
    public const STEP = 5;

    public function handle(User $actor, Task $task, int $pct, ?string $note, bool $needsHelp): Task
    {
        Gate::forUser($actor)->authorize('updateProgress', $task);

        $process = $task->process;
        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }
        if (! self::canUpdate($task)) {
            throw ValidationException::withMessages(['pct' => __('my_tasks.errors.not_allowed', ['status' => $task->status->label()])]);
        }
        if ($pct < 0 || $pct > 100 || $pct % self::STEP !== 0) {
            throw ValidationException::withMessages(['pct' => __('my_tasks.errors.pct')]);
        }

        $note = trim((string) $note);
        $pctBefore = (int) $task->progress_pct;

        if ($pct < $pctBefore && $note === '') {
            throw ValidationException::withMessages(['note' => __('my_tasks.errors.note_required_decrease')]);
        }
        if ($pct === $pctBefore && $note === '' && $needsHelp === (bool) $task->needs_help) {
            throw ValidationException::withMessages(['pct' => __('my_tasks.errors.nothing')]);
        }

        $submit = $pct === 100;
        // Báo hoàn thành thì cờ vướng mắc tự tắt (F-TSK-02).
        if ($submit) {
            $needsHelp = false;
        }
        $before = $task->status;
        $after = match (true) {
            $submit => TaskStatus::Review,
            $before === TaskStatus::Rework => TaskStatus::Rework,
            default => TaskStatus::fromProgress($pct),
        };

        return DB::transaction(function () use ($actor, $task, $pct, $pctBefore, $note, $needsHelp, $submit, $before, $after) {
            TaskProgressLog::create([
                'task_id' => $task->id,
                'user_id' => $actor->id,
                'action' => $submit ? TaskLogAction::Submit : TaskLogAction::Progress,
                'pct_before' => $pctBefore,
                'pct_after' => $pct,
                'status_before' => $before,
                'status_after' => $after,
                'note' => $note !== '' ? $note : null,
                'needs_help' => $needsHelp,
            ]);

            $helpBefore = (bool) $task->needs_help;
            $task->update([
                'progress_pct' => $pct,
                'status' => $after,
                'needs_help' => $needsHelp,
            ]);

            if ($submit) {
                TaskNotifications::toLead($task, 'task.reported_done', $actor);
            } elseif ($needsHelp && ! $helpBefore) {
                TaskNotifications::toLead($task, 'task.needs_help', $actor);
            }

            return $task;
        });
    }

    /** Trạng thái còn cập nhật % được: Chưa làm, Đang làm, Lỗi sửa lại. */
    public static function canUpdate(Task $task): bool
    {
        return in_array($task->status, [TaskStatus::Todo, TaskStatus::Doing, TaskStatus::Rework], true);
    }
}

<?php

namespace App\Actions\Tasks;

use App\Actions\Processes\OpenProcess;
use App\Enums\TaskStatus;
use App\Exceptions\ProcessLockedException;
use App\Models\Process;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskNotifications;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Thêm hoặc sửa một việc trên Bảng phân công việc (F-TSK-01).
 * Chỉ trưởng nhóm của quá trình hoặc Quản lý (ProcessPolicy::manage), khi quá trình chưa đóng.
 * Không đổi % tiến độ và trạng thái ở đây (người làm tự cập nhật; trưởng nhóm chỉ xác nhận/trả lại/hủy/mở lại).
 * Trọng số: weight_override rỗng = tự tính theo planned_days; có giá trị = sửa tay, đổi ngày không tính lại.
 */
class SaveTask
{
    /**
     * @param  array{title: string, assignee_id: int, start_date: string, due_date: string, priority: string,
     *     description: ?string, requirement_id: ?int, weight_override: ?string}  $data
     */
    public function handle(User $actor, Process $process, ?Task $task, array $data): Task
    {
        Gate::forUser($actor)->authorize('manage', $process);

        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }
        if ($task && (int) $task->process_id !== (int) $process->id) {
            abort(404);
        }

        // Người được giao phải là thành viên "Nhân viên" của dự án (database.md quy tắc 3).
        if (! OpenProcess::assignableIds($process->project)->contains((int) $data['assignee_id'])) {
            throw ValidationException::withMessages(['fAssignee' => __('process.open.errors.assignee_invalid')]);
        }

        // Yêu cầu (nếu chọn) phải thuộc chính quá trình này.
        if ($data['requirement_id'] && ! $process->requirements()->whereKey($data['requirement_id'])->exists()) {
            throw ValidationException::withMessages(['fRequirement' => __('board.form.errors.requirement_invalid')]);
        }

        $values = [
            'title' => $data['title'],
            'assignee_id' => (int) $data['assignee_id'],
            'start_date' => $data['start_date'],
            'due_date' => $data['due_date'],
            'priority' => $data['priority'],
            'description' => $data['description'] ?: null,
            'requirement_id' => $data['requirement_id'] ?: null,
            'weight_override' => $data['weight_override'] !== null && $data['weight_override'] !== '' ? $data['weight_override'] : null,
        ];

        if ($task) {
            $previousAssignee = (int) $task->assignee_id;
            $task->update($values);

            if ((int) $task->assignee_id !== $previousAssignee) {
                TaskNotifications::assigned($task, $actor);
            }

            return $task;
        }

        $task = Task::create($values + [
            'process_id' => $process->id,
            'progress_pct' => 0,
            'status' => TaskStatus::Todo,
            'created_by' => $actor->id,
        ]);
        TaskNotifications::assigned($task, $actor);

        return $task;
    }
}

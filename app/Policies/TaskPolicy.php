<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\Task;
use App\Models\User;

/**
 * Quyền trên một công việc của chính người được giao (F-TSK-02).
 * Quyền quản trị việc (giao, sửa, xác nhận, trả lại…) nằm ở ProcessPolicy::manage.
 */
class TaskPolicy
{
    /**
     * Cập nhật % tiến độ, báo vướng mắc, báo hoàn thành: chỉ người được giao việc, có quyền task.update_own.
     * Kể cả Quản lý cũng chỉ cập nhật được việc giao cho chính mình (Việc của tôi là nơi duy nhất sửa %).
     * Quá trình đã đóng và trạng thái việc kiểm tra riêng ở UpdateTaskProgress.
     */
    public function updateProgress(User $user, Task $task): bool
    {
        return (int) $task->assignee_id === (int) $user->id
            && $user->hasPermission(PermissionCode::TaskUpdateOwn);
    }

    /**
     * Nhập giờ làm cho việc (F-TSK-03): chỉ người được giao việc, có quyền time.log (database.md quy tắc 4).
     * Quá trình đã đóng, việc Hủy, ngày tương lai kiểm tra riêng ở LogTime.
     */
    public function logTime(User $user, Task $task): bool
    {
        return (int) $task->assignee_id === (int) $user->id
            && $user->hasPermission(PermissionCode::TimeLog);
    }
}

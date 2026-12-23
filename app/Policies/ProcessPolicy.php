<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\Process;
use App\Models\Project;
use App\Models\User;

/**
 * Quyền trên quá trình (F-PRJ-03, database.md "Tạo dự án và trưởng nhóm theo quá trình"):
 * - Mở quá trình mới, đổi trưởng nhóm: chỉ Quản lý.
 * - Quản trị một quá trình (giao việc, xác nhận việc, sửa yêu cầu…): Quản lý hoặc trưởng nhóm CỦA CHÍNH quá trình đó.
 * Quá trình đã đóng thì chỉ được xem; kiểm tra khóa nằm riêng (BelongsToLockableProcess, isLocked()).
 */
class ProcessPolicy
{
    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }

    public function manage(User $user, Process $process): bool
    {
        return $user->isAdmin() || (int) $process->lead_id === (int) $user->id;
    }

    /** Đóng quá trình (F-PRJ-04): có quyền process.close và là trưởng nhóm CỦA quá trình đó, hoặc Quản lý. */
    public function close(User $user, Process $process): bool
    {
        return $user->isAdmin()
            || ($user->hasPermission(PermissionCode::ProcessClose) && (int) $process->lead_id === (int) $user->id);
    }

    /** Mở lại quá trình đã đóng: chỉ Quản lý. */
    public function reopen(User $user, Process $process): bool
    {
        return $user->isAdmin();
    }

    public function changeLead(User $user, Process $process): bool
    {
        return $user->isAdmin() && ! $process->isLocked();
    }
}

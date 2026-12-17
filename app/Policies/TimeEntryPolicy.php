<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\TimeEntry;
use App\Models\User;

/**
 * Duyệt / trả lại giờ làm (F-COST-01, database.md quy tắc 5):
 * Quản lý duyệt giờ của mọi quá trình; người có quyền time.approve khác chỉ duyệt giờ thuộc quá trình
 * mình ĐANG là trưởng nhóm (processes.lead_id hiện tại, nên đổi trưởng nhóm thì quyền chuyển theo).
 * Được tự duyệt giờ của chính mình (ghi nhật ký time.self_approve ở ReviewTimeEntries).
 */
class TimeEntryPolicy
{
    public function review(User $user, TimeEntry $entry): bool
    {
        if (! $user->hasPermission(PermissionCode::TimeApprove)) {
            return false;
        }

        return $user->isAdmin() || (int) $entry->process?->lead_id === (int) $user->id;
    }
}

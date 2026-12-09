<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Enums\ProjectRole;
use App\Models\Document;
use App\Models\Process;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Quyền trên tài liệu (F-DOC-01, ma trận quyền F-USR-01):
 * - Xem, tải xuống: có tên trong dự án (Quản lý: mọi dự án) và quyền document.view. Khách không có.
 * - Tải lên (kể cả phiên bản mới, đính kèm việc): quyền document.upload và có tên trong dự án với quyền
 *   "Nhân viên" (người "Chỉ xem" không tải lên); Quản lý luôn được.
 * - Xóa (mọi phiên bản): quyền document.delete VÀ là Quản lý hoặc trưởng nhóm của chính quá trình đó.
 * Quá trình đã đóng: không tải lên, không xóa (kiểm tra ở UploadDocument, DeleteDocument và tầng dữ liệu).
 */
class DocumentPolicy
{
    public function viewAny(User $user, Process $process): bool
    {
        return $user->hasPermission(PermissionCode::DocumentView)
            && Gate::forUser($user)->allows('view', $process->project);
    }

    public function view(User $user, Document $document): bool
    {
        return $this->viewAny($user, $document->process);
    }

    public function upload(User $user, Process $process): bool
    {
        if (! $user->hasPermission(PermissionCode::DocumentUpload)) {
            return false;
        }

        return $user->isAdmin() || $process->project->members()
            ->whereKey($user->id)
            ->wherePivot('project_role', ProjectRole::Member->value)
            ->exists();
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->hasPermission(PermissionCode::DocumentDelete)
            && Gate::forUser($user)->allows('manage', $document->process);
    }
}

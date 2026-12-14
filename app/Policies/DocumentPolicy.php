<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\Document;
use App\Models\Process;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Quyền trên tài liệu (F-DOC-01, ma trận quyền F-USR-01):
 * - Xem, tải xuống: có tên trong dự án (Quản lý: mọi dự án) và quyền document.view. Khách không có.
 * - Tải lên (kể cả phiên bản mới, đính kèm việc): quyền document.upload và có tên trong dự án,
 *   cả "Nhân viên" lẫn "Chỉ xem" (Khách không có document.upload).
 * - Xóa (mọi phiên bản):
 *   + Quản lý hoặc trưởng nhóm của chính quá trình đó (document.delete): mọi tài liệu;
 *   + người tải lên được: tài liệu do CHÍNH MÌNH tải lên, khi MỌI phiên bản đều của mình.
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
        return $user->hasPermission(PermissionCode::DocumentUpload)
            && Gate::forUser($user)->allows('view', $process->project);
    }

    public function delete(User $user, Document $document): bool
    {
        $process = $document->process;

        if ($user->hasPermission(PermissionCode::DocumentDelete) && Gate::forUser($user)->allows('manage', $process)) {
            return true;
        }

        return $this->upload($user, $process)
            && ! Document::query()->group($document->rootId())->where('uploaded_by', '!=', $user->id)->exists();
    }
}

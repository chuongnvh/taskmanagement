<?php

namespace App\Actions\Documents;

use App\Exceptions\ProcessLockedException;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Xóa tài liệu = xóa mềm MỌI phiên bản trong nhóm (không xóa riêng một bản cũ). Tệp thật vẫn giữ trên ổ
 * để Quản lý khôi phục được trong 90 ngày; việc xóa hẳn chạy theo lịch hằng ngày (gonviec:purge-trashed).
 * Ai được xóa: DocumentPolicy::delete (Quản lý, trưởng nhóm của quá trình, hoặc người tự tải lên mọi phiên bản),
 * khi quá trình chưa đóng. Ghi nhật ký.
 */
class DeleteDocument
{
    public function handle(User $actor, Document $document): void
    {
        Gate::forUser($actor)->authorize('delete', $document);

        $process = $document->process;
        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }

        DB::transaction(function () use ($actor, $document, $process) {
            $versions = Document::query()->group($document->rootId())->get();
            $versions->each->delete();

            ActivityLog::record('document.delete', $document, [
                'name' => $document->name,
                'process' => $process->code,
                'versions' => $versions->count(),
            ], $process->project_id, $actor);
        });
    }
}

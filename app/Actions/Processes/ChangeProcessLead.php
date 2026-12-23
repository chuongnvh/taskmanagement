<?php

namespace App\Actions\Processes;

use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Đổi trưởng nhóm của quá trình (F-PRJ-03; database.md "Tạo dự án và trưởng nhóm theo quá trình").
 * Chỉ Quản lý, khi quá trình chưa đóng (ProcessPolicy::changeLead). Trong một giao dịch:
 * ghi lead_id mới → người mới có tên trong dự án với quyền "Nhân viên" → người cũ ở lại dự án với quyền "Nhân viên"
 * → nhật ký process.lead_change. Người cũ mất quyền ngay vì quyền xét theo lead_id hiện tại; cũng vì vậy
 * giờ đang chờ duyệt của quá trình tự chuyển cho người mới.
 * Không gửi thông báo: đổi trưởng nhóm không có trong danh sách sự kiện của F-NTF-01.
 */
class ChangeProcessLead
{
    public function handle(User $actor, Process $process, int $newLeadId): Process
    {
        Gate::forUser($actor)->authorize('changeLead', $process);

        $new = User::find($newLeadId);
        if (! $new || ! OpenProcess::canLead($new)) {
            throw ValidationException::withMessages(['newLeadId' => __('process.open.errors.lead_invalid')]);
        }
        if ($new->id === $process->lead_id) {
            throw ValidationException::withMessages(['newLeadId' => __('process.lead_change.errors.same')]);
        }

        return DB::transaction(function () use ($actor, $process, $new) {
            $old = $process->lead;
            $project = $process->project;

            $process->update(['lead_id' => $new->id]);
            OpenProcess::ensureLeadIsMember($project, $new);
            if ($old) {
                OpenProcess::ensureLeadIsMember($project, $old);
            }

            ActivityLog::record('process.lead_change', $process, [
                'code' => $process->code,
                'before' => $old?->full_name,
                'after' => $new->full_name,
                'before_id' => $old?->id,
                'after_id' => $new->id,
            ], $project->id, $actor);

            return $process;
        });
    }
}

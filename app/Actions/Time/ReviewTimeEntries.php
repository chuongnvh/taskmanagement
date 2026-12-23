<?php

namespace App\Actions\Time;

use App\Enums\TimeEntryStatus;
use App\Exceptions\ProcessLockedException;
use App\Models\ActivityLog;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Hours;
use App\Support\Notify;
use App\Support\TimeCostCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Duyệt và trả lại giờ làm (F-COST-01 thẻ "Duyệt giờ làm"):
 * - Quyền: TimeEntryPolicy::review (Quản lý: mọi quá trình; trưởng nhóm: quá trình mình phụ trách).
 * - Chỉ dòng Chờ duyệt. Dòng chưa có đơn giá không duyệt được (vẫn trả lại được).
 * - Duyệt: tính lại ngày đó lần cuối rồi chốt (đơn giá, hệ số, số tiền giữ nguyên về sau).
 *   Ghi nhật ký time.approve; người duyệt tự duyệt giờ của mình thì ghi time.self_approve.
 * - Trả lại: bắt buộc lý do; dòng không còn tính vào 8 giờ của ngày nên tính lại các dòng còn lại.
 *   Thông báo cho người làm khi giờ bị trả lại (F-NTF-01).
 */
class ReviewTimeEntries
{
    public function __construct(private TimeCostCalculator $calculator) {}

    /**
     * Duyệt một hoặc nhiều dòng trong một giao dịch: một dòng không hợp lệ thì không duyệt dòng nào.
     *
     * @param  Collection<int, TimeEntry>|TimeEntry  $entries
     * @return int số dòng đã duyệt
     */
    public function approve(User $actor, Collection|TimeEntry $entries): int
    {
        $entries = $entries instanceof TimeEntry ? collect([$entries]) : $entries;
        foreach ($entries as $entry) {
            $this->guard($actor, $entry);
        }

        return DB::transaction(function () use ($actor, $entries) {
            foreach ($entries as $entry) {
                // Tính lại trước khi chốt: đơn giá vừa thêm, ngày lễ vừa đổi đều được áp dụng.
                $this->calculator->recalculateDay($entry->user_id, $entry->work_date);
                $entry->refresh();
                if ($entry->hasNoRate()) {
                    throw ValidationException::withMessages(['review' => __('costs.errors.no_rate', ['name' => $entry->user->full_name])]);
                }

                $entry->update([
                    'status' => TimeEntryStatus::Approved,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                    'reject_reason' => null,
                ]);

                $self = (int) $entry->user_id === (int) $actor->id;
                ActivityLog::record($self ? 'time.self_approve' : 'time.approve', $entry, [
                    'hours' => (string) $entry->hours,
                    'work_date' => $entry->work_date->toDateString(),
                    'cost_amount' => $entry->cost_amount,
                ], projectId: $entry->project_id, actor: $actor);
            }

            return $entries->count();
        });
    }

    public function reject(User $actor, TimeEntry $entry, ?string $reason): TimeEntry
    {
        $this->guard($actor, $entry);

        $reason = trim((string) $reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['rejectReason' => __('costs.errors.reason_required')]);
        }
        if (mb_strlen($reason) > 255) {
            throw ValidationException::withMessages(['rejectReason' => __('costs.errors.reason_long')]);
        }

        return DB::transaction(function () use ($actor, $entry, $reason) {
            $entry->update([
                'status' => TimeEntryStatus::Rejected,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'reject_reason' => $reason,
            ]);
            $this->calculator->recalculateDay($entry->user_id, $entry->work_date);

            ActivityLog::record('time.reject', $entry, [
                'hours' => (string) $entry->hours,
                'work_date' => $entry->work_date->toDateString(),
                'reason' => $reason,
            ], projectId: $entry->project_id, actor: $actor);

            Notify::send($entry->user_id, 'time.rejected', [
                'actor' => $actor->full_name,
                'hours' => Hours::format($entry->hours),
                'date' => $entry->work_date->toDateString(),
                'task' => $entry->task?->title,
                'reason' => $reason,
            ], route('my-tasks', ['viec' => $entry->task_id], false), $actor);

            return $entry->fresh();
        });
    }

    private function guard(User $actor, TimeEntry $entry): void
    {
        Gate::forUser($actor)->authorize('review', $entry);

        if ($entry->process->isLocked()) {
            throw new ProcessLockedException($entry->process);
        }
        if ($entry->status !== TimeEntryStatus::Submitted) {
            throw ValidationException::withMessages(['review' => __('costs.errors.not_pending')]);
        }
    }
}

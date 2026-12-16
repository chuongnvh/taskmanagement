<?php

namespace App\Actions\Time;

use App\Enums\TimeEntryStatus;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\TimeCostCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Người nhập sửa hoặc xóa dòng giờ của mình (F-TSK-03): chỉ dòng Chờ duyệt hoặc Đã trả lại;
 * dòng đã duyệt thì không. Sửa dòng bị trả lại thì dòng về Chờ duyệt (xóa lý do trả lại).
 * Sau mỗi thay đổi, tính lại ngày cũ và ngày mới của người đó (TimeCostCalculator).
 */
class ChangeOwnTimeEntry
{
    public function __construct(private TimeCostCalculator $calculator) {}

    public function update(User $actor, TimeEntry $entry, ?string $workDate, string|float|null $hours, ?string $note): TimeEntry
    {
        $this->guard($actor, $entry);

        $date = LogTime::validDate($workDate);
        $value = LogTime::validHours($hours);
        $oldDate = $entry->work_date->toDateString();

        return DB::transaction(function () use ($entry, $date, $value, $note, $oldDate) {
            $entry->update([
                'work_date' => $date,
                'hours' => $value,
                'note' => LogTime::cleanNote($note),
                'status' => TimeEntryStatus::Submitted,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'reject_reason' => null,
            ]);
            $this->calculator->recalculateDay($entry->user_id, $date);
            if ($oldDate !== $date) {
                $this->calculator->recalculateDay($entry->user_id, $oldDate);
            }

            return $entry->fresh();
        });
    }

    public function delete(User $actor, TimeEntry $entry): void
    {
        $this->guard($actor, $entry);

        DB::transaction(function () use ($entry) {
            $entry->delete();
            $this->calculator->recalculateDay($entry->user_id, $entry->work_date);
        });
    }

    /** Chính người nhập, còn quyền nhập giờ cho việc, quá trình chưa đóng, dòng chưa duyệt. */
    private function guard(User $actor, TimeEntry $entry): void
    {
        $task = $entry->task;
        abort_if((int) $entry->user_id !== (int) $actor->id || $task === null, 403);
        Gate::forUser($actor)->authorize('logTime', $task);
        LogTime::ensureTaskOpen($task);

        if ($entry->status === TimeEntryStatus::Approved) {
            throw ValidationException::withMessages(['entry' => __('time.errors.approved')]);
        }
    }
}

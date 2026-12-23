<?php

namespace App\Actions\Processes;

use App\Actions\Documents\UploadDocument;
use App\Enums\AcceptanceResult;
use App\Enums\DocumentKind;
use App\Enums\ProcessStatus;
use App\Enums\QuestionStatus;
use App\Enums\RoleCode;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Enums\UserStatus;
use App\Models\Acceptance;
use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Notify;
use App\Support\TaskDue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Đóng quá trình và nghiệm thu, mở lại quá trình (F-PRJ-04, database.md quy tắc 2).
 *
 * Đóng: trưởng nhóm của quá trình hoặc Quản lý (ProcessPolicy::close). Điều kiện DUY NHẤT: không còn giờ chờ duyệt.
 * Việc chưa xong, câu hỏi chưa trả lời, biên bản, kết quả nghiệm thu… không chặn việc đóng; mọi ô nghiệm thu
 * không bắt buộc. Lần đóng đầu tạo dòng acceptances, các lần sau cập nhật chính dòng đó.
 *
 * Mở lại: chỉ Quản lý, bắt buộc lý do. Quá trình về Đang làm, hết khóa; thông tin nghiệm thu cũ vẫn giữ.
 * Giờ đã duyệt vẫn không sửa được (TimeEntry tự chặn).
 */
class CloseProcess
{
    public function __construct(private UploadDocument $uploads) {}

    /** Số dòng giờ chờ duyệt của quá trình (còn dòng nào thì không đóng được). */
    public static function pendingHours(Process $process): int
    {
        return TimeEntry::query()->where('process_id', $process->id)
            ->where('status', TimeEntryStatus::Submitted->value)->count();
    }

    /** Người ký duyệt trong công ty: tài khoản đang hoạt động, không phải Khách. */
    public static function approverCandidates(): Collection
    {
        return User::query()->where('status', UserStatus::Active->value)
            ->whereHas('role', fn ($q) => $q->where('code', '!=', RoleCode::Guest->value))
            ->orderBy('full_name')->get(['id', 'full_name']);
    }

    /**
     * @param  array{result?: string|null, approver_id?: int|string|null, approver_label?: string|null, note?: string|null, remove_minutes?: bool}  $data
     */
    public function close(User $actor, Process $process, array $data = [], ?UploadedFile $minutes = null): Acceptance
    {
        Gate::forUser($actor)->authorize('close', $process);

        $result = ($data['result'] ?? '') === '' ? null : AcceptanceResult::tryFrom((string) $data['result']);
        if (($data['result'] ?? '') !== '' && $result === null) {
            throw ValidationException::withMessages(['result' => __('acceptance.errors.result')]);
        }

        $approverId = ($data['approver_id'] ?? '') === '' ? null : (int) $data['approver_id'];
        if ($approverId !== null && ! self::approverCandidates()->contains('id', $approverId)) {
            throw ValidationException::withMessages(['approverId' => __('acceptance.errors.approver')]);
        }

        $label = trim((string) ($data['approver_label'] ?? ''));
        if (mb_strlen($label) > 100) {
            throw ValidationException::withMessages(['approverLabel' => __('acceptance.errors.approver_label')]);
        }

        $note = trim((string) ($data['note'] ?? ''));
        if (mb_strlen($note) > 5000) {
            throw ValidationException::withMessages(['note' => __('acceptance.errors.note')]);
        }

        return DB::transaction(function () use ($actor, $process, $result, $approverId, $label, $note, $minutes, $data) {
            // Khóa dòng quá trình: hai người cùng bấm đóng, hoặc vừa có người nhập giờ, không lọt qua.
            $process = Process::query()->lockForUpdate()->findOrFail($process->id);

            if ($process->isLocked()) {
                throw ValidationException::withMessages(['close' => __('acceptance.errors.already_closed', ['code' => $process->code])]);
            }

            $pending = self::pendingHours($process);
            if ($pending > 0) {
                throw ValidationException::withMessages(['close' => __('acceptance.errors.pending_hours', ['count' => $pending])]);
            }

            $acceptance = Acceptance::query()->firstOrNew(['process_id' => $process->id]);
            $minutesId = ! empty($data['remove_minutes']) ? null : $acceptance->minutes_document_id;

            // Biên bản tải lên trước khi khóa (sau khi khóa thì không tải được nữa).
            if ($minutes !== null) {
                $minutesId = $this->uploads->upload($actor, $process, $minutes, ['kind' => DocumentKind::Minutes->value], 'minutes')->id;
            }

            $acceptance->fill([
                'result' => $result,
                'approver_id' => $approverId,
                // Đã chọn người trong công ty thì không lưu thêm tên người ngoài.
                'approver_label' => $approverId === null && $label !== '' ? $label : null,
                'note' => $note !== '' ? $note : null,
                'minutes_document_id' => $minutesId,
                'closed_by' => $actor->id,
                'closed_at' => now(),
            ])->save();

            $openTasks = $process->tasks()->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Cancelled->value])->count();
            $openQuestions = $process->questions()->where('status', QuestionStatus::Open->value)->count();

            $process->update([
                'status' => ProcessStatus::Done,
                'locked_at' => now(),
                'actual_end_date' => TaskDue::today()->toDateString(),
            ]);

            ActivityLog::record('process.close', $process, array_filter([
                'code' => $process->code,
                'result' => $result?->value,
                'open_tasks' => $openTasks ?: null,
                'open_questions' => $openQuestions ?: null,
            ], fn ($v) => $v !== null), $process->project_id, $actor);

            return $acceptance;
        });
    }

    public function reopen(User $actor, Process $process, ?string $reason): Process
    {
        Gate::forUser($actor)->authorize('reopen', $process);

        $reason = trim((string) $reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reopenReason' => __('acceptance.errors.reason_required')]);
        }
        if (mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages(['reopenReason' => __('acceptance.errors.reason_long')]);
        }

        return DB::transaction(function () use ($actor, $process, $reason) {
            $process = Process::query()->lockForUpdate()->findOrFail($process->id);

            if (! $process->isLocked()) {
                throw ValidationException::withMessages(['reopenReason' => __('acceptance.errors.not_closed', ['code' => $process->code])]);
            }

            $process->update([
                'status' => ProcessStatus::Doing,
                'locked_at' => null,
                'actual_end_date' => null,
            ]);

            ActivityLog::record('process.reopen', $process, [
                'code' => $process->code,
                'reason' => $reason,
            ], $process->project_id, $actor);

            Notify::send($process->lead_id, 'process.reopened', [
                'actor' => $actor->full_name, 'process' => $process->code, 'project' => $process->project->name, 'reason' => $reason,
            ], route('processes.board', [$process->project, $process], false), $actor);

            return $process;
        });
    }
}

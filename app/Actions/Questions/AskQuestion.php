<?php

namespace App\Actions\Questions;

use App\Actions\Documents\UploadDocument;
use App\Enums\QuestionStatus;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Exceptions\ProcessLockedException;
use App\Models\Document;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use App\Models\User;
use App\Support\QuestionNotifications;
use App\Support\UploadGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Đặt câu hỏi (F-QA-01): gắn với một quá trình chưa đóng, có thể gắn một công việc của quá trình đó;
 * hỏi một người trong dự án (không phải Khách); có thể đính kèm tệp (người có quyền tải tài liệu).
 * Câu hỏi mới ở trạng thái Chờ trả lời. Thông báo cho người được hỏi (F-NTF-01).
 */
class AskQuestion
{
    /**
     * @param  array{title: string, body?: string|null, asked_to: int, urgent?: bool, task_id?: int|null}  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function handle(User $actor, Process $process, array $data, array $files = []): Question
    {
        Gate::forUser($actor)->authorize('ask', [Question::class, $process]);

        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw ValidationException::withMessages(['title' => __('qa.errors.title_required')]);
        }

        $askedTo = (int) ($data['asked_to'] ?? 0);
        if (! self::recipients($process->project)->contains('id', $askedTo)) {
            throw ValidationException::withMessages(['askedTo' => __('qa.errors.recipient')]);
        }

        $taskId = $data['task_id'] ?? null;
        if ($taskId !== null && ! Task::whereKey($taskId)->where('process_id', $process->id)->exists()) {
            throw ValidationException::withMessages(['taskId' => __('qa.errors.task')]);
        }

        if ($files !== []) {
            // Khách không đính kèm tệp được (không có quyền tải tài liệu).
            Gate::forUser($actor)->authorize('upload', [Document::class, $process]);
            // Kiểm tra mọi tệp trước khi lưu, để tệp bị chặn không tạo câu hỏi dở dang.
            foreach (array_values($files) as $i => $file) {
                UploadGuard::check($file, 'files.'.$i);
            }
        }

        return DB::transaction(function () use ($actor, $process, $data, $title, $askedTo, $taskId, $files) {
            $question = Question::create([
                'process_id' => $process->id,
                'task_id' => $taskId,
                'title' => mb_substr($title, 0, 255),
                'body' => trim((string) ($data['body'] ?? '')) ?: null,
                'asked_by' => $actor->id,
                'asked_to' => $askedTo,
                'urgent' => (bool) ($data['urgent'] ?? false),
                'status' => QuestionStatus::Open,
            ]);

            foreach (array_values($files) as $i => $file) {
                app(UploadDocument::class)->upload($actor, $process, $file, ['question_id' => $question->id], 'files.'.$i);
            }

            QuestionNotifications::send($question, 'question.asked', $question->asked_to, $actor);

            return $question;
        });
    }

    /** Người có thể được hỏi: người đang hoạt động có tên trong dự án, không phải Khách. */
    public static function recipients(Project $project): Collection
    {
        return $project->members()
            ->where('users.status', UserStatus::Active->value)
            ->whereHas('role', fn ($q) => $q->where('code', '!=', RoleCode::Guest->value))
            ->orderBy('full_name')
            ->get();
    }
}

<?php

namespace App\Actions\Questions;

use App\Enums\AnswerKind;
use App\Enums\QuestionStatus;
use App\Exceptions\ProcessLockedException;
use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Support\QuestionNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Thêm một dòng vào chuỗi hỏi đáp (F-QA-01, database.md mục 7). Mọi dòng CHỈ THÊM, không sửa.
 * - answer(): chưa có câu trả lời còn hiệu lực → "trả lời đầu"; đã có → "bổ sung". Câu hỏi → Đã trả lời.
 * - replace(): câu trả lời mới thay mọi câu còn hiệu lực (ghi superseded_by; câu cũ vẫn hiện trong lịch sử).
 *   Chỉ Quản lý hoặc trưởng nhóm của quá trình. Câu hỏi → Đã trả lời.
 * - followup(): người hỏi hỏi tiếp ngay trong câu hỏi đó; câu hỏi về Chờ trả lời.
 * Quá trình đã đóng: answer/replace vẫn được (ngoại lệ của quy tắc khóa); followup thì không.
 * answers.process_id = quá trình của câu hỏi (chưa có chuyển câu hỏi sang quá trình mới).
 * Thông báo (F-NTF-01): trả lời, thay thế → người hỏi; hỏi tiếp → người được hỏi.
 */
class AnswerQuestion
{
    public function answer(User $actor, Question $question, ?string $body): Answer
    {
        Gate::forUser($actor)->authorize('answer', $question);

        $kind = $question->currentAnswers()->exists() ? AnswerKind::Supplement : AnswerKind::First;

        return $this->add($actor, $question, $body, $kind, QuestionStatus::Answered);
    }

    public function replace(User $actor, Question $question, ?string $body): Answer
    {
        Gate::forUser($actor)->authorize('replace', $question);

        if (! $question->currentAnswers()->exists()) {
            throw ValidationException::withMessages(['reply' => __('qa.errors.nothing_to_replace')]);
        }

        return $this->add($actor, $question, $body, AnswerKind::Replace, QuestionStatus::Answered);
    }

    public function followup(User $actor, Question $question, ?string $body): Answer
    {
        Gate::forUser($actor)->authorize('followup', $question);

        if ($question->process->isLocked()) {
            throw new ProcessLockedException($question->process);
        }

        return $this->add($actor, $question, $body, AnswerKind::Followup, QuestionStatus::Open);
    }

    private function add(User $actor, Question $question, ?string $body, AnswerKind $kind, QuestionStatus $status): Answer
    {
        $body = trim((string) $body);
        if ($body === '') {
            throw ValidationException::withMessages(['reply' => __('qa.errors.body_required')]);
        }

        return DB::transaction(function () use ($actor, $question, $body, $kind, $status) {
            // Khóa câu hỏi để hai người thay thế cùng lúc không làm sai superseded_by.
            Question::whereKey($question->id)->lockForUpdate()->first();
            $previous = $kind === AnswerKind::Replace ? $question->currentAnswers()->get() : collect();

            $answer = Answer::create([
                'question_id' => $question->id,
                'process_id' => $question->process_id,
                'body' => $body,
                'answered_by' => $actor->id,
                'kind' => $kind,
            ]);

            $previous->each(fn (Answer $old) => $old->update(['superseded_by' => $answer->id]));
            $question->update(['status' => $status]);

            $kind === AnswerKind::Followup
                ? QuestionNotifications::send($question, 'question.followup', $question->asked_to, $actor)
                : QuestionNotifications::send($question, 'question.answered', $question->asked_by, $actor);

            return $answer;
        });
    }
}

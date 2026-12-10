<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Quyền hỏi đáp (F-QA-01, ma trận quyền F-USR-01). Mọi quyền chỉ có hiệu lực trong dự án người đó có tên
 * (Quản lý: mọi dự án).
 * - Xem hỏi đáp: mọi người xem được dự án (kể cả Khách được mời).
 * - Đặt câu hỏi: qa.ask (cả Khách). Hỏi tiếp: chỉ người đã hỏi.
 * - Trả lời, bổ sung: qa.answer (không có Khách). Thay thế câu trả lời cũ: qa.replace_answer và là Quản lý
 *   hoặc trưởng nhóm của chính quá trình đó.
 * Quá trình đã đóng (kiểm tra ở AskQuestion, AnswerQuestion): vẫn trả lời, bổ sung, thay thế được;
 * không đặt câu hỏi mới, không hỏi tiếp, không đính kèm tệp.
 */
class QuestionPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return Gate::forUser($user)->allows('view', $project);
    }

    public function view(User $user, Question $question): bool
    {
        return $this->viewAny($user, $question->process->project);
    }

    public function ask(User $user, Process $process): bool
    {
        return $user->hasPermission(PermissionCode::QaAsk) && $this->viewAny($user, $process->project);
    }

    public function answer(User $user, Question $question): bool
    {
        return $user->hasPermission(PermissionCode::QaAnswer) && $this->view($user, $question);
    }

    public function replace(User $user, Question $question): bool
    {
        return $user->hasPermission(PermissionCode::QaReplaceAnswer)
            && Gate::forUser($user)->allows('manage', $question->process);
    }

    public function followup(User $user, Question $question): bool
    {
        return $question->asked_by !== null
            && (int) $question->asked_by === (int) $user->id
            && $this->view($user, $question);
    }
}

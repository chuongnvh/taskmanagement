<?php

namespace App\Support;

use App\Models\Question;
use App\Models\User;

/** Thông báo hỏi đáp (F-NTF-01): được hỏi, hỏi tiếp, câu hỏi được trả lời. Mở đúng câu hỏi ở trang Hỏi & đáp. */
class QuestionNotifications
{
    public static function send(Question $question, string $type, ?int $recipientId, User $actor): void
    {
        $project = $question->process->project;

        Notify::send($recipientId, $type, [
            'actor' => $actor->full_name,
            'question' => $question->title,
            'project' => $project->name,
        ], route('projects.qa', ['project' => $project, 'cau-hoi' => $question->id], false), $actor);
    }
}

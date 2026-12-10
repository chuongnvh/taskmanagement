<?php

namespace App\Enums;

/** Trạng thái câu hỏi (questions.status): chỉ có hai, không có trạng thái "đóng" (F-QA-01). */
enum QuestionStatus: string
{
    case Open = 'open';         // Chờ trả lời
    case Answered = 'answered'; // Đã trả lời

    public function label(): string
    {
        return __('qa.status.'.$this->value);
    }
}

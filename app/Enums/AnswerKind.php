<?php

namespace App\Enums;

/** Loại dòng trong chuỗi hỏi đáp (answers.kind). */
enum AnswerKind: string
{
    case First = 'first';           // Trả lời đầu
    case Replace = 'replace';       // Thay thế câu trả lời cũ
    case Supplement = 'supplement'; // Bổ sung
    case Followup = 'followup';     // Người hỏi hỏi tiếp

    public function label(): string
    {
        return __('qa.kind.'.$this->value);
    }
}

<?php

namespace App\Enums;

/** Kết quả nghiệm thu (acceptances.result); không bắt buộc (F-PRJ-04). */
enum AcceptanceResult: string
{
    case Pass = 'pass';               // Đạt
    case Conditional = 'conditional'; // Đạt có điều kiện
    case Fail = 'fail';               // Không đạt

    public function label(): string
    {
        return __('acceptance.result.'.$this->value);
    }
}

<?php

namespace App\Enums;

/** Loại yêu cầu so với quá trình trước (requirements.kind). Tên hiển thị dịch qua lang/vi/process.requirement_kind. */
enum RequirementKind: string
{
    case Add = 'add';
    case Edit = 'edit';
    case Remove = 'remove';

    public function label(): string
    {
        return __('process.requirement_kind.'.$this->value);
    }
}

<?php

namespace App\Enums;

/** Loại tài liệu (documents.kind). Tên hiển thị dịch qua lang/vi/document.kind. */
enum DocumentKind: string
{
    case Requirement = 'requirement';
    case Design = 'design';
    case Change = 'change';
    case Minutes = 'minutes';
    case Other = 'other';

    public function label(): string
    {
        return __('document.kind.'.$this->value);
    }
}

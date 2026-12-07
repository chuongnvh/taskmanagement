<?php

namespace App\Enums;

/** Mức thay đổi (processes.change_level); 'other' cho gõ tự do. Tên hiển thị dịch qua lang/vi/process.change_level. */
enum ChangeLevel: string
{
    case Minor = 'minor';
    case Major = 'major';
    case Hotfix = 'hotfix';
    case Other = 'other';

    public function label(): string
    {
        return __('process.change_level.'.$this->value);
    }
}

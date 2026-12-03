<?php

namespace App\Enums;

/** Trạng thái tài khoản (users.status). */
enum UserStatus: string
{
    case Pending = 'pending'; // Chờ kích hoạt
    case Active = 'active';   // Đang hoạt động
    case Locked = 'locked';   // Đã khóa

    public function label(): string
    {
        return __('user.status.'.$this->value);
    }
}

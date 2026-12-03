<?php

namespace App\Enums;

/** Vai trò trong công ty (roles.code). Tên hiển thị dịch qua lang/vi/role.php. */
enum RoleCode: string
{
    case Admin = 'admin';   // Quản lý
    case Pm = 'pm';         // Trưởng nhóm
    case Member = 'member'; // Nhân viên
    case Guest = 'guest';   // Khách

    public function label(): string
    {
        return __('role.'.$this->value);
    }

    /** Vai trò được chọn làm trưởng nhóm của một quá trình. */
    public function canLeadProcess(): bool
    {
        return in_array($this, [self::Admin, self::Pm], true);
    }
}

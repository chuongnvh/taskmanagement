<?php

namespace App\Support;

use App\Enums\RoleCode;
use App\Models\User;

/**
 * Trang đầu của mỗi vai trò sau khi đăng nhập (F-AUTH-01):
 * - Quản lý, Trưởng nhóm → Tổng quan
 * - Nhân viên → Việc của tôi
 * - Khách → một dự án: vào thẳng dự án đó; nhiều hoặc chưa có dự án: trang "Dự án của tôi".
 */
class HomeRoute
{
    public static function for(User $user): string
    {
        return match ($user->roleCode()) {
            RoleCode::Admin, RoleCode::Pm => route('overview'),
            RoleCode::Member => route('my-tasks'),
            RoleCode::Guest => self::forGuest($user),
        };
    }

    private static function forGuest(User $user): string
    {
        $projects = $user->projects()->limit(2)->get();

        return $projects->count() === 1
            ? route('projects.show', $projects->first())
            : route('my-projects');
    }
}

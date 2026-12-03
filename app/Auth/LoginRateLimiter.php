<?php

namespace App\Auth;

use Illuminate\Http\Request;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * Đếm số lần đăng nhập SAI theo email + địa chỉ máy (F-AUTH-01):
 * sai 5 lần liên tiếp thì khóa tạm 15 phút; đăng nhập đúng thì xóa bộ đếm.
 *
 * Fortify mặc định khóa 60 giây; lớp này chỉ đổi thời gian khóa.
 * Số lần tối đa (5) giữ nguyên như Fortify.
 */
class LoginRateLimiter extends FortifyLoginRateLimiter
{
    public const LOCK_SECONDS = 15 * 60;

    public function increment(Request $request)
    {
        $this->limiter->hit($this->throttleKey($request), self::LOCK_SECONDS);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xác minh 2 bước chỉ dành cho Quản lý (F-AUTH-01).
 *
 * Fortify mở các route bật/tắt/xác nhận/mã dự phòng cho MỌI người đã đăng nhập;
 * middleware này từ chối (403) khi người gọi không phải Quản lý, kể cả gửi thẳng không qua giao diện.
 * Trang nhập mã khi đăng nhập (two-factor.login) không bị ảnh hưởng.
 */
class RestrictTwoFactorToAdmins
{
    public function handle(Request $request, Closure $next): Response
    {
        $name = (string) $request->route()?->getName();

        $isManagementRoute = str_starts_with($name, 'two-factor.') && ! str_starts_with($name, 'two-factor.login');

        if ($isManagementRoute && ! $request->user()?->isAdmin()) {
            abort(403);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đặt ngôn ngữ giao diện cho mỗi yêu cầu.
 *
 * Giai đoạn 0: đọc lựa chọn lưu trong phiên làm việc (session).
 * Giai đoạn 1 sẽ ưu tiên users.locale của người đã đăng nhập.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (is_string($locale) && array_key_exists($locale, config('gonviec.locales'))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đặt ngôn ngữ giao diện cho mỗi yêu cầu (F-AUTH-03).
 *
 * - Đã đăng nhập: theo users.locale (nhớ theo người, dùng được trên mọi máy).
 * - Chưa đăng nhập (trang Đăng nhập…): theo lựa chọn lưu trong phiên làm việc của trình duyệt.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('locale');

        if (is_string($locale) && array_key_exists($locale, config('gonviec.locales'))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tiêu đề bảo mật gửi kèm mọi trang (rà soát bảo mật GĐ6).
 * - Không cho trang web khác nhúng trang của ta vào khung (chống lừa bấm nút – clickjacking).
 *   Vẫn cho chính trang của ta nhúng, vì trang Tài liệu xem trước PDF trong khung.
 * - Trình duyệt không được đoán kiểu tệp; không gửi đường dẫn đầy đủ sang trang khác.
 * - Chạy HTTPS thì bắt trình duyệt luôn dùng HTTPS (HSTS).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "frame-ancestors 'self'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
        ];
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}

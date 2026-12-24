<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Giới hạn "Gửi liên kết đặt lại" (F-AUTH-02) theo địa chỉ IP.
 * Laravel chỉ giới hạn 1 thư/phút cho MỖI email; giới hạn này chặn một máy gửi hàng loạt
 * cho nhiều email khác nhau (thư rác, tốn hạn mức gửi thư). Route của Fortify không có chỗ gắn throttle.
 */
class ThrottlePasswordResetRequests
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->routeIs('password.email')) {
            return $next($request);
        }

        $key = 'forgot-password:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('passwords.throttled')]);
        }
        RateLimiter::hit($key, self::DECAY_SECONDS);

        return $next($request);
    }
}

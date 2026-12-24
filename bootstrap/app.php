<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RestrictTwoFactorToAdmins;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottlePasswordResetRequests;
use App\Support\HomeRoute;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Đặt ngôn ngữ giao diện cho mọi trang web (đọc sau khi phiên làm việc đã mở).
        $middleware->web(append: [
            SetLocale::class,
            // Tài khoản bị khóa giữa chừng thì đăng xuất ngay ở yêu cầu tiếp theo.
            EnsureUserIsActive::class,
            // Route bật/tắt xác minh 2 bước của Fortify chỉ dành cho Quản lý.
            RestrictTwoFactorToAdmins::class,
            // Quên mật khẩu: tối đa 5 lần/phút cho mỗi địa chỉ IP.
            ThrottlePasswordResetRequests::class,
        ]);

        // Tiêu đề bảo mật cho mọi phản hồi (chống nhúng khung, đoán kiểu tệp; HSTS khi chạy HTTPS).
        $middleware->append(SecurityHeaders::class);

        // Chưa đăng nhập → trang Đăng nhập. Đã đăng nhập mà mở trang Đăng nhập → trang đầu theo vai trò.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => HomeRoute::for($request->user()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

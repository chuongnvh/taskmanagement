<?php

namespace App\Providers;

use App\Rules\HasUppercase;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Quy tắc mật khẩu dùng chung (F-AUTH-02): ít nhất 8 ký tự, có chữ số, có chữ in hoa.
        // Dùng ở mọi nơi đặt mật khẩu: Password::defaults().
        Password::defaults(fn () => Password::min(8)->numbers()->rules([new HasUppercase]));
    }
}

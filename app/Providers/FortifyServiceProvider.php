<?php

namespace App\Providers;

use App\Auth\LoginRateLimiter;
use App\Enums\UserStatus;
use App\Http\Responses\LoginResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * Đăng nhập bằng Laravel Fortify (F-AUTH-01). Xem thêm config/fortify.php.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Sai 5 lần liên tiếp khóa 15 phút (Fortify mặc định 60 giây).
        $this->app->bind(FortifyLoginRateLimiter::class, LoginRateLimiter::class);

        // Sau đăng nhập vào trang đầu theo vai trò.
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input('email'))->first();

            // Sai email, sai mật khẩu, hoặc chưa kích hoạt (chưa có mật khẩu): cùng một thông báo chung,
            // không tiết lộ email có tồn tại hay không. Fortify tự tăng bộ đếm lần sai.
            if (! $user || $user->password === null || ! Hash::check($request->input('password'), $user->password)) {
                return null;
            }

            // Chỉ báo "đã bị khóa" khi email và mật khẩu đều đúng.
            if ($user->status === UserStatus::Locked) {
                throw ValidationException::withMessages(['email' => __('auth.locked')]);
            }

            return $user->status === UserStatus::Active ? $user : null;
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}

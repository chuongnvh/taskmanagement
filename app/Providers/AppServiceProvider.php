<?php

namespace App\Providers;

use App\Enums\PermissionCode;
use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Rules\HasUppercase;
use App\Support\DateFormat;
use Illuminate\Auth\Events\Login;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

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

        $this->defineGates();

        // Định dạng ngày theo ngôn ngữ: $d->localDate(), localDateTime(), localDayMonth(), localMonth().
        DateFormat::registerMacros();

        // Ghi thời điểm đăng nhập gần nhất, không làm đổi updated_at (không phải sửa hồ sơ).
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                // toBase(): cập nhật thẳng, không để Eloquent tự ghi updated_at.
                User::whereKey($event->user->id)->toBase()->update(['last_login_at' => now()]);
            }
        });

        // Nhật ký các thay đổi xác minh 2 bước (thay đổi quan trọng về bảo mật).
        Event::listen(TwoFactorAuthenticationConfirmed::class, fn ($e) => ActivityLog::record('user.2fa_enable', $e->user));
        Event::listen(TwoFactorAuthenticationDisabled::class, fn ($e) => ActivityLog::record('user.2fa_disable', $e->user));
        Event::listen(RecoveryCodesGenerated::class, fn ($e) => ActivityLog::record('user.2fa_recovery_regenerate', $e->user));

        // Thông báo (F-NTF-01): ghi lúc đã gửi email vào dòng thông báo tương ứng.
        Event::listen(NotificationSent::class, function (NotificationSent $e) {
            if ($e->channel === 'mail' && $e->notification instanceof AppNotification) {
                DB::table('notifications')->where('id', $e->notification->id)->update(['email_sent_at' => now()]);
            }
        });

        // Menu trái: danh sách dự án người dùng được xem.
        View::composer('layouts.partials.sidebar', function ($view) {
            $user = auth()->user();

            $projects = $user === null ? collect() : ($user->isAdmin()
                ? Project::query()
                : $user->projects()
            )->orderByRaw('status = ? desc', [ProjectStatus::Active->value])->orderBy('name')->get();

            $view->with('navProjects', $projects);
        });
    }

    /**
     * Quyền theo vai trò (KT-06), kiểm tra ở máy chủ. Mỗi mã quyền trong bảng quyền (F-USR-01)
     * là một Gate cùng tên, ví dụ Gate::allows('admin.manage') hoặc middleware can:task.view.
     * Tất cả đọc qua User::hasPermission() (một chỗ duy nhất).
     * Phạm vi (dự án tham gia, quá trình mình làm trưởng nhóm) nằm ở Policy, ví dụ ProjectPolicy.
     */
    private function defineGates(): void
    {
        foreach (PermissionCode::cases() as $code) {
            Gate::define($code->value, fn (User $user) => $user->hasPermission($code));
        }

        // Trang cài xác minh 2 bước của chính mình: chỉ Quản lý (F-AUTH-01). Không nằm trong bảng quyền.
        Gate::define('manage-own-two-factor', fn (User $user) => $user->isAdmin());
    }
}

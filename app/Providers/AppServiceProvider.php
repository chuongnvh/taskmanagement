<?php

namespace App\Providers;

use App\Enums\ProjectStatus;
use App\Enums\RoleCode;
use App\Models\Project;
use App\Models\User;
use App\Rules\HasUppercase;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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

        $this->defineGates();

        // Ghi thời điểm đăng nhập gần nhất, không làm đổi updated_at (không phải sửa hồ sơ).
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                // toBase(): cập nhật thẳng, không để Eloquent tự ghi updated_at.
                User::whereKey($event->user->id)->toBase()->update(['last_login_at' => now()]);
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
     * Quyền vào từng màn hình theo vai trò (KT-06), kiểm tra ở máy chủ.
     * Quyền theo dự án nằm ở App\Policies\ProjectPolicy.
     * Ma trận phân quyền chỉnh được (F-USR-01) sẽ được nối vào đây ở bước 1e.
     */
    private function defineGates(): void
    {
        // Tổng quan, Việc của tôi: mọi vai trò trừ Khách (F-PRJ-01, F-TSK-02).
        Gate::define('view-overview', fn (User $user) => ! $user->hasRole(RoleCode::Guest));
        Gate::define('view-my-tasks', fn (User $user) => ! $user->hasRole(RoleCode::Guest));

        // Nhân viên và phân quyền, Thiết lập ngày lễ: chỉ Quản lý (F-USR-01, F-HOL-01).
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-holidays', fn (User $user) => $user->isAdmin());

        // Quản lý chi phí: Quản lý và Trưởng nhóm (F-COST-01).
        Gate::define('view-costs', fn (User $user) => $user->hasRole(RoleCode::Admin, RoleCode::Pm));
    }
}

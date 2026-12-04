<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocaleController;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\Project;
use App\Support\HomeRoute;
use Illuminate\Support\Facades\Route;

/*
| Đăng nhập, đăng xuất: do Laravel Fortify tạo (/login, /logout). Xem FortifyServiceProvider.
|
| Mọi trang dưới đây phải đăng nhập. Quyền vào từng trang kiểm tra ở máy chủ bằng Gate/Policy
| (AppServiceProvider::defineGates, App\Policies\ProjectPolicy), kể cả khi gõ thẳng đường dẫn.
| Các trang chưa làm tới vẫn là trang tạm có tiêu đề đúng (giai đoạn ghi trong docs/ke-hoach.md).
*/

// Chuyển ngôn ngữ: dùng được cả ở trang Đăng nhập (chưa đăng nhập).
Route::post('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', array_keys(config('gonviec.locales')))
    ->name('locale.update');

// Kích hoạt tài khoản qua thư mời (F-AUTH-02): chỉ khi chưa đăng nhập.
// Quên mật khẩu (/forgot-password, /reset-password/{token}) do Fortify tạo.
Route::middleware('guest')->group(function () {
    Route::get('/invitations', [InvitationController::class, 'help'])->name('invitation.help');
    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'store'])
        ->middleware('throttle:10,1')->name('invitation.store');
});

Route::middleware('auth')->group(function () {
    // Trang gốc: vào trang đầu theo vai trò.
    Route::get('/', fn () => redirect(HomeRoute::for(auth()->user())))->name('home');

    Route::view('/overview', 'placeholder', ['titleKey' => 'nav.overview', 'phase' => 5])
        ->middleware('can:overview.view')->name('overview');
    Route::view('/my-tasks', 'placeholder', ['titleKey' => 'nav.my_tasks', 'phase' => 3])
        ->middleware('can:task.update_own')->name('my-tasks');
    // Nhân viên và phân quyền (F-USR-01): component Livewire, mọi thao tác kiểm tra admin.manage ở máy chủ.
    Route::get('/users', UsersIndex::class)->middleware('can:admin.manage')->name('users');
    Route::view('/costs', 'placeholder', ['titleKey' => 'nav.costs', 'phase' => 4])
        ->middleware('can:budget.view')->name('costs');
    Route::view('/holidays', 'placeholder', ['titleKey' => 'nav.holidays', 'phase' => 4])
        ->middleware('can:admin.manage')->name('holidays');

    // Xác minh 2 bước của chính mình (chỉ Quản lý). Vào trang phải nhập lại mật khẩu (password.confirm),
    // sau đó các nút bật/tắt/tạo lại mã dự phòng gửi tới route của Fortify.
    Route::view('/security', 'security')
        ->middleware(['can:manage-own-two-factor', 'password.confirm'])->name('security');

    // Dự án của tôi: trang đầu của Khách được mời vào nhiều (hoặc chưa có) dự án.
    Route::get('/my-projects', fn () => view('projects.mine', [
        'projects' => auth()->user()->projects()->orderBy('name')->get(),
    ]))->name('my-projects');

    // Trang một dự án (Lịch sử dự án làm ở giai đoạn 2). Đường dẫn theo mã dự án, ví dụ /projects/WEB.
    Route::get('/projects/{project}', fn (Project $project) => view('placeholder', [
        'title' => $project->name,
        'phase' => 2,
    ]))->middleware('can:view,project')->name('projects.show');
});

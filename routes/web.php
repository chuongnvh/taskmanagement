<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

/*
| Giai đoạn 0: chỉ có khung giao diện. Mỗi mục menu mở một trang tạm có tiêu đề đúng;
| màn hình thật được làm ở giai đoạn ghi trong docs/ke-hoach.md.
| Giai đoạn 1 sẽ thêm đăng nhập và chuyển trang đầu theo vai trò.
*/

// Tạo đường dẫn theo tên route (không viết cứng "/overview") để chạy đúng cả khi
// dự án nằm trong thư mục con, ví dụ http://localhost:8888/taskmanagement.
Route::get('/', fn () => redirect()->route('overview'));

Route::view('/overview', 'placeholder', ['titleKey' => 'nav.overview', 'phase' => 5])->name('overview');
Route::view('/my-tasks', 'placeholder', ['titleKey' => 'nav.my_tasks', 'phase' => 3])->name('my-tasks');
Route::view('/users', 'placeholder', ['titleKey' => 'nav.users', 'phase' => 1])->name('users');
Route::view('/costs', 'placeholder', ['titleKey' => 'nav.costs', 'phase' => 4])->name('costs');
Route::view('/holidays', 'placeholder', ['titleKey' => 'nav.holidays', 'phase' => 4])->name('holidays');

Route::post('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', array_keys(config('gonviec.locales')))
    ->name('locale.update');

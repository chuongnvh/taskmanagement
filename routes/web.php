<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocaleController;
use App\Livewire\Activity\Index as ActivityIndex;
use App\Livewire\Costs\Index as CostsIndex;
use App\Livewire\Holidays\Index as HolidaysIndex;
use App\Livewire\Processes\Board as ProcessBoard;
use App\Livewire\Processes\Close as ProcessClose;
use App\Livewire\Processes\Create as ProcessCreate;
use App\Livewire\Processes\Documents as ProcessDocuments;
use App\Livewire\Projects\Form as ProjectForm;
use App\Livewire\Projects\History as ProjectHistory;
use App\Livewire\Projects\Questions as ProjectQuestions;
use App\Livewire\Tasks\MyTasks;
use App\Livewire\Users\Index as UsersIndex;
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

    Route::get('/overview', fn () => view('placeholder', [
        'titleKey' => 'nav.overview',
        'phase' => 5,
        'actions' => [[
            'label' => '+ '.__('project.form.new_project'),
            'url' => route('projects.create'),
            'can' => 'admin.manage',
            'primary' => true,
        ]],
    ]))->middleware('can:overview.view')->name('overview');
    // Việc của tôi (F-TSK-02): việc được giao cho mình ở mọi dự án; nơi duy nhất cập nhật % tiến độ.
    Route::get('/my-tasks', MyTasks::class)->middleware('can:task.update_own')->name('my-tasks');
    // Nhân viên và phân quyền (F-USR-01): component Livewire, mọi thao tác kiểm tra admin.manage ở máy chủ.
    Route::get('/users', UsersIndex::class)->middleware('can:admin.manage')->name('users');
    // Quản lý chi phí (F-COST-01): Quản lý và Trưởng nhóm. Quyền từng thao tác: TimeEntryPolicy, admin.manage.
    Route::get('/costs', CostsIndex::class)->middleware('can:budget.view')->name('costs');
    // Thiết lập ngày lễ (F-HOL-01): chỉ Quản lý; mọi thao tác kiểm tra admin.manage ở máy chủ (ManageHolidays).
    Route::get('/holidays', HolidaysIndex::class)->middleware('can:admin.manage')->name('holidays');
    Route::get('/activity', ActivityIndex::class)->middleware('can:admin.manage')->name('activity');

    // Xác minh 2 bước của chính mình (chỉ Quản lý). Vào trang phải nhập lại mật khẩu (password.confirm),
    // sau đó các nút bật/tắt/tạo lại mã dự phòng gửi tới route của Fortify.
    Route::view('/security', 'security')
        ->middleware(['can:manage-own-two-factor', 'password.confirm'])->name('security');

    // Dự án của tôi: trang đầu của Khách được mời vào nhiều (hoặc chưa có) dự án.
    Route::get('/my-projects', fn () => view('projects.mine', [
        'projects' => auth()->user()->projects()->orderBy('name')->get(),
    ]))->name('my-projects');

    // Tạo dự án, Thiết lập dự án (F-PRJ-00): chỉ Quản lý. Đặt trước /projects/{project}.
    Route::get('/projects/create', ProjectForm::class)->middleware('can:admin.manage')->name('projects.create');
    Route::get('/projects/{project}/settings', ProjectForm::class)->middleware('can:admin.manage')->name('projects.settings');

    // Lịch sử dự án (F-PRJ-02). Đường dẫn theo mã dự án, ví dụ /projects/WEB (?v=v1.1 chọn quá trình).
    // Hỏi & đáp của dự án (F-QA-01). Quyền từng thao tác: QuestionPolicy.
    Route::get('/projects/{project}/qa', ProjectQuestions::class)->middleware('can:view,project')->name('projects.qa');

    Route::get('/projects/{project}', ProjectHistory::class)->middleware('can:view,project')->name('projects.show');

    // Mở quá trình mới (F-PRJ-03): chỉ Quản lý (ProcessPolicy::create). Đặt trước route có {process:code};
    // mã "new" bị cấm đặt cho quá trình (App\Support\ProcessCode::RESERVED).
    Route::get('/projects/{project}/processes/new', ProcessCreate::class)
        ->middleware('can:create,App\Models\Process,project')->name('processes.create');

    // Bảng phân công việc của một quá trình (F-TSK-01, làm ở bước 2e). Ví dụ /projects/WEB/processes/v1.1.
    // Khách không xem được (task.view ✗ trong ma trận quyền).
    Route::get('/projects/{project}/processes/{process:code}', ProcessBoard::class)
        ->middleware(['can:view,project', 'can:task.view'])->scopeBindings()->name('processes.board');

    // Tài liệu theo quá trình (F-DOC-01). Khách không xem được (document.view ✗); quyền chi tiết ở DocumentPolicy.
    Route::get('/projects/{project}/processes/{process:code}/documents', ProcessDocuments::class)
        ->middleware(['can:view,project', 'can:document.view'])->scopeBindings()->name('processes.documents');

    // Đóng quá trình và nghiệm thu (F-PRJ-04): trưởng nhóm của quá trình hoặc Quản lý (ProcessPolicy::close).
    Route::get('/projects/{project}/processes/{process:code}/close', ProcessClose::class)
        ->middleware(['can:view,project', 'can:close,process'])->scopeBindings()->name('processes.close');

    // Tải xuống, xem trước tệp: luôn qua đây để kiểm tra quyền (tệp không có đường dẫn web trực tiếp).
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
});

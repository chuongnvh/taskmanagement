<?php

use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\User;

/*
| Lệnh cài đặt lần đầu: php artisan gonviec:install
*/

it('tạo tên công ty và tài khoản Quản lý đầu tiên', function () {
    $this->artisan('gonviec:install', [
        '--company' => 'Công ty Hoa Sen',
        '--name' => 'Nguyễn Văn An',
        '--email' => 'An@HoaSen.VN',
        '--password' => 'Matkhau123',
    ])->assertSuccessful();

    $admin = User::sole();

    expect(CompanySetting::current()->name)->toBe('Công ty Hoa Sen')
        ->and($admin->email)->toBe('an@hoasen.vn')
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->status)->toBe(UserStatus::Active)
        ->and(password_verify('Matkhau123', $admin->password))->toBeTrue()
        ->and(ActivityLog::where('action', 'system.install')->count())->toBe(1);
});

it('hỏi từng thông tin khi không truyền tùy chọn', function () {
    $this->artisan('gonviec:install')
        ->expectsQuestion('Tên công ty', 'Công ty Hoa Sen')
        ->expectsQuestion('Họ tên Quản lý đầu tiên', 'Nguyễn Văn An')
        ->expectsQuestion('Email đăng nhập của Quản lý', 'an@hoasen.vn')
        ->expectsQuestion('Mật khẩu', 'Matkhau123')
        ->expectsQuestion('Nhập lại mật khẩu', 'Matkhau123')
        ->assertSuccessful();

    expect(User::sole()->full_name)->toBe('Nguyễn Văn An');
});

it('từ chối chạy khi đã có Quản lý', function () {
    $this->artisan('gonviec:install', [
        '--company' => 'Công ty A', '--name' => 'Người A', '--email' => 'a@a.vn', '--password' => 'Matkhau123',
    ])->assertSuccessful();

    $this->artisan('gonviec:install', [
        '--company' => 'Công ty B', '--name' => 'Người B', '--email' => 'b@b.vn', '--password' => 'Matkhau123',
    ])->expectsOutputToContain('Hệ thống đã có Quản lý')->assertFailed();

    expect(User::count())->toBe(1)
        ->and(CompanySetting::current()->name)->toBe('Công ty A');
});

it('báo lỗi tiếng Việt khi mật khẩu không đủ điều kiện', function (string $password, string $message) {
    $this->artisan('gonviec:install', [
        '--company' => 'Công ty A', '--name' => 'Người A', '--email' => 'a@a.vn', '--password' => $password,
    ])->expectsOutputToContain($message)->assertFailed();

    expect(User::count())->toBe(0);
})->with([
    'ngắn hơn 8 ký tự' => ['Ab1', 'ít nhất 8 ký tự'],
    'không có chữ số' => ['Matkhauabc', 'ít nhất một chữ số'],
    'không có chữ in hoa' => ['matkhau123', 'ít nhất một chữ in hoa'],
]);

it('báo lỗi khi email sai định dạng', function () {
    $this->artisan('gonviec:install', [
        '--company' => 'Công ty A', '--name' => 'Người A', '--email' => 'khong-phai-email', '--password' => 'Matkhau123',
    ])->expectsOutputToContain('Email phải là địa chỉ email hợp lệ')->assertFailed();
});

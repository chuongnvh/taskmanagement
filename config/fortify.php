<?php

use Laravel\Fortify\Features;

/*
| Cấu hình Laravel Fortify (đăng nhập). Giao diện tự làm theo bản thiết kế (views = true).
| Chỉ bật đúng chức năng có trong đặc tả: đăng nhập, quên mật khẩu, xác minh 2 bước (xem 'features').
| Kích hoạt tài khoản qua thư mời không dùng Fortify (App\Http\Controllers\InvitationController).
| Không có tự đăng ký (mọi tài khoản do Quản lý mời), không có trang sửa hồ sơ hay passkey.
*/
return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    // Email nhập vào được đổi sang chữ thường trước khi so (email lưu chữ thường).
    'lowercase_usernames' => true,

    // Không dùng: trang đầu sau đăng nhập tùy theo vai trò (App\Support\HomeRoute).
    'home' => '/',

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    /*
    | Để trống giới hạn "login": Fortify dùng bộ đếm số lần đăng nhập SAI
    | (App\Auth\LoginRateLimiter: sai 5 lần liên tiếp khóa 15 phút, đăng nhập đúng thì xóa bộ đếm).
    | Nếu đặt tên giới hạn ở đây, Fortify sẽ đếm cả lần đăng nhập đúng.
    */
    'limiters' => [
        'login' => null,
        'two-factor' => 'two-factor',
    ],

    'views' => true,

    'features' => [
        // Quên mật khẩu (F-AUTH-02): link đặt lại hiệu lực 60 phút, dùng một lần
        // (config/auth.php passwords.users.expire). Chỉ tài khoản đang hoạt động nhận được thư.
        Features::resetPasswords(),

        // Xác minh 2 bước (F-AUTH-01), chỉ dành cho Quản lý: mã 6 số từ ứng dụng xác thực.
        // confirm: phải nhập mã một lần để xác nhận đã cài đúng thì mới có hiệu lực.
        // confirmPassword: bật, tắt, xem mã dự phòng phải nhập lại mật khẩu.
        // Chặn vai trò khác: App\Http\Middleware\RestrictTwoFactorToAdmins.
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],

];

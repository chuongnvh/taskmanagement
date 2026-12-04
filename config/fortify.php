<?php

use Laravel\Fortify\Features;

/*
| Cấu hình Laravel Fortify (đăng nhập). Giao diện tự làm theo bản thiết kế (views = true).
| Chỉ bật đúng chức năng có trong đặc tả; các bước sau bật thêm:
| - Bước 1c: xác minh 2 bước (Features::twoFactorAuthentication).
| - Bước 1d: quên mật khẩu (Features::resetPasswords).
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

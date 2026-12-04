<?php

// Xác minh 2 bước của Quản lý (F-AUTH-01): trang cài đặt, thanh nhắc, trang nhập mã khi đăng nhập.
return [
    'title' => 'Xác minh 2 bước',
    'banner' => 'Hãy bật xác minh 2 bước để bảo vệ tài khoản Quản lý.',
    'banner_action' => 'Bật ngay',
    'open_settings' => 'Mở cài đặt xác minh 2 bước',

    'intro' => 'Khi đăng nhập, ngoài mật khẩu bạn nhập thêm mã 6 số trong ứng dụng xác thực trên điện thoại (Google Authenticator, Microsoft Authenticator…).',
    'status_off' => 'Chưa bật',
    'status_on' => 'Đang bật',
    'enable' => 'Bật xác minh 2 bước',

    'setup_title' => 'Cài trên điện thoại',
    'setup_step1' => 'Mở ứng dụng xác thực, chọn thêm tài khoản và quét mã QR dưới đây.',
    'setup_manual' => 'Không quét được? Nhập khóa này vào ứng dụng:',
    'setup_step2' => 'Nhập mã 6 số đang hiện trong ứng dụng để xác nhận.',
    'code' => 'Mã xác minh',
    'confirm' => 'Xác nhận và bật',
    'cancel' => 'Hủy cài đặt',

    'enabled_since' => 'Đã bật từ :date.',
    'recovery_title' => 'Mã dự phòng',
    'recovery_intro' => 'Lưu các mã này ở nơi an toàn. Khi không có điện thoại, mỗi mã dùng được để đăng nhập một lần.',
    'recovery_once' => 'Các mã chỉ hiện lúc này. Hãy sao chép hoặc ghi lại ngay.',
    'copy' => 'Sao chép',
    'copied' => 'Đã sao chép',
    'regenerate' => 'Tạo mã dự phòng mới',
    'regenerate_hint' => 'Mã cũ sẽ không dùng được nữa.',
    'disable' => 'Tắt xác minh 2 bước',
    'disable_hint' => 'Dùng khi đổi điện thoại: tắt rồi bật lại để quét mã mới. Khi tắt, thanh nhắc sẽ hiện lại.',
    'disable_confirm' => 'Tắt xác minh 2 bước? Tài khoản chỉ còn được bảo vệ bằng mật khẩu.',

    'flash' => [
        'enabled' => 'Đã bật xác minh 2 bước.',
        'disabled' => 'Đã tắt xác minh 2 bước.',
        'regenerated' => 'Đã tạo mã dự phòng mới.',
    ],

    // Trang nhập mã khi đăng nhập.
    'challenge' => [
        'intro' => 'Tài khoản Quản lý cần thêm một bước. Nhập mã 6 số đang hiện trong ứng dụng xác thực trên điện thoại.',
        'recovery_intro' => 'Nhập một trong các mã dự phòng bạn đã lưu khi bật xác minh 2 bước.',
        'recovery_code' => 'Mã dự phòng',
        'submit' => 'Xác minh',
        'use_recovery' => 'Dùng mã dự phòng',
        'use_app' => 'Dùng mã trong ứng dụng',
        'back' => '← Quay lại',
    ],

    // Trang nhập lại mật khẩu.
    'confirm_password' => [
        'title' => 'Nhập lại mật khẩu',
        'intro' => 'Để an toàn, hãy nhập lại mật khẩu trước khi thay đổi cài đặt bảo mật.',
        'submit' => 'Tiếp tục',
        'back' => '← Quay lại',
    ],

    // Lệnh php artisan gonviec:reset-2fa
    'reset' => [
        'not_found' => 'Không có tài khoản nào dùng email này.',
        'not_enabled' => 'Tài khoản :email chưa bật xác minh 2 bước, không cần tắt.',
        'confirm' => 'Tắt xác minh 2 bước của :name (:email)?',
        'done' => 'Đã tắt xác minh 2 bước của :email. Người này đăng nhập bằng mật khẩu rồi bật lại trên điện thoại mới.',
    ],
];

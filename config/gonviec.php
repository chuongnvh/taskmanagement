<?php

/*
| Cấu hình riêng của Gọn Việc (không phụ thuộc công ty).
| Cài đặt theo công ty (tên, múi giờ, loại tiền…) nằm trong bảng company_settings.
*/

return [

    /*
    | Ngôn ngữ giao diện: mã → nhãn trên nút chuyển ngôn ngữ.
    | Nhãn giữ nguyên chữ gốc của từng ngôn ngữ (không dịch), để người đọc nhận ra ngôn ngữ của mình.
    | Bản đầu chỉ điền đủ "vi"; chữ chưa dịch sang ja/en sẽ hiện tiếng Việt (fallback_locale).
    */
    'locales' => [
        'vi' => 'VI',
        'ja' => '日本語',
        'en' => 'EN',
    ],

    // Tên đầy đủ trên nút chuyển ngôn ngữ ở trang Đăng nhập (theo thiết kế).
    'locale_names' => [
        'vi' => 'Tiếng Việt',
        'ja' => '日本語',
        'en' => 'English',
    ],

    /*
    | Mật khẩu chung của các tài khoản dữ liệu mẫu (php artisan migrate:fresh --seed).
    | Chỉ dùng trên máy phát triển; cài thật không chạy dữ liệu mẫu.
    */
    'seed_password' => env('SEED_PASSWORD', 'Matkhau@123'),

];

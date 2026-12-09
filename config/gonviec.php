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
    | Màu nhận diện dự án (đặc tả F-PRJ-00, theo bản thiết kế): mã màu → khóa tên màu (lang/vi/project.php).
    */
    'project_colors' => [
        '#3B82F6' => 'blue',
        '#F97316' => 'orange',
        '#A855F7' => 'purple',
        '#22C55E' => 'green',
        '#EC4899' => 'pink',
        '#64748B' => 'gray',
    ],

    /*
    | Tài liệu (F-DOC-01, database.md "Quy tắc tải file").
    | - documents_disk: ổ lưu tệp (config/filesystems.php); máy phát triển dùng "documents", chạy thật có thể "s3".
    | - upload_max_kb: tối đa 50 MB mỗi tệp (CLAUDE.md quy tắc 9). php.ini phải cho phép lớn hơn mức này
    |   (upload_max_filesize, post_max_size).
    | - blocked_extensions: tệp chứa mã chạy được, bị chặn theo đuôi; nội dung thật kiểm tra ở App\Support\UploadGuard.
    */
    'documents_disk' => env('DOCUMENTS_DISK', 'documents'),
    'upload_max_kb' => 51200,
    'blocked_extensions' => [
        'php', 'phtml', 'js', 'mjs', 'ts', 'html', 'htm', 'svg', 'xml', 'py', 'rb', 'pl', 'sh', 'bash',
        'bat', 'cmd', 'ps1', 'vbs', 'exe', 'msi', 'dll', 'com', 'scr', 'jar', 'apk', 'app',
    ],

    /*
    | Mật khẩu chung của các tài khoản dữ liệu mẫu (php artisan migrate:fresh --seed).
    | Chỉ dùng trên máy phát triển; cài thật không chạy dữ liệu mẫu.
    */
    'seed_password' => env('SEED_PASSWORD', 'Matkhau@123'),

];

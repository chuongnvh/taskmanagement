<?php

/*
| Chỉ ghi đè phần tải tệp tạm của Livewire; các mục khác dùng mặc định của gói.
| Laravel trộn cấu hình theo khóa cấp đầu, nên mục temporary_file_upload phải ghi đủ các khóa con.
*/
return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        // Tối đa 50 MB (F-DOC-01). Kiểm tra loại tệp làm sau ở App\Support\UploadGuard.
        'rules' => ['required', 'file', 'max:51200'],
        'directory' => null,
        'middleware' => 'throttle:60,1',
        // Không tạo đường dẫn xem trước tạm cho SVG (SVG có thể chứa mã chạy được).
        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 10,
        'cleanup' => true,
    ],
];

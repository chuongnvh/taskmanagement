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

];

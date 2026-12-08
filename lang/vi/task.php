<?php

// Công việc: trạng thái, ưu tiên, loại dòng nhật ký tiến độ.
return [
    'status' => [
        'todo' => 'Chưa làm',
        'doing' => 'Đang làm',
        'review' => 'Đã làm, chờ kiểm tra',
        'rework' => 'Lỗi, sửa lại',
        'done' => 'Hoàn thành',
        'cancelled' => 'Hủy',
    ],
    'priority' => [
        'urgent' => 'Ngay lập tức',
        'high' => 'Cao',
        'normal' => 'Bình thường',
        'low' => 'Thấp',
    ],
    'action' => [
        'progress' => 'Cập nhật tiến độ',
        'submit' => 'Báo hoàn thành',
        'confirm' => 'Xác nhận hoàn thành',
        'return' => 'Trả lại',
        'cancel' => 'Hủy',
        'reopen' => 'Mở lại',
    ],
];

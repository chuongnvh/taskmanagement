<?php

// Việc của tôi (F-TSK-02).
return [
    'subtitle' => 'Xin chào :name. Cập nhật tiến độ cho các việc được giao cho bạn.',
    'today' => 'Hôm nay :date',
    'count' => ':count việc được giao',
    'groups' => [
        'rework' => 'Lỗi, sửa lại',
        'overdue' => 'Trễ hạn',
        'soon' => 'Sắp đến hạn',
        'doing' => 'Đang làm',
        'todo' => 'Chưa làm',
        'review' => 'Đã làm, chờ kiểm tra',
        'done' => 'Hoàn thành',
    ],
    'empty' => 'Bạn chưa được giao việc nào.',
    'pick' => 'Chọn một việc bên trái để cập nhật.',
    'list_label' => 'Danh sách việc của tôi',
    'select_aria' => 'Mở việc :title',
    'needs_help' => 'Đang báo vướng mắc',

    'meta' => ':project · :process · Trưởng nhóm: :lead',
    'due_full' => 'Hạn :date',
    'requirement' => 'Thuộc yêu cầu',
    'description' => 'Mô tả',
    'rework_reason' => 'Lý do trả lại',
    'open_board' => 'Xem trên Bảng phân công việc',

    'locked' => 'Quá trình :code đã đóng: chỉ xem, không cập nhật tiến độ được.',
    'readonly' => [
        'review' => 'Bạn đã báo hoàn thành. Việc đang chờ trưởng nhóm :lead kiểm tra; khi bị trả lại bạn sẽ cập nhật tiếp được.',
        'done' => 'Việc đã được xác nhận hoàn thành.',
    ],

    'update' => 'Cập nhật tiến độ',
    'current_to_new' => 'Hiện tại :from% →',
    'pct_label' => 'Tiến độ mới (bước 5%)',
    'quick' => 'Chọn nhanh',
    'note' => 'Đã làm được gì?',
    'note_hint' => '(trưởng nhóm sẽ thấy ghi chú này)',
    'note_placeholder' => 'Ví dụ: Xong phần giao diện, còn kết nối gửi email.',
    'note_required_hint' => 'Bạn đang giảm tiến độ: bắt buộc ghi chú lý do.',
    'submit_hint' => 'Đặt 100% sẽ chuyển việc sang Đã làm, chờ kiểm tra để trưởng nhóm :lead kiểm tra.',
    'rework_hint' => 'Việc đang ở "Lỗi, sửa lại": cập nhật % vẫn giữ trạng thái này cho đến khi bạn báo hoàn thành lại.',
    'needs_help_label' => 'Tôi đang gặp vướng mắc, cần trưởng nhóm hỗ trợ',
    'save' => 'Lưu cập nhật',
    'submit' => 'Báo hoàn thành',
    'saved' => 'Đã lưu cập nhật tiến độ.',
    'submitted' => 'Đã báo hoàn thành. Việc chuyển sang "Đã làm, chờ kiểm tra" để trưởng nhóm :lead kiểm tra.',

    'logs' => 'Nhật ký cập nhật',
    'logs_empty' => 'Chưa có cập nhật nào.',
    'log_help' => 'Báo vướng mắc',

    'errors' => [
        'not_allowed' => 'Việc đang ở trạng thái ":status" nên không cập nhật tiến độ được.',
        'pct' => 'Tiến độ phải từ 0 đến 100, bước 5%.',
        'note_required_decrease' => 'Giảm tiến độ thì bắt buộc ghi chú lý do.',
        'nothing' => 'Chưa có gì thay đổi: đổi tiến độ, ghi chú hoặc báo vướng mắc rồi lưu.',
    ],
];

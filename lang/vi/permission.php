<?php

// Bảng quyền theo vai trò (đặc tả F-USR-01). Khóa theo PermissionCode::nameKey().
return [
    'groups' => [
        'overview' => 'Tổng quan',
        'process' => 'Quá trình',
        'task' => 'Công việc',
        'document' => 'Tài liệu',
        'qa' => 'Hỏi đáp',
        'time' => 'Giờ làm',
        'admin' => 'Quản trị',
    ],

    'scope' => [
        'own_process' => 'quá trình mình làm trưởng nhóm',
        'led_projects' => 'dự án có quá trình mình làm trưởng nhóm',
    ],

    'overview_view' => ['label' => 'Xem Tổng quan', 'hint' => 'Danh sách dự án, đèn tình trạng, rủi ro'],
    'budget_view' => ['label' => 'Xem ngân sách, chi phí dự án', 'hint' => 'Ở Tổng quan, Lịch sử dự án, Quản lý chi phí'],
    'process_close' => ['label' => 'Đóng quá trình', 'hint' => 'Kèm biểu mẫu nghiệm thu (không bắt buộc)'],
    'task_view' => ['label' => 'Xem Bảng phân công việc', 'hint' => 'Mọi việc trong quá trình'],
    'task_manage' => ['label' => 'Quản lý công việc', 'hint' => 'Tạo, giao, sửa, xóa; xác nhận, trả lại, hủy, mở lại; trọng số'],
    'task_update_own' => ['label' => 'Cập nhật việc của mình', 'hint' => 'Tiến độ, báo vướng mắc, báo hoàn thành'],
    'document_view' => ['label' => 'Xem và tải tài liệu', 'hint' => 'Thiết kế, chỉnh sửa, biên bản…'],
    'document_upload' => ['label' => 'Tải lên tài liệu', 'hint' => 'Kể cả đính kèm câu hỏi'],
    'document_delete' => ['label' => 'Xóa tài liệu', 'hint' => 'Chỉ ở quá trình chưa đóng'],
    'qa_ask' => ['label' => 'Đặt câu hỏi', 'hint' => ''],
    'qa_answer' => ['label' => 'Trả lời câu hỏi', 'hint' => ''],
    'qa_replace_answer' => ['label' => 'Thay thế câu trả lời cũ', 'hint' => 'Câu cũ được giữ làm lịch sử'],
    'time_log' => ['label' => 'Nhập giờ làm', 'hint' => 'Ở Việc của tôi'],
    'time_approve' => ['label' => 'Duyệt giờ', 'hint' => 'Trưởng nhóm tự duyệt giờ của mình có ghi nhật ký'],
    'admin_manage' => ['label' => 'Quản trị', 'hint' => 'Nhân viên, dự án, quá trình và trưởng nhóm, ngày lễ, đơn giá, hệ số, loại tiền'],
];

<?php

// Bảng phân công việc (F-TSK-01).
return [
    'title' => 'Bảng phân công việc',
    'subtitle' => 'Quá trình :code · :from → :to · Trưởng nhóm: :lead · Hôm nay :today',
    'progress_note' => 'Tiến độ do người được giao cập nhật ở trang',
    'search' => 'Tìm công việc',
    'search_placeholder' => 'Tên việc hoặc người làm…',
    'locked' => 'Quá trình :code đã đóng: bảng chỉ để xem, không thêm, sửa hay chuyển trạng thái việc được.',

    'summary' => 'Tóm tắt',
    'task_count' => ':count việc',
    'overdue' => 'Trễ hạn',
    'progress' => 'Tiến độ',
    'progress_aria' => 'Tiến độ :pct phần trăm',

    'gantt' => 'Tiến trình công việc',
    'gantt_note' => 'xếp theo ngày bắt đầu · nền xám là ngày nghỉ · vạch đỏ là hôm nay',
    'col_task' => 'Công việc',
    'col_due' => 'Thời hạn',
    'bar_aria' => ':title: :from đến :to, :pct%, :status',
    'empty' => 'Quá trình này chưa có công việc nào.',
    'no_match' => 'Không có việc nào khớp với tìm kiếm hoặc bộ lọc.',

    'list' => 'Danh sách công việc',
    'filter_priority' => 'Lọc theo ưu tiên',
    'all' => 'Tất cả',
    'column_empty' => 'Chưa có công việc nào',
    'cancelled_group' => 'Đã hủy (:count)',
    'carried_from' => 'Chuyển từ :code',
    'due_date' => 'Hạn :date',
    'needs_help' => 'Đang báo vướng mắc',

    'due' => [
        'done' => 'Đã xong',
        'cancelled' => 'Đã hủy',
        'late' => 'Quá hạn :days ngày',
        'review_late' => 'Chờ kiểm tra, đã qua hạn :days ngày',
        'today' => 'Hết hạn hôm nay',
        'left' => 'Còn :days ngày',
    ],
];

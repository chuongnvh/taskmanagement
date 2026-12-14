<?php

// Hỏi & đáp (F-QA-01).
return [
    'title' => 'Hỏi & đáp dự án',
    'page_title' => 'Hỏi & đáp · :project',
    'subtitle' => 'Mọi câu hỏi gắn với một quá trình. Câu trả lời không sửa được; trả lời lại thì câu trả lời cũ được giữ làm lịch sử.',
    'breadcrumb' => 'Hỏi & đáp',
    'open_page' => 'Mở trang Hỏi & đáp',

    'status' => [
        'open' => 'Chờ trả lời',
        'answered' => 'Đã trả lời',
    ],
    'kind' => [
        'first' => 'Trả lời',
        'replace' => 'Thay thế',
        'supplement' => 'Bổ sung',
        'followup' => 'Hỏi tiếp',
    ],
    'urgent' => 'Gấp',

    // Lọc
    'filter_process' => 'Lọc theo quá trình',
    'filter_status' => 'Lọc theo trạng thái',
    'all' => 'Tất cả',
    'all_processes' => 'Mọi quá trình',
    'asked_to_me' => 'Hỏi tôi',
    'search' => 'Tìm câu hỏi',
    'search_placeholder' => 'Tiêu đề hoặc nội dung…',
    'list' => 'Danh sách câu hỏi',
    'empty' => 'Chưa có câu hỏi nào.',
    'no_match' => 'Không có câu hỏi nào khớp bộ lọc.',
    'select_aria' => 'Xem câu hỏi :title',
    'asker_to' => ':asker → :to · :date',
    'about_task' => 'Việc: :title',
    'answers_count' => ':count trả lời',

    // Đặt câu hỏi
    'ask' => 'Đặt câu hỏi mới',
    'ask_for' => 'Đặt câu hỏi cho :code',
    'ask_about_task' => 'Đặt câu hỏi về việc này',
    'f_title' => 'Câu hỏi',
    'f_title_placeholder' => 'Ví dụ: Có cần hỗ trợ đăng nhập bằng Google không?',
    'f_body' => 'Nội dung, bối cảnh',
    'f_body_placeholder' => 'Ghi thêm chi tiết để người được hỏi trả lời đúng ý.',
    'f_process' => 'Gắn vào quá trình',
    'f_task' => 'Gắn với công việc',
    'f_no_task' => '— Không gắn việc —',
    'f_to' => 'Gửi cho',
    'f_lead' => ':name (trưởng nhóm :code)',
    'f_urgent' => 'Cần gấp',
    'f_files' => 'Tài liệu đính kèm',
    'f_files_hint' => 'Không bắt buộc. Chỉ câu hỏi đính kèm được tệp; câu trả lời chỉ có chữ.',
    'cancel' => 'Hủy',
    'send_question' => 'Gửi câu hỏi',
    'asked' => 'Đã gửi câu hỏi ":title" cho :name.',
    'no_open_process' => 'Mọi quá trình của dự án đã đóng nên không đặt câu hỏi mới được.',

    // Chi tiết
    'pick' => 'Chọn một câu hỏi bên trái để xem và trả lời.',
    'process_chip' => 'Quá trình :code',
    'asked_line' => ':asker hỏi :to · :date',
    'attachments' => 'Tệp đính kèm',
    'thread' => 'Câu trả lời qua các quá trình',
    'no_answer' => 'Chưa có câu trả lời. :name đang được hỏi.',
    'answer_meta' => ':author · quá trình :code · :date',
    'superseded' => 'Đã được thay thế',
    'locked' => 'Quá trình :code đã đóng: vẫn trả lời được, nhưng không hỏi tiếp và không đặt câu hỏi mới.',

    // Trả lời
    'compose' => 'Viết câu trả lời',
    'compose_followup' => 'Hỏi tiếp',
    'reply_placeholder' => 'Nhập câu trả lời…',
    'followup_placeholder' => 'Nhập câu hỏi tiếp…',
    'mode' => 'Câu trả lời này là',
    'mode_answer' => 'Trả lời',
    'mode_answer_desc' => 'Trả lời câu hỏi, hoặc bổ sung nếu đã có câu trả lời.',
    'mode_replace' => 'Thay thế câu trả lời cũ',
    'mode_replace_desc' => 'Câu trả lời cũ vẫn giữ trong lịch sử, đánh dấu "Đã được thay thế".',
    'mode_followup' => 'Hỏi tiếp',
    'mode_followup_desc' => 'Viết thêm vào chính câu hỏi này; câu hỏi về "Chờ trả lời".',
    'send_reply' => 'Gửi',
    'replied' => 'Đã gửi câu trả lời.',
    'followed_up' => 'Đã gửi câu hỏi tiếp. Câu hỏi về "Chờ trả lời".',
    'no_permission_reply' => 'Bạn xem được câu hỏi này nhưng không có quyền trả lời.',

    // Ở chỗ khác
    'task_block' => 'Hỏi & đáp (:count)',
    'task_empty' => 'Chưa có câu hỏi về việc này.',
    'history_empty' => 'Quá trình này chưa có câu hỏi nào.',

    'errors' => [
        'title_required' => 'Hãy nhập câu hỏi.',
        'recipient' => 'Người được hỏi phải có tên trong dự án và không phải Khách.',
        'task' => 'Công việc không thuộc quá trình này.',
        'body_required' => 'Hãy nhập nội dung.',
        'nothing_to_replace' => 'Chưa có câu trả lời nào để thay thế.',
        'process' => 'Hãy chọn một quá trình chưa đóng.',
    ],
];

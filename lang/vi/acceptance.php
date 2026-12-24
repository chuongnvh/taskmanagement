<?php

// F-PRJ-04 Đóng quá trình và nghiệm thu; mở lại quá trình.
return [
    'title' => 'Đóng quá trình :code',
    'breadcrumb_current' => 'Đóng quá trình và nghiệm thu',
    'heading' => 'Đóng quá trình :code · :name',
    'subtitle' => 'Dự án :project · :from → :to · Trưởng nhóm: :lead',
    'close_page' => 'Đóng',

    'result' => [
        'pass' => 'Đạt',
        'conditional' => 'Đạt có điều kiện',
        'fail' => 'Không đạt',
    ],

    // 1. Kiểm tra
    'section_check' => 'Kiểm tra trước khi đóng',
    'tasks_done' => ':done/:total việc đã hoàn thành',
    'tasks_done_suffix' => 'trên bảng công việc của quá trình này.',
    'no_tasks' => 'Quá trình chưa có việc nào.',
    'open_tasks' => ':count việc chưa xong',
    'open_questions' => ':count câu hỏi chưa trả lời',
    'notes_only' => 'Chỉ để bạn biết, không chặn việc đóng: việc và câu hỏi giữ nguyên trạng thái trong quá trình đã đóng. Muốn làm tiếp thì Quản lý mở lại quá trình, hoặc chuyển việc sang quá trình mới.',
    'task_line' => ':title (:assignee, :pct%)',
    'unassigned' => 'chưa giao',
    'answer_now' => 'Trả lời ngay →',
    'pending_hours' => 'Còn :count dòng giờ làm chờ duyệt. Cần duyệt hoặc trả lại hết mới đóng được quá trình.',
    'review_hours' => 'Mở Duyệt giờ làm →',
    'hours_ok' => 'Không còn giờ làm chờ duyệt.',

    // 2. Nghiệm thu
    'section_acceptance' => 'Kết quả nghiệm thu',
    'optional' => 'Mọi ô đều không bắt buộc; bỏ trống hết vẫn đóng được.',
    'minutes' => 'Biên bản nghiệm thu',
    'minutes_hint' => 'Tải lên biên bản đã ký (PDF hoặc ảnh chụp).',
    'minutes_choose' => 'Chọn tệp biên bản',
    'minutes_remove' => 'Bỏ biên bản',
    'minutes_uploading' => 'Đang tải tệp…',
    'result_label' => 'Kết quả nghiệm thu',
    'result_none' => 'Chưa chọn',
    'approver' => 'Người ký duyệt',
    'approver_internal' => 'Người trong công ty',
    'approver_external' => 'Người bên ngoài',
    'approver_choose' => '— Chọn người —',
    'approver_label_placeholder' => 'Ví dụ: Khách hàng Sao Mai',
    'note' => 'Ghi chú nghiệm thu',
    'note_placeholder' => 'Ví dụ: Đạt, cần bổ sung ảnh sản phẩm độ phân giải cao trong quá trình sau.',

    // 3. Xác nhận
    'section_confirm' => 'Xác nhận và khóa',
    'lock_note' => 'Sau khi đóng, quá trình :code sẽ bị khóa: mọi người chỉ xem được, không thêm việc, tài liệu, câu hỏi được nữa (vẫn trả lời được câu hỏi đang có). Quản lý có thể mở lại khi cần.',
    'confirm' => 'Tôi đã kiểm tra và xác nhận đóng quá trình :code.',
    'later' => 'Để sau',
    'submit' => 'Đóng quá trình và khóa',
    'blocked' => 'Chưa đóng được: còn :count dòng giờ chờ duyệt.',

    // Sau khi đóng
    'closed_title' => 'Đã đóng và khóa quá trình :code',
    'closed_result' => 'Kết quả nghiệm thu: :result.',
    'closed_no_result' => 'Chưa ghi kết quả nghiệm thu.',
    'view_history' => 'Xem trong Lịch sử dự án',
    'open_next' => 'Mở quá trình tiếp theo',
    'already_closed' => 'Quá trình :code đã đóng ngày :date.',

    // Thông tin nghiệm thu ở Lịch sử dự án
    'info_title' => 'Nghiệm thu',
    'info_closed' => 'Đóng ngày :date bởi :name',
    'info_approver' => 'Người ký duyệt: :name',
    'info_minutes' => 'Biên bản:',
    'button' => 'Đóng quá trình',

    // Mở lại (chỉ Quản lý)
    'reopen' => 'Mở lại quá trình',
    'reopen_title' => 'Mở lại quá trình :code',
    'reopen_intro' => 'Quá trình về trạng thái Đang làm, hết khóa; trưởng nhóm :lead nhận thông báo. Thông tin nghiệm thu cũ vẫn giữ. Giờ đã duyệt vẫn không sửa được.',
    'reopen_reason' => 'Lý do mở lại',
    'reopen_placeholder' => 'Ví dụ: Khách hàng báo lỗi sau nghiệm thu, cần sửa trong quá trình này.',
    'reopen_submit' => 'Mở lại',
    'reopen_cancel' => 'Hủy',
    'reopened' => 'Đã mở lại quá trình :code.',

    'errors' => [
        'result' => 'Kết quả nghiệm thu không hợp lệ.',
        'approver' => 'Người ký duyệt không hợp lệ.',
        'approver_label' => 'Tên người ký duyệt tối đa 100 ký tự.',
        'note' => 'Ghi chú tối đa 5.000 ký tự.',
        'confirm' => 'Hãy tích ô xác nhận trước khi đóng quá trình.',
        'pending_hours' => 'Chưa đóng được: còn :count dòng giờ chờ duyệt. Hãy duyệt hoặc trả lại hết rồi đóng lại.',
        'already_closed' => 'Quá trình :code đã được đóng.',
        'reason_required' => 'Hãy ghi lý do mở lại.',
        'reason_long' => 'Lý do tối đa 1.000 ký tự.',
        'not_closed' => 'Quá trình :code đang mở, không cần mở lại.',
    ],
];

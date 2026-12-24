<?php

// F-NTF-01 Thông báo trong ứng dụng và email. Câu ghép lúc hiện theo ngôn ngữ người nhận (AppNotification::text).
return [
    'bell' => 'Thông báo',
    'bell_unread' => 'Thông báo, :count chưa đọc',
    'title' => 'Thông báo',
    'mark_all' => 'Đánh dấu đã đọc hết',
    'empty' => 'Chưa có thông báo nào.',
    'unread' => 'Chưa đọc',
    'more' => 'Chỉ hiện :count thông báo gần nhất.',
    'close' => 'Đóng',

    // Câu thông báo theo mã sự kiện (khóa có dấu chấm nằm ở cấp ngoài cùng để Laravel đọc đúng).
    'task.assigned' => ':actor giao cho bạn việc ":task" (:project · :process).',
    'task.due_soon' => 'Việc ":task" (:project · :process) đến hạn ngày mai, :due.',
    'task.needs_help' => ':actor báo vướng mắc ở việc ":task" (:process).',
    'task.reported_done' => ':actor báo hoàn thành việc ":task" (:process), chờ bạn kiểm tra.',
    'task.returned' => ':actor trả lại việc ":task" (Lỗi, sửa lại). Lý do: :reason',
    'task.cancelled' => ':actor hủy việc ":task". Lý do: :reason',
    'task.reopened' => ':actor mở lại việc ":task". Lý do: :reason',
    'process.reopened' => ':actor mở lại quá trình :process (:project) do bạn làm trưởng nhóm. Lý do: :reason',
    'question.asked' => ':actor hỏi bạn: ":question" (:project).',
    'question.followup' => ':actor hỏi tiếp: ":question" (:project).',
    'question.answered' => ':actor đã trả lời câu hỏi ":question" của bạn.',
    'time.rejected' => ':actor trả lại :hours giờ làm ngày :date (việc ":task"). Lý do: :reason',
    'project.invited' => ':actor thêm bạn vào dự án :project.',

    'mail' => [
        'greeting' => 'Chào :name,',
        'action' => 'Mở trong Gọn Việc',
        'footer' => 'Email này được gửi tự động từ :app.',
    ],
];

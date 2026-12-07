<?php

// Chữ liên quan tới dự án.
return [
    'role' => [
        'view' => 'Chỉ xem',
        'member' => 'Nhân viên',
    ],
    'status' => [
        'active' => 'Đang làm',
        'done' => 'Đã hoàn thành',
        'archived' => 'Lưu trữ',
    ],
    'mine' => [
        'title' => 'Dự án của tôi',
        'subtitle' => 'Chọn dự án để xem.',
        'empty' => 'Bạn chưa được mời vào dự án nào.',
        'empty_hint' => 'Khi được mời, dự án sẽ hiện ở đây. Cần hỗ trợ, hãy liên hệ quản lý của công ty.',
        'open' => 'Mở dự án',
    ],

    'colors' => [
        'blue' => 'Xanh dương',
        'orange' => 'Cam',
        'purple' => 'Tím',
        'green' => 'Xanh lá',
        'pink' => 'Hồng',
        'gray' => 'Xám',
    ],

    // Tạo dự án / Thiết lập dự án (F-PRJ-00).
    'form' => [
        'breadcrumb' => 'Đường dẫn',
        'create_title' => 'Tạo dự án mới',
        'edit_title' => 'Thiết lập dự án',
        'create_intro' => 'Khai báo thông tin, thời gian, ngân sách và thành viên. Trưởng nhóm được chọn riêng cho từng quá trình khi mở quá trình.',
        'edit_intro' => 'Sửa thông tin, thời gian, ngân sách và thành viên dự án. Đây là nơi duy nhất thêm, bỏ hoặc đổi quyền thành viên dự án.',
        'new_project' => 'Tạo dự án',
        'settings' => 'Thiết lập dự án',

        'section_info' => 'Thông tin dự án',
        'name' => 'Tên dự án',
        'name_placeholder' => 'Ví dụ: Ra mắt website',
        'code' => 'Mã dự án',
        'code_hint' => 'Từ 2 đến 10 chữ in hoa không dấu hoặc chữ số, không trùng dự án khác. Ví dụ: WEB, APP2.',
        'color' => 'Màu nhận diện',
        'description' => 'Mô tả ngắn',
        'description_placeholder' => 'Mục tiêu, phạm vi chính của dự án',
        'client' => 'Khách hàng / bộ phận yêu cầu',
        'client_placeholder' => 'Ví dụ: Phòng Kinh doanh',

        'section_time' => 'Thời gian và ngân sách',
        'start_date' => 'Ngày bắt đầu',
        'target_date' => 'Ngày kết thúc dự kiến',
        'budget' => 'Ngân sách nhân sự',
        'forecast_date' => 'Ngày dự kiến xong',
        'forecast_hint' => 'Dùng để tính số ngày trễ và đèn tình trạng ở Tổng quan.',
        'status' => 'Trạng thái dự án',
        'status_note' => 'Ghi chú tình trạng',
        'status_note_placeholder' => 'Một dòng nhận xét hiện ở Tổng quan',

        'section_members' => 'Thành viên dự án',
        'members_intro' => 'Chỉ người có trong danh sách này mới thấy dự án (Quản lý luôn thấy mọi dự án). "Nhân viên" được giao việc, "Chỉ xem" chỉ xem và hỏi đáp.',
        'role_of' => 'Quyền trong dự án của :name',
        'guests' => 'Mời khách / đối tác xem dự án',
        'guest_email' => 'Email khách / đối tác',
        'guest_name' => 'Tên khách / đối tác',
        'add_guest' => 'Thêm khách',
        'guest_hint' => 'chỉ xem, đặt câu hỏi',
        'guest_new_hint' => 'sẽ gửi lời mời khi lưu',
        'remove_guest' => 'Bỏ :email',

        'summary' => 'Tóm tắt',
        'no_name' => 'Chưa đặt tên',
        'summary_time' => 'Thời gian',
        'summary_budget' => 'Ngân sách',
        'summary_members' => 'Nhân viên',
        'summary_guests' => 'Khách',
        'member_count' => ':count người',
        'create' => 'Tạo dự án',
        'save' => 'Lưu thay đổi',
        'cancel' => 'Hủy',
        'admin_only' => 'Chỉ Quản lý tạo và sửa được dự án.',
        'open_first' => 'Mở luôn quá trình đầu tiên (v1.0) sau khi tạo',
        'saved' => 'Đã lưu thiết lập dự án.',

        'done_title' => 'Đã tạo dự án',
        'done_text' => 'Dự án ":name" (:code) đã được tạo. Bước tiếp theo: mở quá trình đầu tiên và chọn trưởng nhóm.',
        'view_history' => 'Xem lịch sử dự án',
        'create_another' => 'Tạo dự án khác',

        'errors' => [
            'code_format' => 'Mã dự án gồm 2 đến 10 chữ in hoa không dấu hoặc chữ số.',
            'cannot_remove' => 'Không bỏ được :name khỏi dự án: :reason.',
            'is_lead' => 'đang là trưởng nhóm :codes',
            'has_tasks' => 'còn :count việc chưa xong',
            'guest_locked' => 'Tài khoản :email đang bị khóa, hãy mở khóa ở trang Nhân viên trước.',
        ],
    ],
];

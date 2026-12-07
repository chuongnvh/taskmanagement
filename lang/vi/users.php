<?php

// Trang Nhân viên và phân quyền (F-USR-01).
return [
    'title' => 'Nhân viên và phân quyền',
    'crumb' => 'Quản trị',
    'tabs' => [
        'label' => 'Chọn nội dung',
        'users' => 'Nhân viên',
        'roles' => 'Bảng quyền theo vai trò',
    ],

    // Tóm tắt và danh sách
    'summary' => 'Tóm tắt nhân viên',
    'count' => ':count người',
    'filter_role' => 'Lọc theo vai trò',
    'all_roles' => 'Tất cả',
    'unsaved_count' => ':count người có thay đổi chưa lưu',
    'list' => 'Danh sách nhân viên',
    'search' => 'Tìm nhân viên',
    'search_placeholder' => 'Tìm theo tên hoặc email…',
    'col_user' => 'Người dùng',
    'col_role' => 'Vai trò',
    'col_projects' => 'Dự án',
    'col_status' => 'Trạng thái',
    'unsaved' => 'Chưa lưu',
    'empty' => 'Không tìm thấy nhân viên nào.',
    'no_projects' => '—',

    // Chi tiết
    'detail' => 'Chi tiết nhân viên',
    'select_hint' => 'Chọn một người trong danh sách để xem và sửa.',
    'last_login' => 'Đăng nhập gần nhất: :when',
    'never_logged_in' => 'Chưa đăng nhập lần nào',
    'role' => 'Vai trò trong hệ thống',
    'self_role' => 'Bạn không thể tự đổi vai trò hoặc tự khóa chính mình.',
    'pending_hint' => 'Người này chưa kích hoạt: vai trò và dự án sẽ có hiệu lực khi họ kích hoạt tài khoản.',
    'project_roles' => 'Dự án tham gia',
    'project_roles_hint' => 'Chỉ để xem. Thêm, bỏ hoặc đổi quyền ở Thiết lập dự án. Trưởng nhóm được chọn riêng cho từng quá trình.',
    'projects_admin_title' => 'Dự án trực tiếp làm việc',
    'projects_admin_hint' => 'Quản lý xem và quản trị được mọi dự án. Dưới đây là các dự án người này trực tiếp làm việc (được giao việc, nhập giờ).',
    'projects_pending' => 'Sẽ tham gia khi kích hoạt tài khoản.',
    'no_memberships' => 'Chưa tham gia dự án nào.',
    'project_done' => 'Đã xong',
    'no_projects_yet' => 'Chưa có dự án nào.',
    'lock' => 'Khóa tài khoản',
    'unlock' => 'Mở khóa tài khoản',
    'will_lock' => 'Sẽ khóa khi lưu',
    'will_unlock' => 'Sẽ mở khóa khi lưu',
    'locked_reason' => 'Lý do khóa (không bắt buộc)',
    'locked_reason_placeholder' => 'Ví dụ: Đã nghỉ việc',
    'save' => 'Lưu thay đổi',
    'discard' => 'Hủy thay đổi',
    'unsaved_changes' => 'Có thay đổi chưa lưu',
    'no_changes' => 'Không có thay đổi',
    'can_do' => 'Người này có thể',
    'see_matrix' => 'Xem đầy đủ bảng quyền của vai trò →',
    'activity' => 'Hoạt động gần đây',
    'no_activity' => 'Chưa có hoạt động.',
    'resend_invite' => 'Gửi lại lời mời',
    'send_reset' => 'Gửi thư đặt lại mật khẩu',

    // Mời
    'invite' => 'Mời nhân viên',
    'invite_title' => 'Mời nhân viên mới',
    'invite_intro' => 'Người được mời nhận email kích hoạt (hiệu lực :days ngày). Quyền có hiệu lực khi họ kích hoạt tài khoản.',
    'email' => 'Email',
    'full_name' => 'Họ tên',
    'full_name_placeholder' => 'Ví dụ: Bùi Thanh Tùng',
    'invite_projects' => 'Tham gia dự án',
    'invite_guest_hint' => 'Khách chỉ được xem dự án được mời và đặt câu hỏi.',
    'cancel' => 'Hủy',
    'send_invite' => 'Gửi lời mời',

    // Bảng quyền
    'matrix_title' => 'Bảng quyền theo vai trò',
    'matrix_intro' => 'Quyền của Trưởng nhóm, Nhân viên và Khách chỉ áp dụng trong những dự án người đó tham gia. Quản lý luôn có toàn quyền. Bản đầu, bảng quyền cố định theo đặc tả, chưa chỉnh được.',
    'matrix_permission' => 'Quyền',
    'allowed' => 'Được phép',
    'not_allowed' => 'Không được phép',
    'only' => 'chỉ :scope',

    // Thông báo
    'flash' => [
        'saved' => 'Đã lưu thay đổi của :name.',
        'invited' => 'Đã gửi lời mời tới :email.',
        'resent' => 'Đã gửi lại lời mời tới :email. Link cũ không còn dùng được.',
        'reset_sent' => 'Đã gửi thư đặt lại mật khẩu tới :email.',
    ],

    // Lỗi (kiểm tra ở máy chủ)
    'errors' => [
        'self' => 'Bạn không thể tự đổi vai trò hoặc tự khóa chính mình.',
        'last_admin' => 'Công ty phải còn ít nhất một Quản lý đang hoạt động.',
        'guest_view_only' => 'Khách chỉ được "Chỉ xem" ở dự án được mời.',
        'not_pending' => 'Người này đã kích hoạt tài khoản.',
        'not_active' => 'Chỉ gửi được thư đặt lại mật khẩu cho tài khoản đang hoạt động.',
    ],
];

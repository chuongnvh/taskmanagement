<?php

// Câu hiển thị cho từng loại dòng nhật ký (activity_logs.action). Dòng chưa có câu thì hiện mã gốc.
return [
    'system.install' => 'Cài đặt hệ thống',
    'user.invite' => 'Được mời vào hệ thống',
    'user.invite_resend' => 'Được gửi lại lời mời',
    'user.activate' => 'Kích hoạt tài khoản',
    'user.password_reset' => 'Đặt lại mật khẩu',
    'user.password_reset_link' => 'Được gửi thư đặt lại mật khẩu',
    'user.2fa_enable' => 'Bật xác minh 2 bước',
    'user.2fa_disable' => 'Tắt xác minh 2 bước',
    'user.2fa_recovery_regenerate' => 'Tạo mã dự phòng mới',
    'user.2fa_reset' => 'Xác minh 2 bước bị tắt bằng lệnh quản trị',
    'user.role_change' => 'Đổi vai trò: :before → :after',
    'user.projects_change' => 'Đổi dự án tham gia',
    'user.lock' => 'Bị khóa tài khoản',
    'user.unlock' => 'Được mở khóa tài khoản',
    'process.open' => 'Mở quá trình :code',
    'task.delete' => 'Xóa công việc ":title"',
    'process.lead_change' => 'Đổi trưởng nhóm :code: :before → :after',
    'time.approve' => 'Duyệt :hours giờ làm ngày :work_date',
    'time.self_approve' => 'Tự duyệt :hours giờ làm của mình ngày :work_date',
    'time.reject' => 'Trả lại :hours giờ làm ngày :work_date',
    'rate.create' => 'Thêm đơn giá theo giờ',
    'rate.update' => 'Sửa đơn giá theo giờ',
    'rate.delete' => 'Xóa đơn giá theo giờ',
    'by' => 'bởi :name',
];

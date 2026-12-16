<?php

// Giờ làm việc (F-TSK-03, F-COST-01).
return [
    'day_type' => [
        'weekday' => 'Ngày thường',
        'weekend' => 'Cuối tuần / nghỉ bù',
        'holiday' => 'Ngày lễ',
    ],
    'status' => [
        'submitted' => 'Chờ duyệt',
        'approved' => 'Đã duyệt',
        'rejected' => 'Đã trả lại',
    ],
    'no_rate' => 'Chưa có đơn giá',

    // Ô nhập giờ ở Việc của tôi (F-TSK-03)
    'work_date' => 'Ngày làm',
    'hours' => 'Số giờ đã làm',
    'hours_optional' => '(không bắt buộc)',
    'hours_placeholder' => 'Ví dụ 3,5',
    'hours_note' => 'Ghi chú giờ làm',
    'hours_note_placeholder' => 'Ví dụ: Sửa lỗi hiển thị trên điện thoại.',
    'hours_only_title' => 'Nhập giờ làm',
    'hours_only_hint' => 'Việc đã báo hoàn thành nên không sửa % được, nhưng bạn vẫn nhập thêm giờ đã làm được.',
    'save_hours' => 'Lưu giờ làm',
    'preview_empty' => 'Nhập số giờ để xem cách tính.',
    'preview_day' => ':weekday :date · :type',
    'preview_before' => 'ngày này bạn đã nhập :hours giờ',
    'part_regular' => ':hours giờ thường',
    'part_overtime' => ':hours giờ làm thêm × :m',
    'part_all' => ':hours giờ × :m',
    'logged' => 'Đã lưu :hours giờ ngày :date, chờ duyệt.',
    'saved_with_hours' => ':progress Đã lưu :hours giờ ngày :date, chờ duyệt.',

    // Danh sách "Giờ đã nhập"
    'entries' => 'Giờ đã nhập',
    'entries_total' => 'Tổng :hours giờ',
    'entries_empty' => 'Chưa nhập giờ nào cho việc này.',
    'col_date' => 'Ngày',
    'col_hours' => 'Số giờ',
    'col_calc' => 'Cách tính',
    'col_status' => 'Trạng thái',
    'reject_reason' => 'Lý do trả lại',
    'edit' => 'Sửa',
    'delete' => 'Xóa',
    'confirm_delete' => 'Bấm lần nữa để xóa',
    'cancel' => 'Hủy',
    'save' => 'Lưu',
    'edit_label' => 'Sửa dòng giờ ngày :date',
    'updated' => 'Đã sửa dòng giờ, chờ duyệt lại.',
    'deleted' => 'Đã xóa dòng giờ.',

    'errors' => [
        'task_cancelled' => 'Việc đã hủy nên không nhập giờ được.',
        'date' => 'Chọn ngày làm hợp lệ.',
        'future' => 'Ngày làm không được là ngày tương lai.',
        'hours' => 'Số giờ phải từ 0,25 đến 24, bước 0,25.',
        'approved' => 'Dòng giờ đã duyệt không sửa, không xóa được.',
    ],
];

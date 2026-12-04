<?php

// Quên mật khẩu, đặt mật khẩu mới, kích hoạt tài khoản qua thư mời (F-AUTH-02).
return [
    'forgot' => [
        'title' => 'Quên mật khẩu',
        'intro' => 'Nhập email công ty. Nếu email có trong hệ thống, bạn sẽ nhận được liên kết đặt lại mật khẩu, có hiệu lực trong :minutes phút.',
        'submit' => 'Gửi liên kết đặt lại',
        'sent_hint' => 'Hãy kiểm tra hộp thư, kể cả mục thư rác.',
        'back' => '← Quay lại đăng nhập',
    ],

    'reset' => [
        'title' => 'Đặt mật khẩu mới',
        'intro' => 'Đặt mật khẩu mới cho tài khoản :email.',
        'submit' => 'Đặt mật khẩu mới',
    ],

    // Ô mật khẩu mới dùng chung (đặt lại mật khẩu, kích hoạt): điều kiện hiện ngay khi gõ.
    'password' => [
        'new' => 'Mật khẩu mới',
        'confirm' => 'Nhập lại mật khẩu',
        'rules' => 'Mật khẩu cần có',
        'rule_length' => 'Ít nhất 8 ký tự',
        'rule_number' => 'Có chữ số',
        'rule_upper' => 'Có chữ in hoa',
        'rule_match' => 'Nhập lại khớp',
        'mismatch' => 'Hai mật khẩu chưa khớp nhau.',
    ],

    'invite' => [
        'title' => 'Kích hoạt tài khoản',
        'intro' => 'Bạn được mời tham gia :app với email',
        'intro_end' => '. Đặt mật khẩu để bắt đầu.',
        'submit' => 'Kích hoạt và đăng nhập',
        'other_account' => 'Đăng nhập bằng tài khoản khác',
        'already_exists' => 'Email này đã có tài khoản. Nếu tài khoản đang bị khóa, hãy mở khóa thay vì mời lại.',

        // Trang hướng dẫn khi bấm "Kích hoạt tài khoản" ở trang Đăng nhập.
        'help_intro' => 'Để kích hoạt tài khoản, hãy mở đường dẫn trong thư mời mà công ty đã gửi tới email của bạn.',
        'help_valid' => 'Thư mời có hiệu lực :days ngày. Không thấy thư? Hãy xem cả mục thư rác.',
        'help_expired' => 'Thư mời đã hết hạn hoặc bị mất: liên hệ quản lý của công ty để được mời lại.',

        // Link không dùng được.
        'invalid_title' => 'Không dùng được đường dẫn này',
        'invalid' => 'Đường dẫn kích hoạt không hợp lệ. Hãy mở đúng đường dẫn trong thư mời mới nhất.',
        'used' => 'Tài khoản đã được kích hoạt. Hãy đăng nhập bằng email và mật khẩu của bạn.',
        'expired' => 'Thư mời đã hết hạn. Hãy liên hệ quản lý của công ty để được mời lại.',
    ],

    'mail' => [
        'greeting' => 'Xin chào :name,',
        'reset' => [
            'subject' => 'Đặt lại mật khẩu :app',
            'line1' => 'Có yêu cầu đặt lại mật khẩu cho tài khoản của bạn tại :company.',
            'action' => 'Đặt lại mật khẩu',
            'line2' => 'Liên kết có hiệu lực trong :minutes phút và chỉ dùng được một lần.',
            'line3' => 'Nếu bạn không yêu cầu, hãy bỏ qua thư này; mật khẩu hiện tại vẫn giữ nguyên.',
        ],
        'invite' => [
            'subject' => 'Lời mời tham gia :app – :company',
            'line1' => ':inviter mời bạn tham gia :app của :company để cùng theo dõi dự án và công việc.',
            'line2' => 'Email đăng nhập của bạn: :email',
            'action' => 'Kích hoạt tài khoản',
            'line3' => 'Liên kết có hiệu lực trong :days ngày. Bấm vào để đặt mật khẩu và bắt đầu dùng.',
        ],
    ],
];

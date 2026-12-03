<?php

use Illuminate\Support\Facades\DB;

/*
| Giai đoạn 0: kiểm thử chạy trên cơ sở dữ liệu riêng gonviec_test (MariaDB),
| không đụng dữ liệu đang thử trên trình duyệt (gonviec).
*/

it('kết nối tới cơ sở dữ liệu kiểm thử riêng', function () {
    expect(DB::connection()->getDriverName())->toBe('mariadb');
    expect(DB::connection()->getDatabaseName())->toBe('gonviec_test');
});

it('dùng bảng mã utf8mb4_unicode_ci', function () {
    $collation = DB::selectOne('SELECT @@collation_database AS c')->c;

    expect($collation)->toBe('utf8mb4_unicode_ci');
});

it('lưu và đọc lại đúng tiếng Việt có dấu và tiếng Nhật', function () {
    $text = 'Gọn Việc – Thiết lập ngày lễ · 日本語';

    DB::table('cache')->insert(['key' => 'kiem-tra', 'value' => $text, 'expiration' => 0]);

    expect(DB::table('cache')->where('key', 'kiem-tra')->value('value'))->toBe($text);
});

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

it('phiên kết nối dùng UTC để cột TIMESTAMP lưu đúng giờ (CLAUDE.md quy tắc 7)', function () {
    expect(DB::selectOne('SELECT @@session.time_zone AS tz')->tz)->toBe('+00:00');

    // Giờ cơ sở dữ liệu tự sinh (CURRENT_TIMESTAMP) khớp giờ UTC của Laravel, lệch tối đa vài giây.
    $dbNow = DB::selectOne('SELECT NOW() AS t')->t;
    expect(abs(strtotime($dbNow.' UTC') - now('UTC')->getTimestamp()))->toBeLessThan(5);
});

it('lưu và đọc lại đúng tiếng Việt có dấu và tiếng Nhật', function () {
    $text = 'Gọn Việc – Thiết lập ngày lễ · 日本語';

    DB::table('cache')->insert(['key' => 'kiem-tra', 'value' => $text, 'expiration' => 0]);

    expect(DB::table('cache')->where('key', 'kiem-tra')->value('value'))->toBe($text);
});

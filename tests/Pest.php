<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Kiểm thử trong thư mục Feature chạy với ứng dụng Laravel đầy đủ và
| cơ sở dữ liệu gonviec_test (khai báo trong phpunit.xml).
| RefreshDatabase: mỗi kiểm thử chạy trong một giao dịch rồi hoàn tác,
| nên dữ liệu giữa các kiểm thử không ảnh hưởng nhau.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Kiểm thử không cần biên dịch CSS/JS (npm run build) trước khi chạy.
        $this->withoutVite();
    })
    ->in('Feature');

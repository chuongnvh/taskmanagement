<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Kiểm thử không bao giờ ghi hoặc xóa tệp tài liệu thật trên máy (kể cả khi chạy DatabaseSeeder).
        Storage::fake('documents');
    }
}

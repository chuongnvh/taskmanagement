<?php

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Schedule;

/*
| Lịch chạy hằng ngày (KT-08). Trên máy chủ: cron gọi `php artisan schedule:run` mỗi phút (giai đoạn 6).
| Trên máy phát triển: chạy tay `php artisan gonviec:remind-due` hoặc `php artisan gonviec:purge-trashed`.
*/
$timezone = rescue(fn () => CompanySetting::timezone(), 'Asia/Ho_Chi_Minh', report: false);

// Nhắc việc đến hạn ngày mai (F-NTF-01).
Schedule::command('gonviec:remind-due')->dailyAt('07:00')->timezone($timezone)->withoutOverlapping();

// Xóa hẳn dữ liệu đã xóa mềm quá 90 ngày (KT-12).
Schedule::command('gonviec:purge-trashed')->dailyAt('02:00')->timezone($timezone)->withoutOverlapping();

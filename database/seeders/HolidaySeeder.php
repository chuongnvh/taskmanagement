<?php

namespace Database\Seeders;

use App\Enums\HolidayKind;
use App\Models\Holiday;
use Illuminate\Database\Seeder;

/**
 * Ngày lễ MẪU năm 2026–2027 để thử tính số ngày làm việc. Chỉ dùng cho dữ liệu mẫu:
 * khi chạy thật, Quản lý nhập ngày lễ ở trang Thiết lập ngày lễ (giai đoạn 4) theo thông báo chính thức.
 */
class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $add = fn (string $date, string $name, bool $repeats = false) => Holiday::create([
            'holiday_date' => $date,
            'name' => $name,
            'repeats_yearly' => $repeats,
            'kind' => HolidayKind::Holiday,
        ]);

        // 2026
        $add('2026-01-01', 'Tết Dương lịch', true);
        foreach (['2026-02-16', '2026-02-17', '2026-02-18', '2026-02-19', '2026-02-20'] as $day) {
            $add($day, 'Tết Nguyên đán');
        }
        $gioTo = $add('2026-04-26', 'Giỗ Tổ Hùng Vương'); // Chủ nhật → có ngày nghỉ bù
        Holiday::create([
            'holiday_date' => '2026-04-27',
            'name' => 'Nghỉ bù Giỗ Tổ Hùng Vương',
            'kind' => HolidayKind::Compensatory,
            'compensates_holiday_id' => $gioTo->id,
        ]);
        $add('2026-04-30', 'Ngày Giải phóng miền Nam', true);
        $add('2026-05-01', 'Ngày Quốc tế Lao động', true);
        $add('2026-09-01', 'Quốc khánh (ngày nghỉ thêm)');
        $add('2026-09-02', 'Quốc khánh', true);

        // 2027: chỉ các ngày lễ lặp lại hằng năm (Tết, Giỗ Tổ nhập riêng khi có lịch chính thức)
        $add('2027-01-01', 'Tết Dương lịch', true);
        $add('2027-04-30', 'Ngày Giải phóng miền Nam', true);
        $add('2027-05-01', 'Ngày Quốc tế Lao động', true);
        $add('2027-09-02', 'Quốc khánh', true);
    }
}

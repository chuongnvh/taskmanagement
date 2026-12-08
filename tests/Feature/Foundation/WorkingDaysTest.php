<?php

use App\Enums\HolidayKind;
use App\Models\Holiday;
use App\Support\WorkingDays;

/*
| Số ngày làm việc (trọng số công việc, F-TSK-01): bỏ Thứ Bảy, Chủ nhật, ngày lễ, ngày nghỉ bù; tối thiểu 1.
| Tiêu chí "Xong khi" giai đoạn 2: trọng số tính đúng khi khoảng ngày có cuối tuần và ngày lễ.
*/

function ngayLe(string $date, string $name = 'Ngày lễ', ?Holiday $compensates = null): Holiday
{
    return Holiday::create([
        'holiday_date' => $date,
        'name' => $name,
        'kind' => $compensates ? HolidayKind::Compensatory : HolidayKind::Holiday,
        'compensates_holiday_id' => $compensates?->id,
    ]);
}

it('đếm ngày trong tuần, tính cả ngày đầu và ngày cuối', function () {
    // Thứ Hai 07/12/2026 → Thứ Sáu 11/12/2026
    expect(WorkingDays::count('2026-12-07', '2026-12-11'))->toBe(5);
});

it('bỏ Thứ Bảy và Chủ nhật', function () {
    // Thứ Năm 10/12 → Thứ Ba 15/12: Năm, Sáu, Hai, Ba
    expect(WorkingDays::count('2026-12-10', '2026-12-15'))->toBe(4);
    // Hai tuần trọn
    expect(WorkingDays::count('2026-12-07', '2026-12-20'))->toBe(10);
});

it('bỏ ngày lễ rơi vào ngày thường', function () {
    ngayLe('2026-09-02', 'Quốc khánh'); // Thứ Tư

    // Thứ Hai 31/08 → Thứ Sáu 04/09
    expect(WorkingDays::count('2026-08-31', '2026-09-04'))->toBe(4);
});

it('bỏ cả kỳ nghỉ Tết nhiều ngày', function () {
    foreach (['2026-02-16', '2026-02-17', '2026-02-18', '2026-02-19', '2026-02-20'] as $day) {
        ngayLe($day, 'Tết');
    }

    // Thứ Hai 09/02 → Thứ Sáu 27/02: 15 ngày thường, trừ 5 ngày Tết
    expect(WorkingDays::count('2026-02-09', '2026-02-27'))->toBe(10);
});

it('bỏ ngày nghỉ bù; ngày lễ rơi vào Chủ nhật không trừ thêm', function () {
    $gioTo = ngayLe('2026-04-26', 'Giỗ Tổ'); // Chủ nhật
    ngayLe('2026-04-27', 'Nghỉ bù Giỗ Tổ', compensates: $gioTo); // Thứ Hai

    // Thứ Sáu 24/04 → Thứ Ba 28/04: Sáu, (Bảy, CN Giỗ Tổ), (Hai nghỉ bù), Ba
    expect(WorkingDays::count('2026-04-24', '2026-04-28'))->toBe(2);
});

it('bắt đầu và kết thúc cùng một ngày làm việc là 1', function () {
    expect(WorkingDays::count('2026-12-08', '2026-12-08'))->toBe(1);
});

it('khoảng ngày chỉ toàn ngày nghỉ vẫn tối thiểu 1', function () {
    ngayLe('2026-12-25', 'Ngày nghỉ của công ty');

    expect(WorkingDays::count('2026-12-12', '2026-12-13'))->toBe(1) // Thứ Bảy, Chủ nhật
        ->and(WorkingDays::count('2026-12-25', '2026-12-25'))->toBe(1);
});

it('chỉ tính ngày lễ của đúng năm đó (mỗi năm một dòng riêng)', function () {
    ngayLe('2026-01-01', 'Tết Dương lịch'); // có cờ lặp lại thì vẫn chỉ là dòng của 2026

    // 01/01/2027 là Thứ Sáu, chưa nhập lễ năm 2027 → vẫn là ngày làm việc
    expect(WorkingDays::count('2026-12-28', '2027-01-01'))->toBe(5)
        ->and(WorkingDays::count('2025-12-29', '2026-01-02'))->toBe(4);
});

it('ngày kết thúc trước ngày bắt đầu thì trả 1 (dữ liệu sai được chặn ở biểu mẫu)', function () {
    expect(WorkingDays::count('2026-12-10', '2026-12-01'))->toBe(1);
});

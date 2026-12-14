<?php

use App\Enums\DayType;
use App\Enums\HolidayKind;
use App\Enums\TimeEntryStatus;
use App\Models\CompanySetting;
use App\Models\EmployeeRate;
use App\Models\Holiday;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\TimeCostCalculator;
use Carbon\CarbonImmutable;

/*
| KT-09 / CLAUDE.md quy tắc 4: toàn bộ quy tắc tính giờ thường, làm thêm, hệ số nằm trong TimeCostCalculator.
| Lịch tháng 12/2026: 07 Thứ Hai · 10 Thứ Năm · 12 Thứ Bảy · 13 Chủ nhật.
| Hệ số mặc định: 8 giờ chuẩn · vượt ngày thường × 1,5 · cuối tuần, nghỉ bù × 2 · ngày lễ × 3.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->calc = app(TimeCostCalculator::class);
    $this->an = User::factory()->create(['full_name' => 'Nguyễn An']);
    EmployeeRate::factory()->create(['user_id' => $this->an->id, 'hourly_rate' => 250000, 'effective_from' => '2026-01-01']);

    $this->webTask = Task::factory()->create(['assignee_id' => $this->an->id]);
    $this->appTask = Task::factory()->create([
        'assignee_id' => $this->an->id,
        'process_id' => Process::factory()->create(['project_id' => Project::factory()->create(['code' => 'APP'])->id])->id,
    ]);
});

/** Nhập một dòng giờ như người dùng bấm Lưu: tạo dòng rồi tính lại cả ngày. */
function logHours(Task $task, string $date, float $hours, int $minutesLater = 0): TimeEntry
{
    test()->travel($minutesLater)->minutes();
    $entry = TimeEntry::factory()->create(['task_id' => $task->id, 'work_date' => $date, 'hours' => $hours]);
    app(TimeCostCalculator::class)->recalculateDay($entry->user_id, $date);

    return $entry->fresh();
}

function approve(TimeEntry $entry): TimeEntry
{
    $entry->update(['status' => TimeEntryStatus::Approved, 'reviewed_at' => now()]);

    return $entry->fresh();
}

function holiday(string $date, string $name, HolidayKind $kind = HolidayKind::Holiday, ?Holiday $for = null): Holiday
{
    return Holiday::create(['holiday_date' => $date, 'name' => $name, 'kind' => $kind, 'compensates_holiday_id' => $for?->id]);
}

it('ví dụ trong tiêu chí F-COST-01: đã nhập 6 giờ Thứ Năm, nhập thêm 3,5 giờ → dòng mới 1.062.500', function () {
    $first = logHours($this->webTask, '2026-12-10', 6);
    $second = logHours($this->webTask, '2026-12-10', 3.5, 5);

    expect($first->cost_amount)->toBe(1500000)
        ->and((float) $first->regular_hours)->toBe(6.0)
        ->and((float) $first->overtime_hours)->toBe(0.0);

    expect($second->day_type)->toBe(DayType::Weekday)
        ->and((float) $second->regular_hours)->toBe(2.0)
        ->and((float) $second->overtime_hours)->toBe(1.5)
        ->and((float) $second->multiplier)->toBe(1.5)
        ->and($second->hourly_rate)->toBe(250000)
        ->and($second->cost_amount)->toBe(1062500);
});

it('8 giờ tính trên tổng giờ trong ngày, cộng mọi dự án', function () {
    logHours($this->webTask, '2026-12-10', 5);
    $other = logHours($this->appTask, '2026-12-10', 5, 5);

    expect((float) $other->regular_hours)->toBe(3.0)
        ->and((float) $other->overtime_hours)->toBe(2.0)
        ->and($other->cost_amount)->toBe(3 * 250000 + (int) (2 * 250000 * 1.5));
});

it('các dòng xếp theo thời điểm nhập; xóa dòng trước thì dòng sau chưa duyệt được tính lại', function () {
    $first = logHours($this->webTask, '2026-12-10', 6);
    $second = logHours($this->appTask, '2026-12-10', 4, 5);
    expect((float) $second->regular_hours)->toBe(2.0);

    $first->delete();
    $this->calc->recalculateDay($this->an->id, '2026-12-10');

    $second->refresh();
    expect((float) $second->regular_hours)->toBe(4.0)
        ->and((float) $second->overtime_hours)->toBe(0.0)
        ->and($second->cost_amount)->toBe(1000000);
});

it('dòng bị trả lại không tính vào 8 giờ của ngày', function () {
    $first = logHours($this->webTask, '2026-12-10', 6);
    $first->update(['status' => TimeEntryStatus::Rejected, 'reject_reason' => 'Nhập nhầm ngày']);
    $second = logHours($this->webTask, '2026-12-10', 4, 5);

    expect((float) $second->regular_hours)->toBe(4.0)->and((float) $second->overtime_hours)->toBe(0.0);
});

it('Thứ Bảy, Chủ nhật: mọi giờ × 2', function () {
    $sat = logHours($this->webTask, '2026-12-12', 3);
    $sun = logHours($this->webTask, '2026-12-13', 10);

    expect($sat->day_type)->toBe(DayType::Weekend)
        ->and((float) $sat->regular_hours)->toBe(0.0)
        ->and((float) $sat->overtime_hours)->toBe(3.0)
        ->and((float) $sat->multiplier)->toBe(2.0)
        ->and($sat->cost_amount)->toBe(1500000)
        ->and($sun->cost_amount)->toBe(5000000);
});

it('ngày lễ: mọi giờ × 3; ngày nghỉ bù: × 2 như cuối tuần', function () {
    holiday('2026-12-07', 'Ngày lễ thử');
    $sundayHoliday = holiday('2026-12-13', 'Lễ rơi vào Chủ nhật');
    holiday('2026-12-14', 'Nghỉ bù', HolidayKind::Compensatory, $sundayHoliday);

    $holiday = logHours($this->webTask, '2026-12-07', 2);
    $onSunday = logHours($this->webTask, '2026-12-13', 2);
    $compensatory = logHours($this->webTask, '2026-12-14', 2);

    expect($holiday->day_type)->toBe(DayType::Holiday)
        ->and((float) $holiday->multiplier)->toBe(3.0)
        ->and($holiday->cost_amount)->toBe(1500000)
        // Lễ rơi vào cuối tuần: đi làm đúng ngày lễ vẫn × 3.
        ->and($onSunday->day_type)->toBe(DayType::Holiday)
        ->and($onSunday->cost_amount)->toBe(1500000)
        ->and($compensatory->day_type)->toBe(DayType::Weekend)
        ->and((float) $compensatory->multiplier)->toBe(2.0)
        ->and($compensatory->cost_amount)->toBe(1000000);
});

it('đổi đơn giá giữa kỳ: mỗi dòng dùng đơn giá áp dụng vào ngày làm', function () {
    EmployeeRate::query()->update(['effective_to' => '2026-12-09']);
    $newRate = EmployeeRate::factory()->create(['user_id' => $this->an->id, 'hourly_rate' => 300000, 'effective_from' => '2026-12-10']);

    $before = logHours($this->webTask, '2026-12-09', 2);
    $after = logHours($this->webTask, '2026-12-10', 2);

    expect($before->hourly_rate)->toBe(250000)->and($before->cost_amount)->toBe(500000)
        ->and($after->rate_id)->toBe($newRate->id)
        ->and($after->hourly_rate)->toBe(300000)->and($after->cost_amount)->toBe(600000);
});

it('chưa có đơn giá vào ngày làm: vẫn nhận, thành tiền tạm 0; thêm đơn giá rồi tính lại thì có tiền', function () {
    $binh = User::factory()->create();
    $task = Task::factory()->create(['assignee_id' => $binh->id]);

    $entry = logHours($task, '2026-12-10', 4);
    expect($entry->rate_id)->toBeNull()
        ->and($entry->hasNoRate())->toBeTrue()
        ->and($entry->hourly_rate)->toBe(0)
        ->and($entry->cost_amount)->toBe(0)
        ->and((float) $entry->regular_hours)->toBe(4.0);

    EmployeeRate::factory()->create(['user_id' => $binh->id, 'hourly_rate' => 100000, 'effective_from' => '2026-12-01']);
    $this->calc->recalculateUnapproved(userId: $binh->id);

    expect($entry->fresh()->cost_amount)->toBe(400000);
});

it('dòng đã duyệt giữ nguyên tiền khi đổi đơn giá, ngày lễ, hệ số; vẫn tính vào 8 giờ của ngày', function () {
    $approved = approve(logHours($this->webTask, '2026-12-10', 6));
    $pending = logHours($this->webTask, '2026-12-10', 4, 5);

    EmployeeRate::query()->update(['hourly_rate' => 400000]);
    holiday('2026-12-10', 'Lễ thêm sau');
    CompanySetting::query()->update(['ot_holiday_multiplier' => 4]);
    $this->calc->recalculateUnapproved();

    $approved->refresh();
    $pending->refresh();
    expect($approved->day_type)->toBe(DayType::Weekday)
        ->and($approved->hourly_rate)->toBe(250000)
        ->and($approved->cost_amount)->toBe(1500000)
        ->and($pending->day_type)->toBe(DayType::Holiday)
        ->and((float) $pending->multiplier)->toBe(4.0)
        ->and($pending->cost_amount)->toBe(4 * 400000 * 4);
});

it('dòng chưa duyệt nhập trước, dòng đã duyệt nhập sau: dòng đã duyệt vẫn đứng đúng thứ tự và giữ tiền', function () {
    $pending = logHours($this->webTask, '2026-12-10', 6);
    $approved = approve(logHours($this->appTask, '2026-12-10', 4, 5));
    expect((float) $approved->overtime_hours)->toBe(2.0);

    $pending->update(['hours' => 2]);
    $this->calc->recalculateDay($this->an->id, '2026-12-10');

    // Dòng đã duyệt không đổi dù giờ trước nó giảm.
    expect((float) $approved->fresh()->overtime_hours)->toBe(2.0)
        ->and((float) $pending->fresh()->regular_hours)->toBe(2.0);
});

it('hệ số và số giờ chuẩn lấy từ cài đặt công ty', function () {
    CompanySetting::query()->update(['standard_daily_hours' => 7.5, 'ot_weekday_multiplier' => 2]);

    $entry = logHours($this->webTask, '2026-12-10', 9);

    expect((float) $entry->regular_hours)->toBe(7.5)
        ->and((float) $entry->overtime_hours)->toBe(1.5)
        ->and($entry->cost_amount)->toBe((int) (7.5 * 250000 + 1.5 * 250000 * 2));
});

it('làm tròn đến đơn vị tiền', function () {
    EmployeeRate::query()->update(['hourly_rate' => 33333]);

    $entry = logHours($this->webTask, '2026-12-10', 0.25);

    // 0,25 × 33.333 = 8.333,25 → 8.333
    expect($entry->cost_amount)->toBe(8333);
    expect(TimeCostCalculator::cost(33333, 75, 0, 150))->toBe(25000); // 24.999,75 → 25.000
});

it('xem trước khi nhập: loại ngày, giờ đã nhập trong ngày và cách chia', function () {
    logHours($this->webTask, '2026-12-10', 6);

    $preview = $this->calc->preview($this->an->id, '2026-12-10', 3.5);

    expect($preview['day_type'])->toBe(DayType::Weekday)
        ->and($preview['hours_before'])->toBe(6.0)
        ->and($preview['regular'])->toBe(2.0)
        ->and($preview['overtime'])->toBe(1.5)
        ->and($preview['multiplier'])->toBe(1.5)
        ->and($preview['hourly_rate'])->toBe(250000)
        ->and($preview['cost'])->toBe(1062500);
});

it('dòng giờ đã duyệt không sửa, không xóa được', function () {
    $entry = approve(logHours($this->webTask, '2026-12-10', 2));

    expect(fn () => $entry->update(['hours' => 3]))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class);
});

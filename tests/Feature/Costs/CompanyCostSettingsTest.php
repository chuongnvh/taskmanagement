<?php

use App\Actions\Time\ChangeCurrency;
use App\Actions\Time\LogTime;
use App\Actions\Time\ManageEmployeeRates;
use App\Actions\Time\ReviewTimeEntries;
use App\Actions\Time\UpdateOvertimeSettings;
use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Livewire\Costs\Index as CostsIndex;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F-COST-01 thẻ "Hệ số và loại tiền" (chỉ Quản lý). Hôm nay Thứ Sáu 11/12/2026.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->admin = User::factory()->admin()->create();
    $this->dung = User::factory()->pm()->create();
    $this->em = User::factory()->create();
});

function emWorkTask(): Task
{
    $project = Project::factory()->create();
    $project->members()->attach(test()->em, ['project_role' => ProjectRole::Member]);
    $process = Process::factory()->create(['project_id' => $project->id, 'lead_id' => test()->dung->id]);

    return Task::factory()->create(['process_id' => $process->id, 'assignee_id' => test()->em->id, 'status' => TaskStatus::Doing]);
}

it('lưu hệ số: tính lại giờ chưa duyệt, giờ đã duyệt giữ nguyên; có nhật ký', function () {
    app(ManageEmployeeRates::class)->handle($this->admin, $this->em, 100000, '2026-01-01', 'open', null, null);
    $task = emWorkTask();
    $approved = app(LogTime::class)->handle($this->em, $task, '2026-12-07', 10); // Thứ Hai: 8 + 2 × 1,5
    app(ReviewTimeEntries::class)->approve($this->dung, $approved);
    $pending = app(LogTime::class)->handle($this->em, $task, '2026-12-08', 10);
    $sunday = app(LogTime::class)->handle($this->em, $task, '2026-12-06', 4);
    expect($approved->fresh()->cost_amount)->toBe(1100000)->and($pending->cost_amount)->toBe(1100000)
        ->and($sunday->cost_amount)->toBe(800000);

    $this->actingAs($this->admin);
    Livewire::withQueryParams(['the' => 'he-so'])->test(CostsIndex::class)
        ->assertDontSee('Thêm đơn giá mới')->assertSet('oStd', '8')->assertSet('oWeekday', '1,5')
        ->set('oStd', '7,5')->set('oWeekday', '2')->set('oWeekend', '2,5')
        ->call('saveOvertime')->assertHasNoErrors()
        ->assertSee('Đã lưu hệ số');

    $s = CompanySetting::current();
    expect((float) $s->standard_daily_hours)->toBe(7.5)
        ->and((float) $s->ot_weekday_multiplier)->toBe(2.0)
        ->and((float) $s->ot_weekend_multiplier)->toBe(2.5)
        ->and($approved->fresh()->cost_amount)->toBe(1100000)          // đã duyệt: giữ nguyên
        ->and($pending->fresh()->cost_amount)->toBe(1250000)           // 7,5 + 2,5 × 2
        ->and($sunday->fresh()->cost_amount)->toBe(1000000)            // 4 × 2,5
        ->and(ActivityLog::where('action', 'settings.ot_change')->count())->toBe(1);
});

it('hệ số sai dạng hoặc ngoài khoảng thì báo lỗi, không lưu; ví dụ tính tiền theo số đang sửa', function () {
    $this->actingAs($this->admin);
    $component = Livewire::withQueryParams(['the' => 'he-so'])->test(CostsIndex::class)
        ->assertSee('làm 10 giờ ngày thường = 8 × 250.000 ₫ + 2 × 250.000 ₫ × 1,5 = 2.750.000 ₫')
        ->set('oWeekday', '2')->assertSee('= 3.000.000 ₫')
        ->set('oStd', '25')->set('oWeekday', '0,5')->set('oHoliday', '1,555')
        ->assertSee('Nhập đủ các ô bằng số hợp lệ')
        ->call('saveOvertime')->assertHasErrors(['oStd', 'oWeekday', 'oHoliday']);

    expect((float) CompanySetting::current()->standard_daily_hours)->toBe(8.0);
});

it('Trưởng nhóm không thấy thẻ Hệ số, không lưu hệ số, không đổi loại tiền được (kể cả gửi thẳng)', function () {
    $this->actingAs($this->dung);
    Livewire::withQueryParams(['the' => 'he-so'])->test(CostsIndex::class)
        ->assertSet('tab', 'duyet')->assertDontSee('Hệ số làm thêm của công ty');

    expect(fn () => app(UpdateOvertimeSettings::class)->handle($this->dung, ['oStd' => 8, 'oWeekday' => 3, 'oWeekend' => 2, 'oHoliday' => 3]))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(ChangeCurrency::class)->handle($this->dung, 'JPY'))->toThrow(AuthorizationException::class)
        ->and(CompanySetting::current()->currency)->toBe('VND');
});

it('chưa có dữ liệu tiền: đổi VND → JPY phải xác nhận lần hai; sau đó mọi số tiền hiện ¥…; có nhật ký', function () {
    $this->actingAs($this->admin);
    $component = Livewire::withQueryParams(['the' => 'he-so'])->test(CostsIndex::class)
        ->set('currency', 'JPY')->assertSet('confirmingCurrency', true)->assertSee('Xác nhận đổi');
    expect(CompanySetting::current()->currency)->toBe('VND');

    $component->call('changeCurrency')->assertHasNoErrors()->assertSee('Đã đổi loại tiền sang JPY.');
    expect(CompanySetting::current()->currency)->toBe('JPY')
        ->and(ActivityLog::where('action', 'currency.change')->first()->data)->toBe(['before' => 'VND', 'after' => 'JPY']);

    app(ManageEmployeeRates::class)->handle($this->admin, $this->em, 2500, '2026-01-01', 'open', null, null);
    Livewire::withQueryParams(['the' => 'don-gia', 'nguoi' => $this->em->id])->test(CostsIndex::class)
        ->assertSee('¥2,500')->assertDontSee('2.500 ₫');
});

it('đã có một đơn giá (kể cả đã xóa) thì ô chọn bị khóa và máy chủ từ chối đổi loại tiền', function () {
    $rate = app(ManageEmployeeRates::class)->handle($this->admin, $this->em, 100000, '2026-01-01', 'open', null, null);
    $rate->delete();

    $this->actingAs($this->admin);
    Livewire::withQueryParams(['the' => 'he-so'])->test(CostsIndex::class)
        ->assertSee('Đã có dữ liệu tiền, không đổi được loại tiền')
        ->set('currency', 'JPY')->call('changeCurrency')->assertHasErrors('currency');

    expect(fn () => app(ChangeCurrency::class)->handle($this->admin, 'JPY'))->toThrow(ValidationException::class)
        ->and(CompanySetting::current()->currency)->toBe('VND');
});

it('dự án có ngân sách cũng là dữ liệu tiền', function () {
    expect(ChangeCurrency::hasMoneyData())->toBeFalse();
    Project::factory()->create(['budget_amount' => 0]);
    expect(ChangeCurrency::hasMoneyData())->toBeFalse();
    Project::factory()->create(['budget_amount' => 5000000])->delete();
    expect(ChangeCurrency::hasMoneyData())->toBeTrue();
});

<?php

use App\Actions\Time\ManageEmployeeRates;
use App\Actions\Time\LogTime;
use App\Actions\Time\ReviewTimeEntries;
use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Livewire\Costs\Index as CostsIndex;
use App\Models\ActivityLog;
use App\Models\EmployeeRate;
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
| F-COST-01 thẻ "Đơn giá nhân viên": chỉ Quản lý. Hôm nay 11/12/2026.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn An']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Em']);
    $this->rates = app(ManageEmployeeRates::class);
});

function addRate(User $person, int $amount, string $from, string $mode = 'open', ?string $to = null): EmployeeRate
{
    return app(ManageEmployeeRates::class)->handle(test()->admin, $person, $amount, $from, $mode, $to, null);
}

it('thêm "từ ngày này về sau": đơn giá đang mở tự kết thúc vào ngày hôm trước; có nhật ký', function () {
    $old = addRate($this->em, 200000, '2026-01-01');
    $new = addRate($this->em, 250000, '2026-12-01');

    expect($old->fresh()->effective_to->toDateString())->toBe('2026-11-30')
        ->and($new->effective_to)->toBeNull()
        ->and(ActivityLog::where('action', 'rate.create')->count())->toBe(2);
});

it('thêm "trong một khoảng" thì không đóng đơn giá nào; các khoảng không được chồng nhau', function () {
    addRate($this->em, 200000, '2026-01-01', 'range', '2026-06-30');

    expect(fn () => addRate($this->em, 210000, '2026-06-30', 'range', '2026-07-31'))->toThrow(ValidationException::class)
        ->and(fn () => addRate($this->em, 210000, '2026-03-01'))->toThrow(ValidationException::class);

    addRate($this->em, 220000, '2026-07-01', 'range', '2026-12-31');
    // Đơn giá mở từ trước khoảng đã có: chồng lên khoảng 01/07–31/12.
    expect(fn () => addRate($this->em, 230000, '2026-11-01'))->toThrow(ValidationException::class);

    addRate($this->em, 240000, '2027-01-01');
    expect(EmployeeRate::where('user_id', $this->em->id)->count())->toBe(3);
});

it('đơn giá mới bắt đầu trước hoặc cùng ngày đơn giá đang mở thì bị từ chối (chồng nhau)', function () {
    addRate($this->em, 200000, '2026-06-01');

    expect(fn () => addRate($this->em, 250000, '2026-06-01'))->toThrow(ValidationException::class)
        ->and(fn () => addRate($this->em, 250000, '2026-05-01'))->toThrow(ValidationException::class);
});

it('kiểm tra dữ liệu: đơn giá > 0, ngày kết thúc từ ngày bắt đầu trở đi', function () {
    foreach ([[0, '2026-01-01', 'open', null], [-5, '2026-01-01', 'open', null], ['abc', '2026-01-01', 'open', null],
        [100000, '', 'open', null], [100000, '2026-05-01', 'range', '2026-04-30']] as [$amount, $from, $mode, $to]) {
        expect(fn () => $this->rates->handle($this->admin, $this->em, $amount, $from, $mode, $to, null))->toThrow(ValidationException::class);
    }
    expect(EmployeeRate::count())->toBe(0);
});

it('chỉ Quản lý thêm được đơn giá (kể cả gửi thẳng); Trưởng nhóm không thấy thẻ Đơn giá', function () {
    expect(fn () => $this->rates->handle($this->dung, $this->em, 100000, '2026-01-01', 'open', null, null))
        ->toThrow(AuthorizationException::class);

    $this->actingAs($this->dung);
    Livewire::test(CostsIndex::class)->assertDontSee('Đơn giá nhân viên')
        ->call('switchTab', 'don-gia')->assertSet('tab', 'duyet')
        ->call('pickPerson', $this->em->id)->assertForbidden();
    expect(EmployeeRate::count())->toBe(0);
});

it('thêm đơn giá chỉ tính lại giờ chưa duyệt; giờ đã duyệt giữ nguyên đơn giá lúc duyệt', function () {
    $project = Project::factory()->create();
    $project->members()->attach($this->em, ['project_role' => ProjectRole::Member]);
    $process = Process::factory()->create(['project_id' => $project->id, 'lead_id' => $this->dung->id]);
    $task = Task::factory()->create(['process_id' => $process->id, 'assignee_id' => $this->em->id, 'status' => TaskStatus::Doing]);
    addRate($this->em, 200000, '2026-01-01');

    $approved = app(LogTime::class)->handle($this->em, $task, '2026-12-09', 2);
    app(ReviewTimeEntries::class)->approve($this->admin, $approved);
    $pending = app(LogTime::class)->handle($this->em, $task, '2026-12-10', 2);

    addRate($this->em, 300000, '2026-12-01');

    expect($approved->fresh()->hourly_rate)->toBe(200000)
        ->and($approved->fresh()->cost_amount)->toBe(400000)
        ->and($pending->fresh()->hourly_rate)->toBe(300000)
        ->and($pending->fresh()->cost_amount)->toBe(600000);
});

it('màn hình: xem trước "tự kết thúc", lưu đơn giá, danh sách và lịch sử cập nhật', function () {
    addRate($this->em, 200000, '2026-01-01');
    $this->actingAs($this->admin);

    Livewire::withQueryParams(['the' => 'don-gia', 'nguoi' => $this->em->id])->test(CostsIndex::class)
        ->assertSee('Đơn giá theo giờ · Hoàng Em')
        ->set('rRate', '250.000')->set('rFrom', '2026-12-01')
        ->assertSee('Đơn giá 200.000 ₫/giờ (từ 01/01/2026) sẽ tự kết thúc ngày 30/11/2026. Từ 01/12/2026 về sau áp dụng 250.000 ₫/giờ.')
        ->call('saveRate')->assertHasNoErrors()
        ->assertSee('Đã lưu đơn giá mới cho Hoàng Em.')
        ->assertSee('250.000 ₫/giờ')->assertSee('30/11/2026');

    expect(EmployeeRate::where('user_id', $this->em->id)->count())->toBe(2);

    Livewire::withQueryParams(['the' => 'don-gia', 'nguoi' => $this->em->id])->test(CostsIndex::class)
        ->set('rRate', '1')->set('rFrom', '2026-06-01')->set('rMode', 'range')->set('rTo', '2026-06-30')
        ->assertSee('Khoảng này chồng lên đơn giá đã có (01/01/2026 – 30/11/2026). Hãy chọn ngày khác.')
        ->call('saveRate')->assertHasErrors('rFrom');
});

/** Một việc của Em trong một quá trình do Dung làm trưởng nhóm, để nhập giờ. */
function emTask(): Task
{
    $project = Project::factory()->create();
    $project->members()->attach(test()->em, ['project_role' => ProjectRole::Member]);
    $process = Process::factory()->create(['project_id' => $project->id, 'lead_id' => test()->dung->id]);

    return Task::factory()->create(['process_id' => $process->id, 'assignee_id' => test()->em->id, 'status' => TaskStatus::Doing]);
}

it('sửa đơn giá nhập nhầm: đổi số tiền và khoảng; giờ chưa duyệt ở khoảng cũ và mới được tính lại; có nhật ký', function () {
    $task = emTask();
    $rate = addRate($this->em, 20000, '2026-12-05');
    $inOld = app(LogTime::class)->handle($this->em, $task, '2026-12-07', 2);
    $outside = app(LogTime::class)->handle($this->em, $task, '2026-12-02', 2);
    expect($inOld->cost_amount)->toBe(40000)->and($outside->hasNoRate())->toBeTrue();

    $this->rates->update($this->admin, $rate, '200.000', '2026-12-01', 'open', null, 'Sửa nhập thiếu số 0');

    $rate->refresh();
    expect($rate->hourly_rate)->toBe(200000)
        ->and($rate->effective_from->toDateString())->toBe('2026-12-01')
        ->and($inOld->fresh()->cost_amount)->toBe(400000)
        ->and($outside->fresh()->cost_amount)->toBe(400000)
        ->and(ActivityLog::where('action', 'rate.update')->count())->toBe(1);
});

it('sửa đơn giá cũng không được chồng lên đơn giá khác', function () {
    $first = addRate($this->em, 200000, '2026-01-01', 'range', '2026-06-30');
    addRate($this->em, 250000, '2026-07-01');

    expect(fn () => $this->rates->update($this->admin, $first, 200000, '2026-01-01', 'range', '2026-07-15', null))
        ->toThrow(ValidationException::class)
        ->and(fn () => $this->rates->update($this->admin, $first, 200000, '2026-01-01', 'open', null, null))
        ->toThrow(ValidationException::class);

    // Sửa trong chính khoảng của nó thì được.
    $this->rates->update($this->admin, $first, 210000, '2026-02-01', 'range', '2026-06-30', null);
    expect($first->fresh()->hourly_rate)->toBe(210000);
});

it('xóa đơn giá phải bấm hai lần; giờ chưa duyệt thành "Chưa có đơn giá"; không tự mở lại đơn giá trước', function () {
    $task = emTask();
    $old = addRate($this->em, 200000, '2026-01-01');
    $wrong = addRate($this->em, 2500000, '2026-12-01');
    expect($old->fresh()->effective_to->toDateString())->toBe('2026-11-30');
    $entry = app(LogTime::class)->handle($this->em, $task, '2026-12-10', 2);
    expect($entry->cost_amount)->toBe(5000000);

    $this->actingAs($this->admin);
    $component = Livewire::withQueryParams(['the' => 'don-gia', 'nguoi' => $this->em->id])->test(CostsIndex::class)
        ->call('deleteRate', $wrong->id)->assertSee('Bấm lần nữa để xóa');
    expect(EmployeeRate::count())->toBe(2);

    $component->call('deleteRate', $wrong->id)->assertSee('Đã xóa đơn giá của Hoàng Em.');

    expect(EmployeeRate::count())->toBe(1)
        ->and(EmployeeRate::withTrashed()->count())->toBe(2)
        ->and($old->fresh()->effective_to->toDateString())->toBe('2026-11-30')
        ->and($entry->fresh()->hasNoRate())->toBeTrue()
        ->and($entry->fresh()->cost_amount)->toBe(0)
        ->and(ActivityLog::where('action', 'rate.delete')->count())->toBe(1);
});

it('đơn giá đã có giờ đã duyệt dùng đến thì không sửa, không xóa được (không có nút; gửi thẳng cũng bị từ chối)', function () {
    $task = emTask();
    $rate = addRate($this->em, 200000, '2026-01-01');
    $entry = app(LogTime::class)->handle($this->em, $task, '2026-12-10', 2);
    app(ReviewTimeEntries::class)->approve($this->dung, $entry);

    expect(fn () => $this->rates->update($this->admin, $rate, 300000, '2026-01-01', 'open', null, null))->toThrow(ValidationException::class)
        ->and(fn () => $this->rates->delete($this->admin, $rate))->toThrow(ValidationException::class)
        ->and($rate->fresh()->hourly_rate)->toBe(200000);

    $this->actingAs($this->admin);
    Livewire::withQueryParams(['the' => 'don-gia', 'nguoi' => $this->em->id])->test(CostsIndex::class)
        ->assertSee('Đã có giờ duyệt')
        ->call('editRate', $rate->id)->assertSet('editingRate', null);
});

it('màn hình: bấm Sửa đưa đơn giá lên biểu mẫu, Lưu thay đổi; Trưởng nhóm không sửa, xóa được', function () {
    $rate = addRate($this->em, 20000, '2026-12-01');
    $this->actingAs($this->admin);

    Livewire::withQueryParams(['the' => 'don-gia', 'nguoi' => $this->em->id])->test(CostsIndex::class)
        ->call('editRate', $rate->id)
        ->assertSee('Sửa đơn giá từ 01/12/2026')->assertSet('rRate', '20000')->assertSee('Lưu thay đổi')
        ->set('rRate', '200000')->call('saveRate')->assertHasNoErrors()
        ->assertSee('Đã sửa đơn giá của Hoàng Em.')->assertSet('editingRate', null);
    expect($rate->fresh()->hourly_rate)->toBe(200000)->and(EmployeeRate::count())->toBe(1);

    expect(fn () => $this->rates->update($this->dung, $rate, 1, '2026-12-01', 'open', null, null))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->rates->delete($this->dung, $rate))->toThrow(AuthorizationException::class);
});

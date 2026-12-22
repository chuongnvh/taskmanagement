<?php

use App\Actions\Holidays\ManageHolidays;
use App\Actions\Time\LogTime;
use App\Actions\Time\ManageEmployeeRates;
use App\Actions\Time\ReviewTimeEntries;
use App\Enums\HolidayKind;
use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Livewire\Holidays\Index as HolidaysIndex;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Holiday;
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
| F-HOL-01 Thiết lập ngày lễ (chỉ Quản lý). Hôm nay Thứ Sáu 11/12/2026.
| 12/12/2026 Thứ Bảy, 13/12 Chủ nhật, 14/12 Thứ Hai.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->admin = User::factory()->admin()->create();
    $this->dung = User::factory()->pm()->create();
    $this->em = User::factory()->create();
    $this->holidays = app(ManageHolidays::class);
});

function hol(string $date, string $name, bool $repeats = false): Holiday
{
    return app(ManageHolidays::class)->addHoliday(test()->admin, $date, $name, $repeats);
}

it('thêm ngày lễ: không trùng ngày đã có; thiếu ngày hoặc tên thì báo lỗi; có nhật ký', function () {
    $this->actingAs($this->admin);
    Livewire::test(HolidaysIndex::class)
        ->set('fDate', '2026-12-24')->set('fName', 'Lễ công ty')->set('fRepeat', true)
        ->call('addDay')->assertHasNoErrors()->assertSee('Đã thêm "Lễ công ty" (24/12/2026).')
        ->assertSee('Lặp lại hằng năm')
        ->set('fDate', '2026-12-24')->assertSee('Ngày này đã có trong danh sách.')
        ->set('fName', 'Trùng')->call('addDay')->assertHasErrors('fDate')
        ->set('fDate', '')->set('fName', ' ')->call('addDay')->assertHasErrors(['fDate', 'fName']);

    expect(Holiday::count())->toBe(1)
        ->and(Holiday::first()->repeats_yearly)->toBeTrue()
        ->and(ActivityLog::where('action', 'holiday.create')->count())->toBe(1);
});

it('lễ rơi vào cuối tuần chưa có nghỉ bù: cảnh báo đỏ và nút "Đặt nghỉ bù vào" ngày làm việc đầu tiên sau đó', function () {
    hol('2026-12-13', 'Lễ Chủ nhật');
    hol('2026-12-14', 'Lễ Thứ Hai'); // ngày làm việc đầu tiên bị chiếm → gợi ý Thứ Ba 15/12

    $this->actingAs($this->admin);
    $lễ = Holiday::where('name', 'Lễ Chủ nhật')->first();
    Livewire::test(HolidaysIndex::class)
        ->assertSee('Năm 2026 có 1 ngày lễ rơi vào cuối tuần chưa đặt ngày nghỉ bù.')
        ->assertSee('Rơi vào Chủ nhật · chưa đặt ngày nghỉ bù')
        ->assertSee('Đặt nghỉ bù vào Thứ Ba 15/12')
        ->call('placeCompensatory', $lễ->id)
        ->assertSee('Đã đặt Thứ Ba 15/12 là ngày nghỉ bù cho Lễ Chủ nhật.')
        ->assertSee('đã nghỉ bù Thứ Ba 15/12')
        ->assertDontSee('chưa đặt ngày nghỉ bù');

    $comp = Holiday::where('kind', HolidayKind::Compensatory)->first();
    expect($comp->holiday_date->toDateString())->toBe('2026-12-15')
        ->and($comp->compensates_holiday_id)->toBe($lễ->id)
        ->and($comp->repeats_yearly)->toBeFalse()
        ->and($comp->name)->toBe('Nghỉ bù Lễ Chủ nhật');
});

it('thêm tay ngày nghỉ bù: phải chọn ngày lễ cuối tuần chưa có nghỉ bù; ngày bù từ Thứ Hai đến Thứ Sáu; không trùng', function () {
    $sat = hol('2026-12-12', 'Lễ Thứ Bảy');
    $weekday = hol('2026-12-10', 'Lễ Thứ Năm');

    expect(fn () => $this->holidays->addCompensatory($this->admin, null, '2026-12-16'))->toThrow(ValidationException::class)
        ->and(fn () => $this->holidays->addCompensatory($this->admin, $weekday->id, '2026-12-16'))->toThrow(ValidationException::class)
        ->and(fn () => $this->holidays->addCompensatory($this->admin, $sat->id, '2026-12-13'))->toThrow(ValidationException::class)
        ->and(fn () => $this->holidays->addCompensatory($this->admin, $sat->id, '2026-12-10'))->toThrow(ValidationException::class);

    $this->actingAs($this->admin);
    Livewire::test(HolidaysIndex::class)
        ->call('selectKind', 'compensatory')
        ->call('selectTarget', $sat->id)->assertSet('fDate', '2026-12-14')->assertSet('fName', 'Nghỉ bù Lễ Thứ Bảy')
        ->set('fDate', '2026-12-16')->call('addDay')->assertHasNoErrors();

    expect(Holiday::where('compensates_holiday_id', $sat->id)->first()->holiday_date->toDateString())->toBe('2026-12-16')
        ->and(fn () => $this->holidays->addCompensatory($this->admin, $sat->id, '2026-12-17'))->toThrow(ValidationException::class);
});

it('sửa trên dòng: đổi ngày lễ thì nghỉ bù vẫn gắn với nó; không trùng ngày; ngày nghỉ bù không được là cuối tuần', function () {
    $sat = hol('2026-12-12', 'Lễ Thứ Bảy', true);
    hol('2026-12-24', 'Lễ khác');
    $comp = $this->holidays->addCompensatory($this->admin, $sat->id, '2026-12-14');

    $this->actingAs($this->admin);
    Livewire::test(HolidaysIndex::class)
        ->call('editDay', $sat->id)->assertSet('eDate', '2026-12-12')->assertSet('eRepeat', true)
        ->assertSee('Ngày nghỉ bù đi kèm vẫn gắn với ngày lễ này')
        ->set('eDate', '2026-12-24')->call('saveEdit')->assertHasErrors('eDate')
        ->set('eDate', '2026-12-19')->set('eName', 'Lễ đã dời')->set('eRepeat', false)->call('saveEdit')->assertHasNoErrors()
        ->assertSet('editing', null)->assertSee('Đã lưu "Lễ đã dời" (19/12/2026).')
        ->call('editDay', $comp->id)->set('eDate', '2026-12-20')->call('saveEdit')->assertHasErrors('eDate');

    $sat->refresh();
    expect($sat->holiday_date->toDateString())->toBe('2026-12-19')
        ->and($sat->repeats_yearly)->toBeFalse()
        ->and($comp->fresh()->compensates_holiday_id)->toBe($sat->id)
        ->and($comp->fresh()->holiday_date->toDateString())->toBe('2026-12-14')
        ->and(ActivityLog::where('action', 'holiday.update')->count())->toBe(1);
});

it('xóa phải bấm hai lần; xóa ngày lễ thì xóa luôn ngày nghỉ bù đi kèm', function () {
    $sat = hol('2026-12-12', 'Lễ Thứ Bảy');
    $this->holidays->addCompensatory($this->admin, $sat->id, '2026-12-14');

    $this->actingAs($this->admin);
    $component = Livewire::test(HolidaysIndex::class)
        ->call('removeDay', $sat->id)->assertSee('Bấm lần nữa');
    expect(Holiday::count())->toBe(2);

    $component->call('removeDay', $sat->id)->assertSee('Đã xóa "Lễ Thứ Bảy" (12/12/2026) và ngày nghỉ bù đi kèm.');
    expect(Holiday::count())->toBe(0)
        ->and(ActivityLog::where('action', 'holiday.delete')->count())->toBe(1);
});

it('sao chép lễ lặp lại sang năm sau: không chép nghỉ bù, bỏ qua ngày đã có, báo số ngày cần nghỉ bù và nhắc Tết, Giỗ Tổ', function () {
    hol('2026-01-01', 'Tết Dương lịch', true);   // 2027-01-01 Thứ Sáu
    $may = hol('2026-05-01', 'Quốc tế Lao động', true); // 2027-05-01 Thứ Bảy
    hol('2026-09-02', 'Quốc khánh', true);         // đã có sẵn ở 2027
    hol('2026-02-17', 'Tết Nguyên đán', false);    // không lặp lại: không chép
    $sun = hol('2026-12-13', 'Lễ Chủ nhật', true);  // 2027-12-13 Thứ Hai
    $this->holidays->addCompensatory($this->admin, $sun->id, '2026-12-14');
    hol('2027-09-02', 'Quốc khánh', true);

    $this->actingAs($this->admin);
    Livewire::test(HolidaysIndex::class)
        ->call('copyToNextYear')
        ->assertSet('year', 2027)
        ->assertSee('Đã sao chép 3 ngày lễ lặp lại sang năm 2027. Có 1 ngày rơi vào cuối tuần cần đặt nghỉ bù. Hãy thêm Tết và Giỗ Tổ của năm 2027.')
        ->assertSee('Đặt nghỉ bù vào');

    $dates = Holiday::whereYear('holiday_date', 2027)->orderBy('holiday_date')->get()->map(fn ($h) => $h->holiday_date->toDateString())->all();
    expect($dates)->toBe(['2027-01-01', '2027-05-01', '2027-09-02', '2027-12-13'])
        ->and(Holiday::whereYear('holiday_date', 2027)->where('kind', HolidayKind::Compensatory)->count())->toBe(0)
        ->and($may->fresh())->not->toBeNull();

    // Chép lần hai: không còn gì để chép.
    Livewire::withQueryParams(['nam' => 2026])->test(HolidaysIndex::class)
        ->call('copyToNextYear')->assertSee('Năm 2027 đã có đủ các ngày lễ lặp lại.');
});

it('ảnh hưởng: tính lại số ngày làm việc của việc chưa xong (trừ việc sửa tay trọng số) và giờ chưa duyệt; giờ đã duyệt giữ nguyên', function () {
    $project = Project::factory()->create();
    $project->members()->attach($this->em, ['project_role' => ProjectRole::Member]);
    $process = Process::factory()->create(['project_id' => $project->id, 'lead_id' => $this->dung->id]);
    $range = ['process_id' => $process->id, 'assignee_id' => $this->em->id, 'start_date' => '2026-12-07', 'due_date' => '2026-12-11'];
    $open = Task::factory()->create($range + ['status' => TaskStatus::Doing]);
    $manual = Task::factory()->create($range + ['status' => TaskStatus::Doing, 'weight_override' => 3]);
    $done = Task::factory()->create($range + ['status' => TaskStatus::Done, 'progress_pct' => 100]);
    expect($open->planned_days)->toBe(5);

    app(ManageEmployeeRates::class)->handle($this->admin, $this->em, 100000, '2026-01-01', 'open', null, null);
    $approved = app(LogTime::class)->handle($this->em, $open, '2026-12-08', 2);
    app(ReviewTimeEntries::class)->approve($this->dung, $approved);
    $pending = app(LogTime::class)->handle($this->em, $open, '2026-12-09', 2);
    expect($pending->cost_amount)->toBe(200000);

    hol('2026-12-09', 'Lễ giữa tuần');
    expect($open->fresh()->planned_days)->toBe(4)
        ->and($manual->fresh()->planned_days)->toBe(5)
        ->and($done->fresh()->planned_days)->toBe(5)
        ->and($pending->fresh()->cost_amount)->toBe(600000);    // 2 × 100.000 × 3

    $h8 = hol('2026-12-08', 'Lễ trùng giờ đã duyệt');
    expect($approved->fresh()->cost_amount)->toBe(200000)     // đã duyệt: giữ nguyên
        ->and($open->fresh()->planned_days)->toBe(3);

    $this->holidays->delete($this->admin, $h8);
    $this->holidays->delete($this->admin, Holiday::where('name', 'Lễ giữa tuần')->first());
    expect($open->fresh()->planned_days)->toBe(5)
        ->and($pending->fresh()->cost_amount)->toBe(200000);
});

it('chỉ Quản lý: người khác không vào được trang và máy chủ từ chối mọi thao tác', function () {
    $this->actingAs($this->dung)->get('/holidays')->assertForbidden();

    $h = hol('2026-12-24', 'Lễ');
    expect(fn () => $this->holidays->addHoliday($this->dung, '2026-12-25', 'X', false))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->holidays->update($this->dung, $h, '2026-12-25', 'X', false))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->holidays->delete($this->dung, $h))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->holidays->copyRepeating($this->dung, 2026))->toThrow(AuthorizationException::class);
});

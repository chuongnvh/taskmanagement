<?php

use App\Actions\Processes\ChangeProcessLead;
use App\Actions\Time\LogTime;
use App\Actions\Time\ReviewTimeEntries;
use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Costs\Index as CostsIndex;
use App\Models\ActivityLog;
use App\Models\EmployeeRate;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F-COST-01 thẻ "Duyệt giờ làm" — tiêu chí chấp nhận (duyệt giờ).
| Dự án WEB: v1.0 trưởng nhóm Cường, v1.1 trưởng nhóm Dung. Hôm nay 11/12/2026 (Thứ Sáu).
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn An']);
    $this->cuong = User::factory()->pm()->create(['full_name' => 'Lê Cường']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Em']);
    $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    foreach ([$this->cuong, $this->dung, $this->em] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id]);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id]);
    foreach ([$this->em, $this->cuong, $this->dung] as $u) {
        EmployeeRate::factory()->create(['user_id' => $u->id, 'hourly_rate' => 250000, 'effective_from' => '2026-01-01']);
    }

    $this->t10 = Task::factory()->create(['process_id' => $this->v10->id, 'assignee_id' => $this->em->id, 'title' => 'Việc v1.0', 'status' => TaskStatus::Doing]);
    $this->t11 = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id, 'title' => 'Việc v1.1', 'status' => TaskStatus::Doing]);
    $this->e10 = app(LogTime::class)->handle($this->em, $this->t10, '2026-12-09', 6);
    $this->e11 = app(LogTime::class)->handle($this->em, $this->t11, '2026-12-10', 3.5);
});

it('Quản lý duyệt được dòng giờ ở bất kỳ quá trình nào', function () {
    $action = app(ReviewTimeEntries::class);

    expect($action->approve($this->admin, $this->e10))->toBe(1)
        ->and($action->approve($this->admin, $this->e11))->toBe(1);

    $e = $this->e11->fresh();
    expect($e->status)->toBe(TimeEntryStatus::Approved)
        ->and($e->reviewed_by)->toBe($this->admin->id)
        ->and($e->reviewed_at)->not->toBeNull()
        ->and(ActivityLog::where('action', 'time.approve')->count())->toBe(2);
});

it('trưởng nhóm v1.0 duyệt được giờ của v1.0, máy chủ từ chối giờ v1.1 cùng dự án; Nhân viên không duyệt được', function () {
    $action = app(ReviewTimeEntries::class);

    expect($action->approve($this->cuong, $this->e10))->toBe(1);
    expect(fn () => $action->approve($this->cuong, $this->e11))->toThrow(AuthorizationException::class)
        ->and(fn () => $action->reject($this->cuong, $this->e11, 'Sai'))->toThrow(AuthorizationException::class)
        ->and(fn () => $action->approve($this->em, $this->e11))->toThrow(AuthorizationException::class);

    expect($this->e11->fresh()->status)->toBe(TimeEntryStatus::Submitted);

    // Gửi thẳng qua component (không qua nút) cũng bị từ chối.
    $this->actingAs($this->cuong);
    Livewire::test(CostsIndex::class)->call('approveOne', $this->e11->id)->assertForbidden();
    Livewire::test(CostsIndex::class)->set('picked', [$this->e11->id])->call('approvePicked')->assertForbidden();
    expect($this->e11->fresh()->status)->toBe(TimeEntryStatus::Submitted);
});

it('trưởng nhóm chỉ thấy giờ của quá trình mình phụ trách; Quản lý thấy tất cả', function () {
    $this->actingAs($this->cuong);
    Livewire::test(CostsIndex::class)->assertSee('Việc v1.0')->assertDontSee('Việc v1.1')
        ->assertSee('Duyệt giờ làm (1)')->assertDontSee('Đơn giá nhân viên');

    $this->actingAs($this->admin);
    Livewire::test(CostsIndex::class)->assertSee('Việc v1.0')->assertSee('Việc v1.1')
        ->assertSee('Duyệt giờ làm (2)')->assertSee('Đơn giá nhân viên')
        // Hai ngày khác nhau: 3,5 giờ × 250.000 = 875.000; 6 giờ × 250.000 = 1.500.000.
        ->assertSee('875.000 ₫')->assertSee('1.500.000 ₫');
});

it('Nhân viên và Khách không vào được trang chi phí', function () {
    $guest = User::factory()->guest()->create();
    foreach ([$this->em, $guest] as $u) {
        $this->actingAs($u)->get(route('costs'))->assertForbidden();
    }
});

it('đổi trưởng nhóm v1.1: người cũ không duyệt được nữa, người mới thấy và duyệt được dòng đang chờ', function () {
    app(ChangeProcessLead::class)->handle($this->admin, $this->v11, $this->cuong->id);
    $action = app(ReviewTimeEntries::class);

    expect(fn () => $action->approve($this->dung, $this->e11->fresh()))->toThrow(AuthorizationException::class);

    $this->actingAs($this->cuong);
    Livewire::test(CostsIndex::class)->assertSee('Việc v1.1')
        ->call('approveOne', $this->e11->id)->assertHasNoErrors();
    expect($this->e11->fresh()->status)->toBe(TimeEntryStatus::Approved);
});

it('mỗi lần tự duyệt có một dòng nhật ký time.self_approve', function () {
    $own = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->dung->id, 'status' => TaskStatus::Doing]);
    $entry = app(LogTime::class)->handle($this->dung, $own, '2026-12-10', 2);

    $this->actingAs($this->dung);
    Livewire::test(CostsIndex::class)->call('approveOne', $entry->id)
        ->assertSee('Đã tự duyệt 2 giờ của bạn (500.000 ₫). Việc tự duyệt đã được ghi vào nhật ký hoạt động.');

    $log = ActivityLog::where('action', 'time.self_approve')->sole();
    expect($log->actor_id)->toBe($this->dung->id)
        ->and($log->entity_id)->toBe($entry->id)
        ->and($log->project_id)->toBe($this->project->id)
        ->and(ActivityLog::where('action', 'time.approve')->count())->toBe(0);
});

it('chọn nhiều dòng duyệt một lần', function () {
    $this->actingAs($this->admin);
    Livewire::test(CostsIndex::class)
        ->set('picked', [$this->e10->id, $this->e11->id])
        ->assertSee('Duyệt 2 dòng đã chọn')
        ->call('approvePicked')->assertSee('Đã duyệt 2 dòng giờ làm.');

    expect(TimeEntry::where('status', TimeEntryStatus::Approved)->count())->toBe(2);
});

it('trả lại bắt buộc lý do; dòng bị trả lại không còn tính vào 8 giờ của ngày', function () {
    $second = app(LogTime::class)->handle($this->em, $this->t10, '2026-12-09', 4);
    expect((float) $second->overtime_hours)->toBe(2.0);

    $this->actingAs($this->admin);
    Livewire::test(CostsIndex::class)
        ->call('openReject', $this->e10->id)->call('confirmReject')->assertHasErrors('rejectReason')
        ->set('rejectReason', 'Nhập nhầm ngày, việc này làm ngày 08/12')->call('confirmReject')->assertHasNoErrors()
        ->assertSee('Đã trả lại dòng giờ của Hoàng Em.');

    $e = $this->e10->fresh();
    expect($e->status)->toBe(TimeEntryStatus::Rejected)
        ->and($e->reject_reason)->toBe('Nhập nhầm ngày, việc này làm ngày 08/12')
        ->and((float) $second->fresh()->overtime_hours)->toBe(0.0)
        ->and(ActivityLog::where('action', 'time.reject')->count())->toBe(1);
});

it('chỉ dòng Chờ duyệt mới duyệt hoặc trả lại được; dòng đã duyệt giữ nguyên tiền', function () {
    $action = app(ReviewTimeEntries::class);
    $action->approve($this->admin, $this->e10);

    expect(fn () => $action->approve($this->admin, $this->e10->fresh()))->toThrow(ValidationException::class)
        ->and(fn () => $action->reject($this->admin, $this->e10->fresh(), 'Sai'))->toThrow(ValidationException::class)
        ->and($this->e10->fresh()->cost_amount)->toBe(1500000);
});

it('dòng chưa có đơn giá: không duyệt được (vẫn trả lại được); thêm đơn giá thì duyệt được', function () {
    $hai = User::factory()->create(['full_name' => 'Đặng Hải']);
    $this->project->members()->attach($hai, ['project_role' => ProjectRole::Member]);
    $task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $hai->id, 'status' => TaskStatus::Doing]);
    $entry = app(LogTime::class)->handle($hai, $task, '2026-12-10', 4);

    $this->actingAs($this->dung);
    Livewire::test(CostsIndex::class)->assertSee('Chưa có đơn giá')
        ->call('approveOne', $entry->id)->assertHasErrors('review');
    expect($entry->fresh()->status)->toBe(TimeEntryStatus::Submitted);

    EmployeeRate::factory()->create(['user_id' => $hai->id, 'hourly_rate' => 100000, 'effective_from' => '2026-12-01']);
    app(ReviewTimeEntries::class)->approve($this->dung, $entry->fresh());
    expect($entry->fresh()->status)->toBe(TimeEntryStatus::Approved)
        ->and($entry->fresh()->cost_amount)->toBe(400000);
});

it('quá trình đã đóng thì không duyệt, trả lại được', function () {
    $this->v11->update(['locked_at' => now(), 'status' => 'done']);

    expect(fn () => app(ReviewTimeEntries::class)->approve($this->admin, $this->e11->fresh()))->toThrow(ProcessLockedException::class);
});

it('lọc theo trạng thái', function () {
    app(ReviewTimeEntries::class)->approve($this->admin, $this->e10);
    $this->actingAs($this->admin);

    Livewire::test(CostsIndex::class)
        ->assertSee('Chờ duyệt (1)')->assertSee('Đã duyệt (1)')->assertSee('Tất cả (2)')
        ->assertSee('Việc v1.1')->assertDontSee('Việc v1.0')
        ->call('filterBy', 'da-duyet')->assertSee('Việc v1.0')->assertDontSee('Việc v1.1')
        ->call('filterBy', 'tat-ca')->assertSee('Việc v1.0')->assertSee('Việc v1.1');
});

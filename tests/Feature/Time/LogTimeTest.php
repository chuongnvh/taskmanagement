<?php

use App\Actions\Time\ChangeOwnTimeEntry;
use App\Actions\Time\LogTime;
use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Tasks\MyTasks;
use App\Models\EmployeeRate;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F-TSK-03 Số giờ đã làm (ở Việc của tôi). Hôm nay cố định: 11/12/2026 (Thứ Sáu) theo giờ Việt Nam.
| 10/12/2026 là Thứ Năm, 12/12/2026 là Thứ Bảy.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Lê Em']);
    $this->other = User::factory()->create();
    $this->project = Project::factory()->create(['code' => 'WEB']);
    foreach ([$this->dung, $this->em, $this->other] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);
    $this->task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id, 'title' => 'Kết nối API',
        'start_date' => '2026-12-01', 'due_date' => '2026-12-20', 'status' => TaskStatus::Doing, 'progress_pct' => 40]);
    EmployeeRate::factory()->create(['user_id' => $this->em->id, 'hourly_rate' => 250000, 'effective_from' => '2026-01-01']);
    $this->actingAs($this->em);
});

function myTasksFor(Task $task)
{
    return Livewire::withQueryParams(['viec' => $task->id])->test(MyTasks::class);
}

it('lưu cập nhật kèm giờ: thêm dòng giờ Chờ duyệt, gắn với dòng nhật ký tiến độ, tiền tính đúng', function () {
    myTasksFor($this->task)
        ->set('pct', 60)->set('note', 'Xong phần lấy phí.')
        ->set('workDate', '2026-12-10')->set('hours', '6')
        ->call('save')->assertHasNoErrors()
        ->assertSee('Đã lưu cập nhật tiến độ.')
        ->assertSee('Đã lưu 6 giờ ngày 10/12/2026, chờ duyệt.');

    $entry = TimeEntry::sole();
    expect($entry->status)->toBe(TimeEntryStatus::Submitted)
        ->and($entry->user_id)->toBe($this->em->id)
        ->and($entry->process_id)->toBe($this->v11->id)
        ->and($entry->project_id)->toBe($this->project->id)
        ->and($entry->progress_log_id)->toBe(TaskProgressLog::sole()->id)
        ->and($entry->cost_amount)->toBe(1500000)
        ->and($this->task->fresh()->progress_pct)->toBe(60);
});

it('chỉ nhập giờ, không đổi %: vẫn lưu được và không thêm dòng nhật ký tiến độ', function () {
    myTasksFor($this->task)
        ->set('workDate', '2026-12-10')->set('hours', '3,5')
        ->call('save')->assertHasNoErrors();

    expect(TimeEntry::sole()->hours)->toBe('3.50')
        ->and(TaskProgressLog::count())->toBe(0);
});

it('bỏ trống số giờ và không đổi gì thì vẫn báo "chưa có gì thay đổi"', function () {
    myTasksFor($this->task)->call('save')->assertHasErrors('pct');

    expect(TimeEntry::count())->toBe(0);
});

it('khi nhập hiện ngay loại ngày và cách tính, không hiện tiền', function () {
    myTasksFor($this->task)->set('workDate', '2026-12-10')->set('hours', '6')->call('save');

    myTasksFor($this->task)
        ->set('workDate', '2026-12-10')->set('hours', '3.5')
        ->assertSee('Thứ Năm 10/12/2026 · Ngày thường · ngày này bạn đã nhập 6 giờ → 2 giờ thường + 1,5 giờ làm thêm × 1,5')
        ->set('workDate', '2026-12-06')->set('hours', '3')
        ->assertSee('Chủ nhật 06/12/2026 · Cuối tuần / nghỉ bù → 3 giờ × 2')
        ->assertDontSee('1.500.000');
});

it('ngày tương lai, số giờ ngoài 0,25–24 hoặc sai bước 0,25 bị từ chối; không lưu nửa chừng phần tiến độ', function () {
    myTasksFor($this->task)
        ->set('pct', 60)->set('workDate', '2026-12-12')->set('hours', '2')
        ->call('save')->assertHasErrors('workDate');

    foreach (['0', '0.1', '24.25', '2.3', 'abc'] as $bad) {
        myTasksFor($this->task)->set('workDate', '2026-12-10')->set('hours', $bad)
            ->call('save')->assertHasErrors('hours');
    }

    expect(TimeEntry::count())->toBe(0)
        ->and(TaskProgressLog::count())->toBe(0)
        ->and($this->task->fresh()->progress_pct)->toBe(40);

    myTasksFor($this->task)->set('workDate', '2026-12-11')->set('hours', '24')->call('save')->assertHasNoErrors();
    expect(TimeEntry::count())->toBe(1);
});

it('việc chờ kiểm tra hoặc hoàn thành vẫn nhập giờ được (không sửa %)', function () {
    $this->task->update(['status' => TaskStatus::Review, 'progress_pct' => 100]);

    myTasksFor($this->task)
        ->assertSee('Lưu giờ làm')->assertDontSee('Lưu cập nhật')
        ->set('workDate', '2026-12-10')->set('hours', '2')->set('note', 'Sửa lỗi nhỏ')
        ->call('save')->assertHasNoErrors()
        ->assertSee('Đã lưu 2 giờ ngày 10/12/2026, chờ duyệt.');

    $this->task->update(['status' => TaskStatus::Done]);
    myTasksFor($this->task)->set('workDate', '2026-12-10')->set('hours', '1')->call('save')->assertHasNoErrors();

    expect(TimeEntry::count())->toBe(2)
        ->and(TimeEntry::first()->note)->toBe('Sửa lỗi nhỏ')
        ->and($this->task->fresh()->progress_pct)->toBe(100);
});

it('việc Hủy hoặc quá trình đã đóng thì không nhập giờ được', function () {
    $action = app(LogTime::class);

    $this->task->update(['status' => TaskStatus::Cancelled]);
    expect(fn () => $action->handle($this->em, $this->task, '2026-12-10', 2))->toThrow(ValidationException::class);

    $this->task->update(['status' => TaskStatus::Doing]);
    $this->v11->update(['locked_at' => now(), 'status' => 'done']);
    expect(fn () => $action->handle($this->em, $this->task->fresh(), '2026-12-10', 2))->toThrow(ProcessLockedException::class);

    myTasksFor($this->task)->assertDontSee('Số giờ đã làm');
    expect(TimeEntry::count())->toBe(0);
});

it('chỉ người được giao nhập giờ được, kể cả Quản lý và trưởng nhóm gửi thẳng cũng bị từ chối', function () {
    $action = app(LogTime::class);

    foreach ([$this->other, $this->dung, $this->admin] as $user) {
        expect(fn () => $action->handle($user, $this->task, '2026-12-10', 2))->toThrow(AuthorizationException::class);
    }
    expect(TimeEntry::count())->toBe(0);
});

it('danh sách Giờ đã nhập: sửa dòng chờ duyệt thì tính lại tiền; dòng bị trả lại sửa xong về Chờ duyệt', function () {
    $entry = app(LogTime::class)->handle($this->em, $this->task, '2026-12-10', 2);
    $entry->update(['status' => TimeEntryStatus::Rejected, 'reject_reason' => 'Sai ngày', 'reviewed_by' => $this->dung->id, 'reviewed_at' => now()]);

    myTasksFor($this->task)
        ->assertSee('Giờ đã nhập')->assertSee('Đã trả lại')->assertSee('Sai ngày')
        ->call('editEntry', $entry->id)->assertSet('eHours', '2')
        ->set('eDate', '2026-12-09')->set('eHours', '9')
        ->call('saveEntry')->assertHasNoErrors()
        ->assertSee('Đã sửa dòng giờ, chờ duyệt lại.');

    $entry->refresh();
    expect($entry->status)->toBe(TimeEntryStatus::Submitted)
        ->and($entry->reject_reason)->toBeNull()
        ->and($entry->work_date->toDateString())->toBe('2026-12-09')
        ->and((float) $entry->overtime_hours)->toBe(1.0)
        ->and($entry->cost_amount)->toBe(8 * 250000 + (int) (1 * 250000 * 1.5));
});

it('xóa dòng giờ phải bấm hai lần; xóa xong dòng còn lại trong ngày được tính lại', function () {
    $first = app(LogTime::class)->handle($this->em, $this->task, '2026-12-10', 6);
    $second = app(LogTime::class)->handle($this->em, $this->task, '2026-12-10', 4);
    expect((float) $second->overtime_hours)->toBe(2.0);

    $component = myTasksFor($this->task)->call('deleteEntry', $first->id)->assertSee('Bấm lần nữa để xóa');
    expect(TimeEntry::count())->toBe(2);

    $component->call('deleteEntry', $first->id)->assertSee('Đã xóa dòng giờ.');
    expect(TimeEntry::count())->toBe(1)
        ->and(TimeEntry::withTrashed()->count())->toBe(2)
        ->and((float) $second->fresh()->overtime_hours)->toBe(0.0);
});

it('dòng đã duyệt không sửa, không xóa được (không có nút; gửi thẳng cũng bị từ chối)', function () {
    $entry = app(LogTime::class)->handle($this->em, $this->task, '2026-12-10', 2);
    $entry->update(['status' => TimeEntryStatus::Approved, 'reviewed_by' => $this->dung->id, 'reviewed_at' => now()]);

    myTasksFor($this->task)->assertSee('Đã duyệt')->assertDontSee('Bấm lần nữa để xóa')
        ->call('editEntry', $entry->id)->assertSet('editingEntry', null);

    $action = app(ChangeOwnTimeEntry::class);
    expect(fn () => $action->update($this->em, $entry, '2026-12-10', 3, null))->toThrow(ValidationException::class)
        ->and(fn () => $action->delete($this->em, $entry))->toThrow(ValidationException::class)
        ->and($entry->fresh()->hours)->toBe('2.00');
});

it('người khác không sửa, xóa được dòng giờ của mình', function () {
    $entry = app(LogTime::class)->handle($this->em, $this->task, '2026-12-10', 2);
    $action = app(ChangeOwnTimeEntry::class);

    foreach ([$this->other, $this->admin] as $user) {
        expect(fn () => $action->delete($user, $entry))->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
    }
    expect(TimeEntry::count())->toBe(1);
});

<?php

use App\Actions\Tasks\ChangeTaskStatus;
use App\Enums\ProjectRole;
use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Processes\Board;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F-TSK-01 – chuyển trạng thái việc: Xác nhận hoàn thành, Trả lại, Hủy, Mở lại.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->cuong = User::factory()->pm()->create();
    $this->dung = User::factory()->pm()->create();
    $this->em = User::factory()->create();
    $this->project = Project::factory()->create(['code' => 'WEB']);
    foreach ([$this->cuong, $this->dung, $this->em] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id, 'start_date' => '2026-11-01']);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);
    $this->actingAs($this->dung);
});

function statusTask(Process $process, User $who, TaskStatus $status, int $pct, string $title = 'Việc thử'): Task
{
    return Task::factory()->create(['process_id' => $process->id, 'assignee_id' => $who->id, 'title' => $title,
        'start_date' => '2026-12-01', 'due_date' => '2026-12-04', 'status' => $status, 'progress_pct' => $pct,
        'completed_at' => $status === TaskStatus::Done ? now() : null]);
}

function statusBoard(Process $process)
{
    return Livewire::test(Board::class, ['project' => $process->project, 'process' => $process]);
}

it('Xác nhận hoàn thành: Chờ kiểm tra → Hoàn thành, ghi thời điểm và nhật ký', function () {
    $task = statusTask($this->v11, $this->em, TaskStatus::Review, 100);

    statusBoard($this->v11)->assertSee('Xác nhận hoàn thành')
        ->call('confirmTask', $task->id)->assertSee('Đã xác nhận hoàn thành');

    $task->refresh();
    $log = TaskProgressLog::sole();
    expect($task->status)->toBe(TaskStatus::Done)
        ->and($task->completed_at)->not->toBeNull()
        ->and($log->action)->toBe(TaskLogAction::Confirm)
        ->and($log->status_before)->toBe(TaskStatus::Review)
        ->and($log->status_after)->toBe(TaskStatus::Done)
        ->and($log->user_id)->toBe($this->dung->id);
});

it('chỉ xác nhận được việc đang chờ kiểm tra (100% mà chưa báo hoàn thành thì không tự thành Hoàn thành)', function () {
    $task = statusTask($this->v11, $this->em, TaskStatus::Doing, 100);

    expect(fn () => app(ChangeTaskStatus::class)->confirm($this->dung, $task))->toThrow(ValidationException::class);
    expect($task->fresh()->status)->toBe(TaskStatus::Doing);
});

it('Trả lại: bắt buộc lý do; thành Lỗi, sửa lại, % giữ nguyên, lý do ghi vào nhật ký', function () {
    $task = statusTask($this->v11, $this->em, TaskStatus::Review, 100);

    statusBoard($this->v11)->call('startAction', $task->id, 'return')
        ->assertSee('Lý do trả lại')
        ->call('submitAction')->assertHasErrors(['actionReason' => 'required']);
    expect(fn () => app(ChangeTaskStatus::class)->returnTask($this->dung, $task, '  '))->toThrow(ValidationException::class);
    expect($task->fresh()->status)->toBe(TaskStatus::Review)->and(TaskProgressLog::count())->toBe(0);

    statusBoard($this->v11)->call('startAction', $task->id, 'return')
        ->set('actionReason', 'Nút thanh toán lỗi trên điện thoại.')
        ->call('submitAction')->assertHasNoErrors();

    $task->refresh();
    expect($task->status)->toBe(TaskStatus::Rework)
        ->and($task->progress_pct)->toBe(100)
        ->and(TaskProgressLog::sole()->note)->toBe('Nút thanh toán lỗi trên điện thoại.');
});

it('Hủy: bắt buộc lý do, không hủy được việc Hoàn thành; việc Hủy không tính vào tiến độ quá trình', function () {
    statusTask($this->v11, $this->em, TaskStatus::Done, 100, 'Việc xong');
    $doing = statusTask($this->v11, $this->em, TaskStatus::Doing, 0, 'Việc bỏ');
    expect($this->v11->progress())->toBe(50);

    expect(fn () => app(ChangeTaskStatus::class)->cancel($this->dung, $doing, ''))->toThrow(ValidationException::class);
    app(ChangeTaskStatus::class)->cancel($this->dung, $doing, 'Khách bỏ yêu cầu.');

    expect($doing->fresh()->status)->toBe(TaskStatus::Cancelled)
        ->and($this->v11->progress())->toBe(100);

    $done = Task::where('title', 'Việc xong')->sole();
    expect(fn () => app(ChangeTaskStatus::class)->cancel($this->dung, $done, 'Lý do'))->toThrow(ValidationException::class);
});

it('Mở lại: Hoàn thành → Lỗi, sửa lại và xóa thời điểm hoàn thành; Hủy → theo % hiện tại; bắt buộc lý do', function () {
    $done = statusTask($this->v11, $this->em, TaskStatus::Done, 100);
    $c0 = statusTask($this->v11, $this->em, TaskStatus::Cancelled, 0);
    $c50 = statusTask($this->v11, $this->em, TaskStatus::Cancelled, 50);
    $c100 = statusTask($this->v11, $this->em, TaskStatus::Cancelled, 100);
    $action = app(ChangeTaskStatus::class);

    expect(fn () => $action->reopen($this->dung, $done, ''))->toThrow(ValidationException::class);

    statusBoard($this->v11)->call('startAction', $done->id, 'reopen')->set('actionReason', 'Khách báo lỗi.')->call('submitAction')->assertHasNoErrors();
    $action->reopen($this->dung, $c0, 'Làm lại');
    $action->reopen($this->dung, $c50, 'Làm lại');
    $action->reopen($this->dung, $c100, 'Làm lại');

    expect($done->fresh()->status)->toBe(TaskStatus::Rework)
        ->and($done->fresh()->completed_at)->toBeNull()
        ->and($c0->fresh()->status)->toBe(TaskStatus::Todo)
        ->and($c50->fresh()->status)->toBe(TaskStatus::Doing)
        ->and($c100->fresh()->status)->toBe(TaskStatus::Review)
        ->and(TaskProgressLog::where('action', 'reopen')->count())->toBe(4);
});

it('Nhân viên và trưởng nhóm quá trình khác không chuyển trạng thái được, kể cả gửi thẳng', function () {
    $task = statusTask($this->v11, $this->em, TaskStatus::Review, 100);
    $action = app(ChangeTaskStatus::class);

    foreach ([$this->em, $this->cuong] as $user) {
        $this->actingAs($user);
        statusBoard($this->v11)->assertDontSee('Xác nhận hoàn thành')->call('confirmTask', $task->id)->assertForbidden();
        statusBoard($this->v11)->call('startAction', $task->id, 'return')->assertForbidden();

        expect(fn () => $action->confirm($user, $task))->toThrow(AuthorizationException::class)
            ->and(fn () => $action->returnTask($user, $task, 'x'))->toThrow(AuthorizationException::class)
            ->and(fn () => $action->cancel($user, $task, 'x'))->toThrow(AuthorizationException::class);
    }

    $this->actingAs($this->admin);
    statusBoard($this->v11)->call('confirmTask', $task->id);
    expect($task->fresh()->status)->toBe(TaskStatus::Done);
});

it('quá trình đã đóng thì không chuyển trạng thái được', function () {
    $task = statusTask($this->v11, $this->em, TaskStatus::Done, 100);
    $this->v11->update(['locked_at' => now(), 'status' => 'done']);

    statusBoard($this->v11)->assertDontSee('Mở lại')->call('startAction', $task->id, 'reopen')->assertForbidden();
    expect(fn () => app(ChangeTaskStatus::class)->reopen($this->admin, $task->fresh(), 'x'))->toThrow(ProcessLockedException::class);
    expect($task->fresh()->status)->toBe(TaskStatus::Done);
});

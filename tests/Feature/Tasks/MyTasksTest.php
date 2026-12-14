<?php

use App\Actions\Tasks\ChangeTaskStatus;
use App\Actions\Tasks\UpdateTaskProgress;
use App\Enums\ProjectRole;
use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Processes\Board;
use App\Livewire\Tasks\MyTasks;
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
| F-TSK-02 Việc của tôi: danh sách chia nhóm, cập nhật %, ghi chú, báo vướng mắc, báo hoàn thành.
| Hôm nay cố định: 08/12/2026 (Thứ Ba) theo giờ Việt Nam.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Lê Em']);
    $this->other = User::factory()->create();
    $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    foreach ([$this->dung, $this->em, $this->other] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);
    $this->actingAs($this->em);
});

function myTask(Process $process, User $who, string $title, TaskStatus $status = TaskStatus::Todo, int $pct = 0, string $due = '2026-12-20'): Task
{
    return Task::factory()->create(['process_id' => $process->id, 'assignee_id' => $who->id, 'title' => $title,
        'start_date' => '2026-12-01', 'due_date' => $due, 'status' => $status, 'progress_pct' => $pct, 'needs_help' => false]);
}

it('chia việc của mình thành nhóm theo đúng thứ tự; không hiện việc Hủy và việc của người khác', function () {
    myTask($this->v11, $this->em, 'Việc hoàn thành', TaskStatus::Done, 100);
    myTask($this->v11, $this->em, 'Việc chờ kiểm tra', TaskStatus::Review, 100, '2026-12-01');
    myTask($this->v11, $this->em, 'Việc chưa làm', TaskStatus::Todo, 0, '2026-12-25');
    myTask($this->v11, $this->em, 'Việc đang làm', TaskStatus::Doing, 40, '2026-12-25');
    myTask($this->v11, $this->em, 'Việc sắp hạn', TaskStatus::Doing, 40, '2026-12-11');
    myTask($this->v11, $this->em, 'Việc trễ', TaskStatus::Todo, 0, '2026-12-07');
    myTask($this->v11, $this->em, 'Việc bị trả lại', TaskStatus::Rework, 100, '2026-12-01');
    myTask($this->v11, $this->em, 'Việc đã hủy', TaskStatus::Cancelled, 0);
    myTask($this->v11, $this->other, 'Việc của người khác');

    $component = Livewire::test(MyTasks::class);
    $groups = $component->instance()->groups;

    expect(collect($groups)->map(fn ($items) => $items->pluck('title')->all())->all())->toBe([
        'rework' => ['Việc bị trả lại'],
        'overdue' => ['Việc trễ'],
        'soon' => ['Việc sắp hạn'],
        'doing' => ['Việc đang làm'],
        'todo' => ['Việc chưa làm'],
        'review' => ['Việc chờ kiểm tra'],
        'done' => ['Việc hoàn thành'],
    ]);

    $this->get(route('my-tasks'))->assertOk()
        ->assertSee('7 việc được giao')
        ->assertSeeInOrder(['Lỗi, sửa lại (1)', 'Trễ hạn (1)', 'Sắp đến hạn (1)', 'Đang làm (1)', 'Chưa làm (1)', 'Đã làm, chờ kiểm tra (1)', 'Hoàn thành (1)'])
        ->assertDontSee('Việc đã hủy')
        ->assertDontSee('Việc của người khác');
});

it('Khách không vào được Việc của tôi', function () {
    $guest = User::factory()->guest()->create();

    $this->actingAs($guest)->get(route('my-tasks'))->assertForbidden();
});

it('cập nhật %: 0% là Chưa làm, 1–99% là Đang làm; mỗi lần lưu thêm một dòng nhật ký', function () {
    $task = myTask($this->v11, $this->em, 'Làm trang chủ');

    Livewire::test(MyTasks::class)->call('select', $task->id)
        ->set('pct', 40)->set('note', 'Xong phần đầu trang.')
        ->call('save')->assertHasNoErrors()->assertSee('Đã lưu cập nhật tiến độ.');

    $task->refresh();
    $log = TaskProgressLog::sole();
    expect($task->progress_pct)->toBe(40)
        ->and($task->status)->toBe(TaskStatus::Doing)
        ->and($log->action)->toBe(TaskLogAction::Progress)
        ->and([$log->pct_before, $log->pct_after])->toBe([0, 40])
        ->and($log->note)->toBe('Xong phần đầu trang.')
        ->and($log->user_id)->toBe($this->em->id);

    Livewire::test(MyTasks::class)->call('select', $task->id)->set('pct', 0)->set('note', 'Làm lại từ đầu.')->call('save');
    expect($task->fresh()->status)->toBe(TaskStatus::Todo)->and(TaskProgressLog::count())->toBe(2);
});

it('giảm % thì bắt buộc ghi chú; % phải từ 0 đến 100, bước 5', function () {
    $task = myTask($this->v11, $this->em, 'Làm trang chủ', TaskStatus::Doing, 50);

    Livewire::test(MyTasks::class)->call('select', $task->id)
        ->set('pct', 30)->call('save')->assertHasErrors('note');
    expect($task->fresh()->progress_pct)->toBe(50)->and(TaskProgressLog::count())->toBe(0);

    $action = app(UpdateTaskProgress::class);
    expect(fn () => $action->handle($this->em, $task, 33, 'x', false))->toThrow(ValidationException::class)
        ->and(fn () => $action->handle($this->em, $task, 105, 'x', false))->toThrow(ValidationException::class);

    Livewire::test(MyTasks::class)->call('select', $task->id)
        ->set('pct', 30)->set('note', 'Phần cũ làm sai yêu cầu.')->call('save')->assertHasNoErrors();
    expect($task->fresh()->progress_pct)->toBe(30);
});

it('lưu mà không đổi gì thì báo lỗi, không ghi nhật ký', function () {
    $task = myTask($this->v11, $this->em, 'Làm trang chủ', TaskStatus::Doing, 50);

    Livewire::test(MyTasks::class)->call('select', $task->id)->call('save')->assertHasErrors('pct');
    expect(TaskProgressLog::count())->toBe(0);
});

it('lên 100% là Báo hoàn thành: việc thành Đã làm, chờ kiểm tra, không tự thành Hoàn thành; sau đó không cập nhật được nữa', function () {
    $task = myTask($this->v11, $this->em, 'Làm trang chủ', TaskStatus::Doing, 80);

    Livewire::test(MyTasks::class)->call('select', $task->id)
        ->set('pct', 100)->call('save')->assertHasNoErrors()
        ->assertSee('Đã báo hoàn thành')
        ->assertDontSee('Lưu cập nhật');

    $task->refresh();
    expect($task->status)->toBe(TaskStatus::Review)
        ->and(TaskProgressLog::sole()->action)->toBe(TaskLogAction::Submit);

    expect(fn () => app(UpdateTaskProgress::class)->handle($this->em, $task, 90, 'x', false))->toThrow(ValidationException::class);
});

it('việc Lỗi, sửa lại: hiện lý do trả lại; hạ xuống 60% vẫn là Lỗi, sửa lại; báo hoàn thành lại thì về chờ kiểm tra', function () {
    $task = myTask($this->v11, $this->em, 'Trang thanh toán', TaskStatus::Review, 100);
    app(ChangeTaskStatus::class)->returnTask($this->dung, $task, 'Nút thanh toán lỗi trên điện thoại.');

    $this->get(route('my-tasks', ['viec' => $task->id]))->assertOk()
        ->assertSee('Lý do trả lại')->assertSee('Nút thanh toán lỗi trên điện thoại.');

    Livewire::withQueryParams(['viec' => $task->id])->test(MyTasks::class)
        ->set('pct', 60)->set('note', 'Đang sửa nút thanh toán.')->call('save')->assertHasNoErrors();
    expect($task->fresh()->status)->toBe(TaskStatus::Rework)->and($task->fresh()->progress_pct)->toBe(60);

    Livewire::withQueryParams(['viec' => $task->id])->test(MyTasks::class)->set('pct', 100)->call('save');
    expect($task->fresh()->status)->toBe(TaskStatus::Review);
});

it('báo vướng mắc: lưu vào việc và hiện ngay trên Bảng phân công việc của trưởng nhóm', function () {
    $task = myTask($this->v11, $this->em, 'Kết nối cổng thanh toán', TaskStatus::Doing, 30);

    Livewire::test(MyTasks::class)->call('select', $task->id)
        ->set('needsHelp', true)->set('note', 'Chưa có tài khoản thử của cổng thanh toán.')->call('save')->assertHasNoErrors();

    expect($task->fresh()->needs_help)->toBeTrue()->and(TaskProgressLog::sole()->needs_help)->toBeTrue();

    $this->actingAs($this->dung);
    Livewire::test(Board::class, ['project' => $this->project, 'process' => $this->v11])
        ->assertSee('Đang báo vướng mắc');
});

it('cờ vướng mắc tự tắt khi báo hoàn thành, kể cả khi vẫn để dấu', function () {
    $task = myTask($this->v11, $this->em, 'Kết nối cổng thanh toán', TaskStatus::Doing, 80);
    $task->update(['needs_help' => true]);

    Livewire::test(MyTasks::class)->call('select', $task->id)
        ->assertSet('needsHelp', true)
        ->set('pct', 100)->call('save')->assertHasNoErrors();

    $task->refresh();
    expect($task->status)->toBe(TaskStatus::Review)
        ->and($task->needs_help)->toBeFalse()
        ->and(TaskProgressLog::sole()->needs_help)->toBeFalse();
});

it('cờ vướng mắc tự tắt khi xác nhận hoàn thành hoặc hủy; trả lại và mở lại thì giữ nguyên', function () {
    $status = app(ChangeTaskStatus::class);

    $done = myTask($this->v11, $this->em, 'Việc được xác nhận', TaskStatus::Review, 100);
    $done->update(['needs_help' => true]);
    $status->confirm($this->dung, $done);
    expect($done->fresh()->needs_help)->toBeFalse()
        ->and(TaskProgressLog::where('task_id', $done->id)->sole()->needs_help)->toBeFalse();

    $cancelled = myTask($this->v11, $this->em, 'Việc bị hủy', TaskStatus::Doing, 40);
    $cancelled->update(['needs_help' => true]);
    $status->cancel($this->dung, $cancelled, 'Khách bỏ yêu cầu này.');
    expect($cancelled->fresh()->needs_help)->toBeFalse();

    $returned = myTask($this->v11, $this->em, 'Việc bị trả lại', TaskStatus::Review, 100);
    $returned->update(['needs_help' => true]);
    $status->returnTask($this->dung, $returned, 'Còn lỗi.');
    expect($returned->fresh()->needs_help)->toBeTrue();
});

it('chỉ người được giao cập nhật được, kể cả Quản lý và trưởng nhóm gửi thẳng cũng bị từ chối', function () {
    $task = myTask($this->v11, $this->em, 'Làm trang chủ');
    $action = app(UpdateTaskProgress::class);

    foreach ([$this->other, $this->dung, $this->admin] as $user) {
        expect(fn () => $action->handle($user, $task, 50, null, false))->toThrow(AuthorizationException::class);
    }

    // Người khác chọn việc không phải của mình: không mở được khung cập nhật.
    $this->actingAs($this->other);
    Livewire::test(MyTasks::class)->call('select', $task->id)->assertSet('selected', null)
        ->call('save')->assertNotFound();
    expect($task->fresh()->progress_pct)->toBe(0);
});

it('quá trình đã đóng: chỉ xem, không cập nhật được', function () {
    $task = myTask($this->v11, $this->em, 'Làm trang chủ', TaskStatus::Doing, 30);
    $this->v11->update(['locked_at' => now(), 'status' => 'done']);

    $this->get(route('my-tasks', ['viec' => $task->id]))->assertOk()
        ->assertSee('đã đóng')->assertDontSee('Lưu cập nhật');
    expect(fn () => app(UpdateTaskProgress::class)->handle($this->em, $task->fresh(), 50, null, false))->toThrow(ProcessLockedException::class);
});

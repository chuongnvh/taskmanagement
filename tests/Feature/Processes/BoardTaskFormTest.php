<?php

use App\Actions\Tasks\DeleteTask;
use App\Actions\Tasks\SaveTask;
use App\Enums\ProjectRole;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Processes\Board;
use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

/*
| F-TSK-01 Bảng phân công việc – thêm, sửa, xóa việc và trọng số.
| Hôm nay: Thứ Ba 08/12/2026. Trưởng nhóm v1.1 là Dung; Cường là trưởng nhóm v1.0.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->cuong = User::factory()->pm()->create();
    $this->dung = User::factory()->pm()->create();
    $this->em = User::factory()->create(['full_name' => 'Trần Văn Em']);
    $this->project = Project::factory()->create(['code' => 'WEB']);
    foreach ([$this->cuong, $this->dung, $this->em] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id, 'start_date' => '2026-11-01']);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);
    $this->actingAs($this->dung);
});

function board(Process $process)
{
    return Livewire::test(Board::class, ['project' => $process->project, 'process' => $process]);
}

describe('thêm việc', function () {
    it('trưởng nhóm của quá trình thêm được: Chưa làm, 0%, trọng số tự tính bỏ cuối tuần', function () {
        board($this->v11)
            ->assertSee('Thêm công việc')
            ->call('openAdd')
            ->assertSet('fStart', '2026-12-08')
            ->set('fTitle', 'Viết tài liệu hướng dẫn')
            ->set('fAssignee', (string) $this->em->id)
            ->set('fDue', '2026-12-15')
            ->set('fPriority', 'high')
            ->set('fDescription', 'Có ảnh chụp màn hình.')
            ->call('saveTask')
            ->assertHasNoErrors()
            ->assertSet('formMode', null)
            ->assertSee('Đã thêm công việc');

        $task = Task::sole();
        expect($task->process_id)->toBe($this->v11->id)
            ->and($task->status)->toBe(TaskStatus::Todo)
            ->and($task->progress_pct)->toBe(0)
            ->and($task->priority)->toBe(TaskPriority::High)
            ->and($task->planned_days)->toBe(6) // 08/12 (T3) → 15/12 (T3): bỏ Thứ Bảy, Chủ nhật
            ->and($task->weight())->toBe(6.0)
            ->and($task->created_by)->toBe($this->dung->id);
    });

    it('thiếu tên, người làm, hạn chót, hoặc hạn trước ngày bắt đầu thì không lưu', function () {
        board($this->v11)->call('openAdd')->set('fStart', '2026-12-10')->set('fDue', '2026-12-09')->call('saveTask')
            ->assertHasErrors(['fTitle' => 'required', 'fAssignee' => 'required', 'fDue' => 'after_or_equal']);
        expect(Task::count())->toBe(0);
    });

    it('người làm phải là thành viên Nhân viên của dự án; yêu cầu phải thuộc quá trình này', function () {
        $viewer = User::factory()->create();
        $this->project->members()->attach($viewer, ['project_role' => ProjectRole::View]);
        $otherReq = Requirement::create(['process_id' => $this->v10->id, 'seq' => 1, 'kind' => 'add', 'title' => 'Của v1.0']);

        board($this->v11)->call('openAdd')
            ->set('fTitle', 'Việc')->set('fDue', '2026-12-10')
            ->set('fAssignee', (string) $viewer->id)
            ->set('fRequirement', (string) $otherReq->id)
            ->call('saveTask')
            ->assertHasErrors(['fAssignee' => 'in', 'fRequirement' => 'in']);
    });

    it('hạn chót sau ngày kết thúc quá trình thì cảnh báo nhưng vẫn lưu được', function () {
        board($this->v11)->call('openAdd')
            ->set('fTitle', 'Việc dài')->set('fAssignee', (string) $this->em->id)->set('fDue', '2027-01-08')
            ->assertSee('Hạn chót sau ngày kết thúc dự kiến của quá trình v1.1')
            ->call('saveTask')->assertHasNoErrors();
        expect(Task::count())->toBe(1);
    });
});

describe('sửa việc và trọng số', function () {
    beforeEach(function () {
        $this->task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id, 'title' => 'Kết nối API',
            'start_date' => '2026-12-07', 'due_date' => '2026-12-11', 'progress_pct' => 40, 'status' => TaskStatus::Doing]);
    });

    it('sửa thông tin, không đổi % và trạng thái; biểu mẫu hiện tiến độ hiện tại', function () {
        board($this->v11)->call('openEdit', $this->task->id)
            ->assertSet('fTitle', 'Kết nối API')
            ->assertSee('Tiến độ hiện tại')
            ->set('fTitle', 'Kết nối API đơn vị giao hàng')
            ->set('fDue', '2026-12-14')
            ->call('saveTask')->assertHasNoErrors();

        $task = $this->task->fresh();
        expect($task->title)->toBe('Kết nối API đơn vị giao hàng')
            ->and($task->planned_days)->toBe(6)
            ->and($task->progress_pct)->toBe(40)
            ->and($task->status)->toBe(TaskStatus::Doing);
    });

    it('trọng số sửa tay được dùng thay số ngày; đổi ngày không tính lại; để trống thì quay về tự tính', function () {
        board($this->v11)->call('openEdit', $this->task->id)->set('fWeight', '2,5')->call('saveTask')->assertHasNoErrors();
        expect($this->task->fresh()->weight())->toBe(2.5);

        board($this->v11)->call('openEdit', $this->task->id)->assertSet('fWeight', '2.5')->set('fDue', '2026-12-18')->call('saveTask');
        expect($this->task->fresh()->weight())->toBe(2.5)->and($this->task->fresh()->planned_days)->toBe(10);

        board($this->v11)->call('openEdit', $this->task->id)->set('fWeight', '')->call('saveTask');
        expect($this->task->fresh()->weight())->toBe(10.0);

        board($this->v11)->call('openEdit', $this->task->id)->set('fWeight', '0')->call('saveTask')->assertHasErrors(['fWeight' => 'min']);
    });

    it('xóa việc phải bấm hai lần; xóa mềm và có nhật ký', function () {
        $board = board($this->v11)->call('openEdit', $this->task->id)
            ->call('deleteTask')
            ->assertSee('Bấm lần nữa để xóa hẳn');
        expect(Task::count())->toBe(1);

        $board->call('deleteTask')->assertSee('Đã xóa công việc');
        expect(Task::count())->toBe(0)
            ->and(Task::withTrashed()->find($this->task->id)->trashed())->toBeTrue()
            ->and(ActivityLog::where('action', 'task.delete')->sole()->data['title'])->toBe('Kết nối API');
    });
});

describe('quyền', function () {
    it('Nhân viên và trưởng nhóm quá trình khác chỉ xem, kể cả gửi thẳng', function () {
        $task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id]);

        foreach ([$this->em, $this->cuong] as $user) {
            $this->actingAs($user);
            board($this->v11)->assertDontSee('Thêm công việc')->assertDontSee('Chỉnh sửa:')
                ->call('openAdd')->assertForbidden();
            board($this->v11)->call('openEdit', $task->id)->assertForbidden();

            $data = ['title' => 'X', 'assignee_id' => $this->em->id, 'start_date' => '2026-12-08', 'due_date' => '2026-12-09',
                'priority' => 'normal', 'description' => null, 'requirement_id' => null, 'weight_override' => null];
            expect(fn () => app(SaveTask::class)->handle($user, $this->v11, null, $data))->toThrow(AuthorizationException::class)
                ->and(fn () => app(DeleteTask::class)->handle($user, $task))->toThrow(AuthorizationException::class);
        }

        // Cường quản trị được v1.0 của mình.
        $this->actingAs($this->cuong);
        board($this->v10)->assertSee('Thêm công việc');
    });

    it('Quản lý thao tác được mọi quá trình', function () {
        $this->actingAs($this->admin);
        board($this->v11)->assertSee('Thêm công việc')->call('openAdd')->assertSet('formMode', 'add');
    });

    it('quá trình đã đóng: không có nút, mọi thao tác bị từ chối', function () {
        $task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id]);
        $this->v11->update(['locked_at' => now(), 'status' => 'done']);
        $this->actingAs($this->admin);

        board($this->v11)->assertDontSee('Thêm công việc')->call('openAdd')->assertForbidden();
        expect(fn () => app(DeleteTask::class)->handle($this->admin, $task->fresh()))->toThrow(ProcessLockedException::class);
        expect(Task::count())->toBe(1);
    });
});

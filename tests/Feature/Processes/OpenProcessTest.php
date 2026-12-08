<?php

use App\Actions\Processes\OpenProcess;
use App\Enums\ChangeLevel;
use App\Enums\ProcessStatus;
use App\Enums\ProjectRole;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Livewire\Processes\Create;
use App\Livewire\Projects\Form;
use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\ProcessCode;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| F-PRJ-03 Mở quá trình mới.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn Quản Lý']);
    $this->cuong = User::factory()->pm()->create(['full_name' => 'Lê Minh Cường']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Thu Dung']);
    $this->em = User::factory()->create(['full_name' => 'Trần Văn Em']);
    $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    $this->project->members()->attach($this->em, ['project_role' => ProjectRole::Member]);
    $this->actingAs($this->admin);
});

/** Biểu mẫu đã điền đủ phần bắt buộc. */
function filledForm(Project $project, User $lead): Testable
{
    return Livewire::test(Create::class, ['project' => $project])
        ->set('name', 'Xây dựng website')
        ->set('startDate', '2026-12-07')
        ->set('endDate', '2027-01-29')
        ->set('leadId', (string) $lead->id);
}

describe('gợi ý mã quá trình', function () {
    it('quá trình đầu là v1.0; mức Lớn tăng số đầu, các mức khác tăng số sau; bỏ qua mã đã có', function () {
        expect(ProcessCode::suggest(null, ChangeLevel::Minor))->toBe('v1.0')
            ->and(ProcessCode::suggest('v1.3', ChangeLevel::Major))->toBe('v2.0')
            ->and(ProcessCode::suggest('v1.0', ChangeLevel::Minor))->toBe('v1.1')
            ->and(ProcessCode::suggest('v1.0', ChangeLevel::Hotfix))->toBe('v1.1')
            ->and(ProcessCode::suggest('v1.0', ChangeLevel::Other))->toBe('v1.1')
            ->and(ProcessCode::suggest('v1.0', ChangeLevel::Minor, ['v1.0', 'v1.1']))->toBe('v1.2')
            ->and(ProcessCode::suggest('Bản thử', ChangeLevel::Minor))->toBe('');
    });

    it('biểu mẫu điền sẵn mã gợi ý và đổi theo mức thay đổi, trừ khi Quản lý đã tự sửa', function () {
        Process::factory()->closed()->create(['project_id' => $this->project->id, 'code' => 'v1.3', 'lead_id' => $this->cuong->id]);

        Livewire::test(Create::class, ['project' => $this->project])
            ->assertSet('code', 'v1.4')
            ->set('changeLevel', 'major')->assertSet('code', 'v2.0')
            ->set('code', 'v1.5-beta')
            ->set('changeLevel', 'minor')->assertSet('code', 'v1.5-beta');
    });

    it('chặn mã trùng trong dự án và mã sai dạng', function () {
        Process::factory()->closed()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id]);

        filledForm($this->project, $this->cuong)->set('code', 'v1.0')->call('save')->assertHasErrors(['code' => 'unique']);
        filledForm($this->project, $this->cuong)->set('code', 'new')->call('save')->assertHasErrors('code');
        filledForm($this->project, $this->cuong)->set('code', 'v 1/1')->call('save')->assertHasErrors('code');
        expect($this->project->processes()->count())->toBe(1);
    });
});

describe('quyền', function () {
    it('chỉ Quản lý mở được trang, kể cả gõ thẳng đường dẫn', function () {
        $this->get('/projects/WEB/processes/new')->assertOk()->assertSee('Mở quá trình mới cho Ra mắt website');

        $this->project->members()->attach($this->cuong, ['project_role' => ProjectRole::Member]);
        $this->actingAs($this->cuong)->get('/projects/WEB/processes/new')->assertForbidden();
        $this->actingAs($this->em)->get('/projects/WEB/processes/new')->assertForbidden();
        Livewire::test(Create::class, ['project' => $this->project])->assertForbidden();
    });

    it('gửi thẳng tới lớp xử lý mà không phải Quản lý thì bị từ chối', function () {
        app(OpenProcess::class)->handle($this->cuong, $this->project, [
            'code' => 'v1.0', 'name' => 'X', 'type' => 'build', 'type_other' => null, 'change_level' => 'minor',
            'change_level_other' => null, 'source' => 'customer', 'source_other' => null, 'reason' => null,
            'lead_id' => $this->cuong->id, 'start_date' => '2026-12-07', 'planned_end_date' => '2026-12-31',
        ]);
    })->throws(AuthorizationException::class);

    it('nút Mở quá trình mới ở Lịch sử dự án chỉ Quản lý thấy', function () {
        Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id]);

        $this->get('/projects/WEB')->assertSee(route('processes.create', $this->project));
        $this->actingAs($this->em)->get('/projects/WEB')->assertDontSee(route('processes.create', $this->project));
    });
});

describe('trưởng nhóm', function () {
    it('không mở được khi thiếu trưởng nhóm', function () {
        filledForm($this->project, $this->cuong)->set('leadId', '')->call('save')
            ->assertHasErrors(['leadId' => 'required'])
            ->assertSee('Hãy chọn trưởng nhóm cho quá trình.');

        expect(Process::count())->toBe(0);
    });

    it('danh sách chỉ có Trưởng nhóm và Quản lý đang hoạt động; gửi thẳng mã Nhân viên, Khách bị từ chối', function () {
        $guest = User::factory()->guest()->create(['full_name' => 'Khách Hàng A']);
        $locked = User::factory()->pm()->locked()->create(['full_name' => 'Trưởng Nhóm Đã Khóa']);

        Livewire::test(Create::class, ['project' => $this->project])
            ->assertSeeHtml('value="'.$this->cuong->id.'"')
            ->assertSeeHtml('value="'.$this->admin->id.'"')
            ->assertDontSee('Khách Hàng A')
            ->assertDontSee('Trưởng Nhóm Đã Khóa');

        foreach ([$this->em, $guest, $locked] as $user) {
            filledForm($this->project, $this->cuong)->set('leadId', (string) $user->id)->call('save')->assertHasErrors(['leadId' => 'in']);
        }
        expect(Process::count())->toBe(0);
    });

    it('mặc định chọn trưởng nhóm của quá trình trước nếu còn hợp lệ', function () {
        Process::factory()->closed()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id]);
        Livewire::test(Create::class, ['project' => $this->project])->assertSet('leadId', (string) $this->cuong->id);

        $this->cuong->update(['status' => 'locked']);
        Livewire::test(Create::class, ['project' => $this->project])->assertSet('leadId', '');
    });

    it('trưởng nhóm chưa có trong dự án được thêm với quyền Nhân viên; đang Chỉ xem thì nâng lên', function () {
        filledForm($this->project, $this->cuong)->call('save')->assertHasNoErrors();
        expect($this->project->members()->whereKey($this->cuong->id)->first()->pivot->project_role)->toBe(ProjectRole::Member);

        $other = Project::factory()->create(['code' => 'APP']);
        $other->members()->attach($this->dung, ['project_role' => ProjectRole::View]);
        filledForm($other, $this->dung)->call('save')->assertHasNoErrors();
        expect($other->members()->whereKey($this->dung->id)->first()->pivot->project_role)->toBe(ProjectRole::Member);
    });
});

describe('mở quá trình', function () {
    it('tạo quá trình Đang làm với yêu cầu, việc, nhật ký; xong về Lịch sử dự án chọn sẵn quá trình mới', function () {
        filledForm($this->project, $this->cuong)
            ->set('reason', 'Ra mắt bản đầu tiên.')
            ->call('addRequirement')
            ->set('requirements.0.title', 'Trang giới thiệu công ty')
            ->set('requirements.0.note', 'Có bản đồ.')
            ->call('addTask', 0)
            ->set('requirements.0.tasks.0.title', 'Thiết kế trang giới thiệu')
            ->set('requirements.0.tasks.0.assignee', (string) $this->em->id)
            ->set('requirements.0.tasks.0.due', '2026-12-11')
            ->set('requirements.0.tasks.0.priority', 'high')
            ->call('addRequirement')
            ->set('requirements.1.kind', 'edit')
            ->set('requirements.1.title', 'Sửa chân trang')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('projects.show', ['project' => $this->project, 'v' => 'v1.0']));

        $process = Process::sole();
        expect($process->code)->toBe('v1.0')
            ->and($process->status)->toBe(ProcessStatus::Doing)
            ->and($process->lead_id)->toBe($this->cuong->id)
            ->and($process->created_by)->toBe($this->admin->id)
            ->and($process->reason)->toBe('Ra mắt bản đầu tiên.')
            ->and($process->requirements->pluck('title', 'seq')->all())->toBe([1 => 'Trang giới thiệu công ty', 2 => 'Sửa chân trang']);

        $task = Task::sole();
        expect($task->requirement_id)->toBe($process->requirements->first()->id)
            ->and($task->assignee_id)->toBe($this->em->id)
            ->and($task->priority)->toBe(TaskPriority::High)
            ->and($task->status)->toBe(TaskStatus::Todo)
            ->and($task->start_date->toDateString())->toBe('2026-12-07')
            ->and($task->planned_days)->toBe(5);

        $log = ActivityLog::where('action', 'process.open')->sole();
        expect($log->project_id)->toBe($this->project->id)
            ->and($log->data['tasks'])->toBe(1);

        $this->get(route('projects.show', ['project' => $this->project, 'v' => 'v1.0']))->assertSee('Trang giới thiệu công ty');
    });

    it('không bắt buộc có yêu cầu và việc; dòng việc đã thêm phải đủ tên, người làm, hạn chót', function () {
        filledForm($this->project, $this->cuong)
            ->call('addRequirement')
            ->set('requirements.0.title', 'Y1')
            ->call('addTask', 0)
            ->set('requirements.0.tasks.0.due', '')
            ->call('save')
            ->assertHasErrors(['requirements.0.tasks.0.title', 'requirements.0.tasks.0.assignee', 'requirements.0.tasks.0.due'])
            ->call('removeRequirement', 0)
            ->call('save')
            ->assertHasNoErrors();

        expect(Process::count())->toBe(1)->and(Task::count())->toBe(0);
    });

    it('người làm phải là thành viên Nhân viên của dự án', function () {
        $viewer = User::factory()->create();
        $this->project->members()->attach($viewer, ['project_role' => ProjectRole::View]);

        filledForm($this->project, $this->cuong)
            ->call('addRequirement')->set('requirements.0.title', 'Y1')
            ->call('addTask', 0)
            ->set('requirements.0.tasks.0.title', 'Việc')
            ->set('requirements.0.tasks.0.assignee', (string) $viewer->id)
            ->call('save')
            ->assertHasErrors(['requirements.0.tasks.0.assignee' => 'in']);
    });

    it('thiếu tên, ngày, hoặc ngày dự kiến xong trước ngày bắt đầu thì không mở được', function () {
        filledForm($this->project, $this->cuong)->set('name', '')->set('endDate', '2026-12-01')->call('save')
            ->assertHasErrors(['name' => 'required', 'endDate' => 'after_or_equal']);
        filledForm($this->project, $this->cuong)->set('type', 'other')->call('save')->assertHasErrors(['typeOther' => 'required_if']);
        expect(Process::count())->toBe(0);
    });
});

describe('quá trình trước', function () {
    it('quá trình trước chưa đóng: thiếu lý do thì không mở được; có lý do thì ghi vào nhật ký', function () {
        $v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id]);

        Livewire::test(Create::class, ['project' => $this->project])->assertSee('Quá trình v1.0 chưa đóng');
        filledForm($this->project, $this->cuong)->call('save')->assertHasErrors(['parallelReason' => 'required']);

        filledForm($this->project, $this->cuong)->set('parallelReason', 'Khách cần gấp.')->call('save')->assertHasNoErrors();

        $process = Process::where('code', 'v1.1')->sole();
        expect($process->previous_process_id)->toBe($v10->id)
            ->and(ActivityLog::where('action', 'process.open')->sole()->data['parallel_reason'])->toBe('Khách cần gấp.');

        // Lý do hiện ở chi tiết quá trình trong Lịch sử dự án (ai xem được dự án đều thấy).
        $this->actingAs($this->em)->get('/projects/WEB?v=v1.1')
            ->assertSeeInOrder(['Mở khi v1.0 chưa đóng', 'Khách cần gấp.']);
        $this->get('/projects/WEB?v=v1.0')->assertDontSee('chưa đóng');
    });

    it('quá trình trước đã đóng thì không cần lý do', function () {
        Process::factory()->closed()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id]);

        filledForm($this->project, $this->cuong)->call('save')->assertHasNoErrors();
        expect(Process::where('code', 'v1.1')->exists())->toBeTrue();
        $this->get('/projects/WEB?v=v1.1')->assertDontSee('chưa đóng');
    });

    it('chuyển việc chưa xong: tạo bản sao ở quá trình mới, việc cũ giữ nguyên; việc xong và hủy không có trong danh sách', function () {
        $v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id]);
        $doing = Task::factory()->create(['process_id' => $v10->id, 'title' => 'Việc đang dở', 'assignee_id' => $this->em->id,
            'progress_pct' => 40, 'status' => TaskStatus::Doing, 'priority' => TaskPriority::High, 'due_date' => '2026-12-01', 'start_date' => '2026-11-20']);
        $todo = Task::factory()->create(['process_id' => $v10->id, 'title' => 'Việc chưa làm', 'assignee_id' => $this->em->id, 'status' => TaskStatus::Todo, 'progress_pct' => 0]);
        Task::factory()->create(['process_id' => $v10->id, 'title' => 'Việc đã xong', 'assignee_id' => $this->em->id, 'status' => TaskStatus::Done, 'progress_pct' => 100]);
        Task::factory()->create(['process_id' => $v10->id, 'title' => 'Việc đã hủy', 'assignee_id' => $this->em->id, 'status' => TaskStatus::Cancelled]);

        filledForm($this->project, $this->cuong)
            ->assertSee('Việc đang dở')->assertSee('Việc chưa làm')
            ->assertDontSee('Việc đã xong')->assertDontSee('Việc đã hủy')
            ->set('parallelReason', 'Chạy song song.')
            ->set("carry.{$doing->id}.on", true)
            ->set("carry.{$doing->id}.due", '2026-12-18')
            ->call('save')
            ->assertHasNoErrors();

        $v11 = Process::where('code', 'v1.1')->sole();
        $copy = $v11->tasks()->sole();
        expect($copy->carried_from_task_id)->toBe($doing->id)
            ->and($copy->title)->toBe('Việc đang dở')
            ->and($copy->assignee_id)->toBe($this->em->id)
            ->and($copy->progress_pct)->toBe(40)
            ->and($copy->status)->toBe(TaskStatus::Doing)
            ->and($copy->priority)->toBe(TaskPriority::High)
            ->and($copy->due_date->toDateString())->toBe('2026-12-18')
            ->and($doing->fresh()->process_id)->toBe($v10->id)
            ->and($doing->fresh()->status)->toBe(TaskStatus::Doing)
            ->and($todo->fresh()->process_id)->toBe($v10->id);
    });
});

it('Tạo dự án có ô "Mở luôn quá trình đầu tiên": tích thì lưu xong chuyển sang Mở quá trình mới', function () {
    Livewire::test(Form::class)
        ->set('name', 'Ứng dụng nội bộ')->set('code', 'APP')
        ->set('startDate', '2026-12-07')->set('targetDate', '2027-03-31')
        ->set('openFirst', true)
        ->call('save')
        ->assertRedirect(route('processes.create', 'APP'));
});

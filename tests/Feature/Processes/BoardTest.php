<?php

use App\Enums\ProjectRole;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Livewire\Processes\Board;
use App\Models\Holiday;
use App\Models\Process;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/*
| F-TSK-01 Bảng phân công việc – phần xem: quyền, tóm tắt, Gantt, bảng cột, tìm và lọc.
| Hôm nay cố định là Thứ Ba 08/12/2026 (giờ Việt Nam).
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-08 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Thu Dung']);
    $this->em = User::factory()->create(['full_name' => 'Trần Văn Em']);
    $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    $this->project->members()->attach($this->em, ['project_role' => ProjectRole::Member]);
    $this->process = Process::factory()->create([
        'project_id' => $this->project->id, 'code' => 'v1.1', 'name' => 'Giao hàng hỏa tốc',
        'lead_id' => $this->dung->id, 'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31',
    ]);
    $this->actingAs($this->admin);
});

function boardTask(Process $process, User $who, array $attrs = []): Task
{
    return Task::factory()->create(array_merge([
        'process_id' => $process->id, 'assignee_id' => $who->id,
        'start_date' => '2026-12-01', 'due_date' => '2026-12-04',
    ], $attrs));
}

describe('quyền xem', function () {
    it('Quản lý và thành viên dự án xem được; người ngoài dự án và Khách thì không', function () {
        $this->get('/projects/WEB/processes/v1.1')->assertOk()->assertSee('Bảng phân công việc');
        $this->actingAs($this->em)->get('/projects/WEB/processes/v1.1')->assertOk();

        $this->actingAs(User::factory()->create())->get('/projects/WEB/processes/v1.1')->assertForbidden();

        $guest = User::factory()->guest()->create();
        $this->project->members()->attach($guest, ['project_role' => ProjectRole::View]);
        $this->actingAs($guest)->get('/projects/WEB/processes/v1.1')->assertForbidden();
        Livewire::test(Board::class, ['project' => $this->project, 'process' => $this->process])->assertForbidden();
    });

    it('Khách không thấy nút Chi tiết ở Lịch sử dự án; Nhân viên thì thấy', function () {
        $guest = User::factory()->guest()->create();
        $this->project->members()->attach($guest, ['project_role' => ProjectRole::View]);
        $board = route('processes.board', [$this->project, $this->process]);

        $this->actingAs($guest)->get('/projects/WEB')->assertOk()->assertDontSee($board);
        $this->actingAs($this->em)->get('/projects/WEB')->assertSee($board);
    });

    it('quá trình của dự án khác thì báo không tìm thấy', function () {
        Project::factory()->create(['code' => 'APP']);
        $this->get('/projects/APP/processes/v1.1')->assertNotFound();
    });
});

describe('tóm tắt và bảng cột', function () {
    beforeEach(function () {
        boardTask($this->process, $this->em, ['title' => 'Việc trễ', 'status' => TaskStatus::Doing, 'progress_pct' => 40, 'due_date' => '2026-12-04']);
        boardTask($this->process, $this->em, ['title' => 'Việc chờ kiểm tra qua hạn', 'status' => TaskStatus::Review, 'progress_pct' => 100, 'due_date' => '2026-12-04']);
        boardTask($this->process, $this->em, ['title' => 'Việc còn hạn', 'status' => TaskStatus::Todo, 'start_date' => '2026-12-07', 'due_date' => '2026-12-11']);
        boardTask($this->process, $this->em, ['title' => 'Việc đã hủy', 'status' => TaskStatus::Cancelled, 'progress_pct' => 0, 'due_date' => '2026-12-02']);
    });

    it('đếm việc theo trạng thái; việc chờ kiểm tra qua hạn không tính trễ; việc Hủy không tính tiến độ', function () {
        $summary = Livewire::test(Board::class, ['project' => $this->project, 'process' => $this->process])->instance()->summary;

        // Trọng số: việc trễ 4 ngày (40%), chờ kiểm tra 4 ngày (100%), còn hạn 5 ngày (0%) → (160 + 400) / 13 = 43%.
        expect($summary['total'])->toBe(3)
            ->and($summary['overdue'])->toBe(1)
            ->and($summary['counts'])->toMatchArray(['doing' => 1, 'review' => 1, 'todo' => 1, 'cancelled' => 1])
            ->and($summary['progress'])->toBe(43)
            ->and($summary['progress'])->toBe($this->process->progress());
    });

    it('thẻ nằm đúng cột, hiện hạn chót; việc Hủy gom vào nhóm Đã hủy', function () {
        $this->get('/projects/WEB/processes/v1.1')
            ->assertSee('Quá hạn 4 ngày')
            ->assertSee('Chờ kiểm tra, đã qua hạn 4 ngày')
            ->assertSee('Còn 3 ngày')
            ->assertSee('Đã hủy (1)')
            ->assertSeeInOrder(['Danh sách công việc', 'Chưa làm', 'Việc còn hạn', 'Đang làm', 'Việc trễ', 'Đã làm, chờ kiểm tra', 'Việc chờ kiểm tra qua hạn', 'Đã hủy (1)', 'Việc đã hủy']);
    });

    it('tìm theo tên việc hoặc người làm, lọc theo ưu tiên; thanh tóm tắt không đổi', function () {
        Task::where('title', 'Việc còn hạn')->update(['priority' => TaskPriority::Urgent]);

        Livewire::test(Board::class, ['project' => $this->project, 'process' => $this->process])
            ->set('search', 'còn hạn')
            ->assertSee('Việc còn hạn')->assertDontSee('Việc trễ')
            ->set('search', 'Trần Văn')
            ->assertSee('Việc trễ')
            ->set('search', '')
            ->call('filterPriority', 'urgent')
            ->assertSet('priority', 'urgent')
            ->assertSee('Việc còn hạn')->assertDontSee('Việc trễ')
            ->assertSee('3 việc');

        $this->get('/projects/WEB/processes/v1.1?q=kh%C3%B4ng+c%C3%B3')->assertSee('Không có việc nào khớp');
    });
});

describe('biểu đồ Gantt', function () {
    it('khung ngày theo quá trình và các việc; ngày nghỉ tô nền; vạch hôm nay; vị trí thanh theo ngày', function () {
        Holiday::create(['holiday_date' => '2026-12-24', 'name' => 'Ngày lễ thử', 'kind' => 'holiday', 'repeats_yearly' => false]);
        $task = boardTask($this->process, $this->em, ['start_date' => '2026-12-03', 'due_date' => '2026-12-04']);

        $board = Livewire::test(Board::class, ['project' => $this->project, 'process' => $this->process])->instance();
        $tl = $board->timeline;
        $days = collect($tl['days'])->keyBy(fn ($d) => $d['date']->toDateString());

        expect($tl['count'])->toBe(31)
            ->and($days['2026-12-05']['off'])->toBeTrue()   // Thứ Bảy
            ->and($days['2026-12-24']['off'])->toBeTrue()   // ngày lễ
            ->and($days['2026-12-08']['off'])->toBeFalse()
            ->and($days['2026-12-08']['today'])->toBeTrue()
            ->and($tl['today_pct'])->toEqualWithDelta(7.5 / 31 * 100, 0.001)
            ->and($board->barPosition($task))->toEqualWithDelta(['left' => 2 / 31 * 100, 'width' => 2 / 31 * 100], 0.001);
    });

    it('việc nằm ngoài thời gian quá trình thì khung ngày giãn ra để đủ chỗ', function () {
        boardTask($this->process, $this->em, ['start_date' => '2026-11-28', 'due_date' => '2027-01-05']);

        $tl = Livewire::test(Board::class, ['project' => $this->project, 'process' => $this->process])->instance()->timeline;
        expect($tl['start']->toDateString())->toBe('2026-11-28')
            ->and($tl['end']->toDateString())->toBe('2027-01-05');
    });

    it('chưa có việc thì báo trống', function () {
        $this->get('/projects/WEB/processes/v1.1')->assertSee('Quá trình này chưa có công việc nào.');
    });
});

it('thẻ việc ghi yêu cầu Y1 và "Chuyển từ" quá trình trước; quá trình đã đóng có dòng báo chỉ xem', function () {
    $v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->dung->id]);
    $old = boardTask($v10, $this->em, ['title' => 'Việc cũ']);
    $req = Requirement::create(['process_id' => $this->process->id, 'seq' => 1, 'kind' => 'add', 'title' => 'Giao trong ngày']);
    boardTask($this->process, $this->em, ['title' => 'Việc chuyển sang', 'carried_from_task_id' => $old->id, 'requirement_id' => $req->id]);

    $this->get('/projects/WEB/processes/v1.1')->assertSee('Y1 · Giao trong ngày')->assertSee('Chuyển từ v1.0')->assertDontSee('đã đóng: bảng chỉ để xem');

    $this->process->update(['locked_at' => now(), 'status' => 'done']);
    $this->get('/projects/WEB/processes/v1.1')->assertSee('Quá trình v1.1 đã đóng: bảng chỉ để xem');
});

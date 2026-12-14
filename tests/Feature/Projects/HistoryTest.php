<?php

use App\Enums\ProjectRole;
use App\Enums\RequirementKind;
use App\Enums\TaskStatus;
use App\Livewire\Projects\History;
use App\Models\Process;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/*
| F-PRJ-02 Lịch sử dự án.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->cuong = User::factory()->pm()->create(['full_name' => 'Lê Minh Cường']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Thu Dung']);
    $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);

    $this->v10 = Process::factory()->create([
        'project_id' => $this->project->id, 'code' => 'v1.0', 'name' => 'Xây dựng website',
        'lead_id' => $this->cuong->id, 'start_date' => '2026-08-01', 'planned_end_date' => '2026-10-01',
    ]);
    $this->v11 = Process::factory()->create([
        'project_id' => $this->project->id, 'code' => 'v1.1', 'name' => 'Thêm giao hàng hỏa tốc',
        'lead_id' => $this->dung->id, 'start_date' => '2026-11-01', 'planned_end_date' => '2027-01-01',
        'previous_process_id' => $this->v10->id, 'reason' => 'Khách hàng cần nhận hàng trong ngày.',
    ]);
    Requirement::create(['process_id' => $this->v11->id, 'seq' => 1, 'kind' => RequirementKind::Add, 'title' => 'Thêm giao hàng hỏa tốc', 'note' => 'Chỉ nội thành.']);
    Requirement::create(['process_id' => $this->v11->id, 'seq' => 2, 'kind' => RequirementKind::Remove, 'title' => 'Bỏ thanh toán khi nhận hàng']);
    Requirement::create(['process_id' => $this->v10->id, 'seq' => 1, 'kind' => RequirementKind::Add, 'title' => 'Trang giới thiệu công ty']);

    $this->v10->update(['locked_at' => now(), 'status' => 'done']);
    $this->actingAs($this->admin);
});

describe('quyền xem', function () {
    it('Quản lý và người có tên trong dự án xem được, người ngoài dự án thì không', function () {
        $this->get('/projects/WEB')->assertOk();

        $member = User::factory()->create();
        $this->project->members()->attach($member, ['project_role' => ProjectRole::Member]);
        $this->actingAs($member)->get('/projects/WEB')->assertOk();

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get('/projects/WEB')->assertForbidden();
        Livewire::test(History::class, ['project' => $this->project])->assertForbidden();
    });

    it('Khách được mời xem được, không thấy nút Thiết lập dự án', function () {
        $guest = User::factory()->guest()->create();
        $this->project->members()->attach($guest, ['project_role' => ProjectRole::View]);

        $this->actingAs($guest)->get('/projects/WEB')->assertOk()
            ->assertSee('Lịch sử dự án')
            ->assertDontSee('Thiết lập dự án');
    });
});

describe('danh sách quá trình', function () {
    it('có tiêu đề, dòng phụ và các quá trình mới nhất ở trên, mỗi dòng có tên trưởng nhóm', function () {
        $this->get('/projects/WEB')->assertOk()
            ->assertSee('Ra mắt website')
            ->assertSee('Lịch sử dự án')
            ->assertSee('2 quá trình')
            ->assertSeeInOrder(['v1.1', 'Thêm giao hàng hỏa tốc', 'Trưởng nhóm: Phạm Thu Dung', 'v1.0', 'Xây dựng website', 'Trưởng nhóm: Lê Minh Cường']);
    });

    it('mỗi dòng có tiến độ theo trọng số và số việc xong, không tính việc Hủy', function () {
        Task::factory()->create(['process_id' => $this->v11->id, 'start_date' => '2026-12-07', 'due_date' => '2026-12-09', 'progress_pct' => 100, 'status' => TaskStatus::Done]);
        Task::factory()->create(['process_id' => $this->v11->id, 'start_date' => '2026-12-10', 'due_date' => '2026-12-10', 'progress_pct' => 0]);
        Task::factory()->create(['process_id' => $this->v11->id, 'progress_pct' => 0, 'status' => TaskStatus::Cancelled]);

        $this->get('/projects/WEB')->assertSee('1/2 việc xong · 75%');
    });

    it('nút Chi tiết mở Bảng phân công việc của đúng quá trình', function () {
        $this->get('/projects/WEB')->assertSee(route('processes.board', [$this->project, $this->v11]));

        $this->get('/projects/WEB/processes/v1.1')->assertOk()->assertSee('Bảng phân công việc · v1.1');
        $other = Project::factory()->create(['code' => 'APP']);
        $this->get('/projects/APP/processes/v1.1')->assertNotFound();
    });

    it('dự án chưa có quá trình thì báo trống, Quản lý thấy lời nhắc mở quá trình đầu tiên', function () {
        Project::factory()->create(['code' => 'MOI']);

        $this->get('/projects/MOI')->assertSee('Dự án chưa có quá trình nào.')
            ->assertSee('Hãy mở quá trình đầu tiên');
    });
});

describe('chi tiết quá trình', function () {
    it('mặc định chọn quá trình mới nhất; bấm dòng khác thì đổi chi tiết, không chuyển trang', function () {
        Livewire::test(History::class, ['project' => $this->project])
            ->assertSee('v1.1 · Thêm giao hàng hỏa tốc')
            ->assertSee('Khách hàng cần nhận hàng trong ngày.')
            ->call('select', 'v1.0')
            ->assertSet('selectedCode', 'v1.0')
            ->assertSee('v1.0 · Xây dựng website')
            ->assertSee('Quá trình đầu tiên của dự án.')
            ->assertNoRedirect();
    });

    it('mở bằng đường dẫn ?v=v1.0 thì chọn sẵn quá trình đó', function () {
        $this->get('/projects/WEB?v=v1.0')->assertSee('v1.0 · Xây dựng website');
    });

    it('Phân loại là nhãn viền, Trạng thái là nhãn tô nền', function () {
        $html = Livewire::test(History::class, ['project' => $this->project])->html();

        expect($html)->toMatch('/rounded-full border border-gray-400[^"]*">Thay đổi theo yêu cầu|rounded-full border border-gray-400[^"]*">Chế tạo/')
            ->and($html)->toContain('bg-[#DBEAFE] text-[#1E40AF]');
    });

    it('thẻ Kết quả thay đổi liệt kê yêu cầu Y1, Y2 với nhãn Thêm / Bỏ, ghi chú, so với quá trình trước', function () {
        Livewire::test(History::class, ['project' => $this->project])
            ->assertSee('So với v1.0')
            ->assertSeeInOrder(['Y1', 'Thêm', 'Thêm giao hàng hỏa tốc', 'Chỉ nội thành.', 'Y2', 'Bỏ', 'Bỏ thanh toán khi nhận hàng']);
    });

    it('thẻ Hỏi & đáp thay phần Kết quả thay đổi, quá trình chưa có câu hỏi thì báo trống', function () {
        Livewire::test(History::class, ['project' => $this->project])
            ->call('showTab', 'qa')
            ->assertSee('Quá trình này chưa có câu hỏi nào.')
            ->assertDontSee('Bỏ thanh toán khi nhận hàng');
    });
});

it('ô Chuyển sang dự án khác chỉ liệt kê dự án người đó xem được', function () {
    $member = User::factory()->create();
    $this->project->members()->attach($member, ['project_role' => ProjectRole::Member]);
    $app = Project::factory()->create(['code' => 'APP', 'name' => 'Ứng dụng nội bộ']);
    $app->members()->attach($member, ['project_role' => ProjectRole::Member]);
    Project::factory()->create(['code' => 'KHAC', 'name' => 'Dự án không tham gia']);

    $this->actingAs($member)->get('/projects/WEB')
        ->assertSee('Chuyển sang dự án khác')
        ->assertSee(route('projects.show', $app))
        ->assertDontSee(route('projects.show', 'KHAC'));
});

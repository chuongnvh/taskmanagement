<?php

use App\Enums\AcceptanceResult;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\QuestionStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Livewire\Overview\Index;
use App\Models\Acceptance;
use App\Models\CompanySetting;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\ProjectOverview;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/*
| F-PRJ-01 Tổng quan. Hôm nay: 23/12/2026. Mỗi dự án có một quá trình 01/12 → 31/12 (kế hoạch 22/30 = 73%).
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn An']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Em']);
});

/** Dự án kèm một quá trình 01/12–31/12 do Dung làm trưởng nhóm, Em là thành viên. */
function overviewProject(string $code, array $attrs = []): Project
{
    $p = Project::factory()->create($attrs + ['code' => $code, 'name' => 'Dự án '.$code,
        'target_date' => '2027-01-31', 'forecast_date' => null, 'budget_amount' => 0, 'status' => ProjectStatus::Active]);
    $p->members()->attach(test()->em, ['project_role' => ProjectRole::Member]);
    $p->members()->attach(test()->dung, ['project_role' => ProjectRole::Member]);
    Process::factory()->create(['project_id' => $p->id, 'code' => 'v1.0', 'lead_id' => test()->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);

    return $p;
}

function overviewTask(Project $p, array $attrs = []): Task
{
    return Task::factory()->create($attrs + ['process_id' => $p->processes()->first()->id, 'assignee_id' => test()->em->id,
        'title' => 'Việc', 'start_date' => '2026-12-01', 'due_date' => '2026-12-28', 'status' => TaskStatus::Doing,
        'progress_pct' => 50, 'priority' => TaskPriority::Normal]);
}

function lightOf(Project $p, ?User $user = null): string
{
    return (new ProjectOverview($user ?? test()->admin))->build()['active']->firstWhere('project.id', $p->id)['light'];
}

it('đèn tình trạng theo đúng ngưỡng', function () {
    $green = overviewProject('XANH');
    overviewTask($green, ['progress_pct' => 70]);

    $late6 = overviewProject('TRE6', ['target_date' => '2027-01-31', 'forecast_date' => '2027-02-06']);
    $late5 = overviewProject('TRE5', ['target_date' => '2027-01-31', 'forecast_date' => '2027-02-05']);

    $urgent = overviewProject('GAP');
    overviewTask($urgent, ['due_date' => '2026-12-20', 'priority' => TaskPriority::High]);
    $normalLate = overviewProject('THUONG');
    overviewTask($normalLate, ['due_date' => '2026-12-20', 'priority' => TaskPriority::Normal]);

    // Ngân sách: tiến độ 50%; dùng 70% → đỏ (20 điểm), dùng 69% → không đỏ.
    $over = overviewProject('VUOT', ['budget_amount' => 1000000]);
    $t = overviewTask($over);
    TimeEntry::factory()->create(['task_id' => $t->id, 'status' => TimeEntryStatus::Approved, 'cost_amount' => 700000]);
    $under = overviewProject('DUOI', ['budget_amount' => 1000000]);
    $t = overviewTask($under);
    TimeEntry::factory()->create(['task_id' => $t->id, 'status' => TimeEntryStatus::Approved, 'cost_amount' => 690000]);
    TimeEntry::factory()->create(['task_id' => $t->id, 'status' => TimeEntryStatus::Submitted, 'cost_amount' => 500000]);

    expect(lightOf($green))->toBe('green')
        ->and(lightOf($late6))->toBe('red')
        ->and(lightOf($late5))->toBe('yellow')
        ->and(lightOf($urgent))->toBe('yellow')
        ->and(lightOf($normalLate))->toBe('green')
        ->and(lightOf($over))->toBe('red')
        ->and(lightOf($under))->toBe('green');
});

it('việc trễ trong quá trình đã đóng không tính', function () {
    $p = overviewProject('DONG');
    overviewTask($p, ['due_date' => '2026-12-10', 'priority' => TaskPriority::Urgent]);
    Process::whereKey($p->processes()->first()->id)->update(['locked_at' => now()]);

    $data = (new ProjectOverview($this->admin))->build();
    expect($data['summary']['late'])->toBe(0)
        ->and(lightOf($p))->toBe('green')
        ->and($data['risks'])->toBeEmpty();
});

it('tóm tắt khớp số liệu: việc quá hạn, ngân sách đã dùng, trễ nhiều nhất, tiến độ kế hoạch', function () {
    $a = overviewProject('AAA', ['budget_amount' => 2000000, 'forecast_date' => '2027-02-03']);
    $t = overviewTask($a, ['due_date' => '2026-12-20']);
    overviewTask($a, ['due_date' => '2026-12-21', 'status' => TaskStatus::Review]); // chờ kiểm tra: không tính quá hạn
    TimeEntry::factory()->create(['task_id' => $t->id, 'status' => TimeEntryStatus::Approved, 'cost_amount' => 500000]);
    $b = overviewProject('BBB', ['budget_amount' => 1000000]);
    overviewTask($b, ['due_date' => '2026-12-22']);
    overviewTask($b, ['due_date' => '2026-12-22', 'status' => TaskStatus::Done, 'progress_pct' => 100]);

    $data = (new ProjectOverview($this->admin))->build();
    $s = $data['summary'];
    expect($s['late'])->toBe(2)
        ->and($s['late_where'])->toBe('Dự án AAA 1 · Dự án BBB 1')
        ->and($s['used'])->toBe(500000)
        ->and($s['budget'])->toBe(3000000)
        ->and($s['worst']['project']->code)->toBe('AAA')
        ->and($s['worst']['delay'])->toBe(3)
        ->and($data['active']->firstWhere('project.code', 'AAA')['plan'])->toBe(73);

    Livewire::actingAs($this->admin)->test(Index::class)
        ->assertSee('Việc quá hạn (toàn công ty)')
        ->assertSee('Trễ 3 ngày')
        ->assertSee('500.000 ₫')
        ->assertSee('kế hoạch 73%');
});

it('rủi ro: vướng mắc, việc trễ, câu hỏi chờ quá 3 ngày, chờ kiểm tra qua hạn; mức cao trước', function () {
    $p = overviewProject('RR');
    overviewTask($p, ['title' => 'Chờ kiểm tra', 'due_date' => '2026-12-21', 'status' => TaskStatus::Review]);
    overviewTask($p, ['title' => 'Trễ thường', 'due_date' => '2026-12-20']);
    overviewTask($p, ['title' => 'Cần giúp', 'needs_help' => true]);
    $process = $p->processes()->first();
    $this->travelTo(CarbonImmutable::parse('2026-12-19 09:00', 'Asia/Ho_Chi_Minh'));
    Question::create(['process_id' => $process->id, 'title' => 'Hỏi lâu', 'body' => '…', 'asked_by' => $this->em->id,
        'asked_to' => $this->dung->id, 'status' => QuestionStatus::Open]);
    $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Ho_Chi_Minh'));
    Question::create(['process_id' => $process->id, 'title' => 'Hỏi mới', 'body' => '…', 'asked_by' => $this->em->id,
        'asked_to' => $this->dung->id, 'status' => QuestionStatus::Open]);
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));

    $risks = (new ProjectOverview($this->admin))->build()['risks'];
    expect($risks->map(fn ($r) => [$r['level'], $r['text']])->all())->toBe([
        ['high', 'Hoàng Em báo vướng mắc ở việc "Cần giúp".'],
        ['medium', 'Câu hỏi "Hỏi lâu" chờ trả lời 4 ngày (người hỏi: Hoàng Em).'],
        ['medium', 'Việc "Trễ thường" trễ 3 ngày (ưu tiên Bình thường, người làm: Hoàng Em).'],
        ['low', 'Việc "Chờ kiểm tra" chờ kiểm tra đã qua hạn chót 2 ngày (người làm: Hoàng Em).'],
    ]);
});

it('phạm vi: Nhân viên chỉ thấy dự án mình tham gia, không thấy tiền; Khách không vào được', function () {
    $mine = overviewProject('MINE', ['budget_amount' => 1000000]);
    $other = Project::factory()->create(['code' => 'OTHER', 'name' => 'Dự án người khác', 'status' => ProjectStatus::Active]);

    Livewire::actingAs($this->em)->test(Index::class)
        ->assertSee('Dự án MINE')->assertDontSee('Dự án người khác')
        ->assertDontSee('Ngân sách đã dùng')
        ->assertSee('Việc quá hạn (dự án của bạn)');
    Livewire::actingAs($this->dung)->test(Index::class)->assertSee('Ngân sách đã dùng');

    $guest = User::factory()->guest()->create();
    $this->actingAs($guest)->get('/overview')->assertForbidden();
    $this->actingAs($this->admin)->get('/overview')->assertOk()->assertSee('Dự án người khác');
});

it('dự án đã hoàn thành ở nhóm riêng, có ngày nghiệm thu; dự án lưu trữ không hiện', function () {
    $done = overviewProject('XONG', ['name' => 'Dự án đã xong', 'status' => ProjectStatus::Done]);
    $process = $done->processes()->first();
    Acceptance::create(['process_id' => $process->id, 'result' => AcceptanceResult::Pass, 'closed_by' => $this->admin->id,
        'closed_at' => CarbonImmutable::parse('2026-12-15 10:00', 'Asia/Ho_Chi_Minh')]);
    overviewProject('LUU', ['name' => 'Dự án lưu trữ', 'status' => ProjectStatus::Archived]);

    Livewire::actingAs($this->admin)->test(Index::class)
        ->assertSeeInOrder(['Đã hoàn thành:', 'Dự án đã xong', 'quá trình mới nhất v1.0', 'nghiệm thu 15/12/2026'])
        ->assertDontSee('Dự án lưu trữ')
        ->assertSee('0 dự án đang chạy');
});

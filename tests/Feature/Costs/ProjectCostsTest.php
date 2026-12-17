<?php

use App\Actions\Processes\ChangeProcessLead;
use App\Enums\ProcessStatus;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Livewire\Costs\Index as CostsIndex;
use App\Models\CompanySetting;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/*
| F-COST-01 thẻ "Chi phí theo dự án": ngân sách, đã dùng (đã duyệt), chờ duyệt, tỷ lệ, giờ thường / thêm;
| thanh đỏ khi tỷ lệ đã dùng vượt tiến độ dự án từ 20 điểm. Tiến độ dự án theo database.md (quy tắc A).
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->admin = User::factory()->admin()->create();
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->cuong = User::factory()->pm()->create(['full_name' => 'Lê Cường']);
});

/** Dòng giờ đã tính sẵn tiền (không qua bộ tính, để số dễ kiểm). */
function costEntry(Task $task, int $cost, TimeEntryStatus $status, float $regular = 1, float $overtime = 0): TimeEntry
{
    return TimeEntry::factory()->create([
        'task_id' => $task->id, 'hours' => $regular + $overtime, 'regular_hours' => $regular, 'overtime_hours' => $overtime,
        'cost_amount' => $cost, 'hourly_rate' => 100000, 'status' => $status,
    ]);
}

function taskIn(Process $process, int $pct = 0, int $days = 1): Task
{
    return Task::factory()->create([
        'process_id' => $process->id, 'progress_pct' => $pct, 'planned_days' => $days,
        'status' => $pct >= 100 ? TaskStatus::Done : TaskStatus::Doing,
    ]);
}

it('tính đúng ngân sách, đã dùng (chỉ giờ đã duyệt), chờ duyệt, tỷ lệ, giờ thường / thêm', function () {
    $project = Project::factory()->create(['name' => 'Ra mắt website', 'budget_amount' => 10000000]);
    $process = Process::factory()->create(['project_id' => $project->id, 'lead_id' => $this->dung->id]);
    $task = taskIn($process, 50);

    costEntry($task, 3000000, TimeEntryStatus::Approved, 8, 1.5);
    costEntry($task, 1000000, TimeEntryStatus::Approved, 4);
    costEntry($task, 700000, TimeEntryStatus::Submitted, 2);
    costEntry($task, 900000, TimeEntryStatus::Rejected, 3);
    costEntry($task, 5000000, TimeEntryStatus::Submitted, 9)->delete(); // không tính dòng đã xóa (mềm)

    $this->actingAs($this->admin);
    $row = Livewire::withQueryParams(['the' => 'chi-phi'])->test(CostsIndex::class)
        ->assertDontSee('Thêm đơn giá mới')->assertSee('Ra mắt website')->assertSee('4.000.000 ₫')->assertSee('700.000 ₫')->assertSee('12 / 1,5 giờ')
        ->instance()->projectCosts->first();

    expect($row['used'])->toBe(4000000)
        ->and($row['pending'])->toBe(700000)
        ->and($row['pct'])->toBe(40)
        ->and($row['progress'])->toBe(50)
        ->and($row['over'])->toBeFalse();
});

it('thanh tô đỏ khi tỷ lệ đã dùng cao hơn tiến độ dự án từ 20 điểm; chưa có ngân sách thì không vẽ thanh', function () {
    $over = Project::factory()->create(['budget_amount' => 1000000]);
    $p1 = Process::factory()->create(['project_id' => $over->id]);
    costEntry(taskIn($p1, 30), 500000, TimeEntryStatus::Approved); // 50% đã dùng, tiến độ 30% → đúng 20 điểm

    $justUnder = Project::factory()->create(['budget_amount' => 1000000]);
    $p2 = Process::factory()->create(['project_id' => $justUnder->id]);
    costEntry(taskIn($p2, 31), 500000, TimeEntryStatus::Approved); // 19 điểm

    $noBudget = Project::factory()->create(['budget_amount' => 0]);
    $p3 = Process::factory()->create(['project_id' => $noBudget->id]);
    costEntry(taskIn($p3), 500000, TimeEntryStatus::Approved);

    $this->actingAs($this->admin);
    $rows = Livewire::withQueryParams(['the' => 'chi-phi'])->test(CostsIndex::class)
        ->assertSee('Chưa có ngân sách')
        ->instance()->projectCosts->keyBy(fn ($r) => $r['project']->id);

    expect($rows[$over->id]['over'])->toBeTrue()
        ->and($rows[$justUnder->id]['over'])->toBeFalse()
        ->and($rows[$noBudget->id]['pct'])->toBeNull()
        ->and($rows[$noBudget->id]['over'])->toBeFalse();
});

it('tiến độ dự án: quá trình đang làm mở gần nhất; không có thì quá trình mở gần nhất; chưa có quá trình thì 0', function () {
    $project = Project::factory()->create();
    expect($project->progress())->toBe(0);

    $old = Process::factory()->create(['project_id' => $project->id, 'status' => ProcessStatus::Done, 'start_date' => '2026-11-01']);
    taskIn($old, 100);
    expect($project->progress())->toBe(100);

    $doingA = Process::factory()->create(['project_id' => $project->id, 'start_date' => '2026-12-05']);
    taskIn($doingA, 40);
    $doingB = Process::factory()->create(['project_id' => $project->id, 'start_date' => '2026-12-01']); // mở sau (id lớn hơn)
    taskIn($doingB, 70);
    $newerDone = Process::factory()->create(['project_id' => $project->id, 'status' => ProcessStatus::Done]);
    taskIn($newerDone, 10);

    expect($project->progressProcess()->id)->toBe($doingB->id)
        ->and($project->progress())->toBe(70);
});

it('Trưởng nhóm chỉ thấy dự án có quá trình mình đang hoặc đã là trưởng nhóm', function () {
    $mine = Project::factory()->create(['name' => 'Dự án của Dung']);
    Process::factory()->create(['project_id' => $mine->id, 'lead_id' => $this->dung->id]);

    $was = Project::factory()->create(['name' => 'Dự án Dung từng làm']);
    $wasProcess = Process::factory()->create(['project_id' => $was->id, 'lead_id' => $this->dung->id]);
    app(ChangeProcessLead::class)->handle($this->admin, $wasProcess, $this->cuong->id);

    $other = Project::factory()->create(['name' => 'Dự án của người khác']);
    Process::factory()->create(['project_id' => $other->id, 'lead_id' => $this->cuong->id]);

    $this->actingAs($this->dung);
    $names = Livewire::withQueryParams(['the' => 'chi-phi'])->test(CostsIndex::class)
        ->assertSee('Dự án của Dung')->assertSee('Dự án Dung từng làm')->assertDontSee('Dự án của người khác')
        ->instance()->projectCosts->map(fn ($r) => $r['project']->name)->sort()->values()->all();
    expect($names)->toBe(['Dự án Dung từng làm', 'Dự án của Dung']);

    $this->actingAs($this->admin);
    expect(Livewire::test(CostsIndex::class)->instance()->projectCosts)->toHaveCount(3);
});

<?php

use App\Actions\Processes\CloseProcess;
use App\Actions\Projects\SaveProject;
use App\Actions\Questions\AnswerQuestion;
use App\Actions\Questions\AskQuestion;
use App\Actions\Tasks\ChangeTaskStatus;
use App\Actions\Tasks\SaveTask;
use App\Actions\Tasks\UpdateTaskProgress;
use App\Actions\Time\ReviewTimeEntries;
use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Enums\UserStatus;
use App\Livewire\Notifications\Bell;
use App\Models\CompanySetting;
use App\Models\EmployeeRate;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Notifications\AppNotification;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
| F-NTF-01 Thông báo trong ứng dụng và email. Hôm nay: 23/12/2026 (Thứ Tư).
| Dự án WEB, quá trình v1.1 do Dung làm trưởng nhóm; Em là người làm.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn An']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Em']);
    $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    foreach ([$this->dung, $this->em] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);
    $this->task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id, 'title' => 'Kết nối API',
        'start_date' => '2026-12-01', 'due_date' => '2026-12-28', 'status' => TaskStatus::Doing, 'progress_pct' => 40]);
});

/** Các thông báo một người nhận được: [[type, text], …] theo thứ tự. */
function received(User $user): array
{
    return $user->notifications()->oldest()->get()
        ->map(fn (DatabaseNotification $n) => [$n->type, AppNotification::text($n->type, $n->data['params'])])->all();
}

it('được giao việc: người được giao nhận thông báo và email; người giao không nhận', function () {
    $task = app(SaveTask::class)->handle($this->dung, $this->v11, null, [
        'title' => 'Làm trang hỏa tốc', 'assignee_id' => $this->em->id, 'start_date' => '2026-12-23', 'due_date' => '2026-12-30',
        'priority' => 'normal', 'description' => null, 'requirement_id' => null, 'weight_override' => null,
    ]);

    expect(received($this->em))->toBe([['task.assigned', 'Phạm Dung giao cho bạn việc "Làm trang hỏa tốc" (Ra mắt website · v1.1).']])
        ->and(received($this->dung))->toBe([]);

    $n = $this->em->notifications()->sole();
    expect($n->email_sent_at)->not->toBeNull()
        ->and($n->data['path'])->toBe('/my-tasks?viec='.$task->id);

    // Sửa việc mà không đổi người được giao: không báo lại. Đổi người: người mới được báo.
    app(SaveTask::class)->handle($this->dung, $this->v11, $task, [
        'title' => 'Làm trang hỏa tốc (sửa)', 'assignee_id' => $this->em->id, 'start_date' => '2026-12-23', 'due_date' => '2026-12-30',
        'priority' => 'high', 'description' => null, 'requirement_id' => null, 'weight_override' => null,
    ]);
    expect($this->em->notifications()->count())->toBe(1);
});

it('báo vướng mắc và báo hoàn thành: trưởng nhóm của quá trình nhận', function () {
    $progress = app(UpdateTaskProgress::class);
    $progress->handle($this->em, $this->task, 50, 'Kẹt khóa API.', true);
    $progress->handle($this->em, $this->task->fresh(), 60, 'Vẫn kẹt.', true); // cờ đã bật từ trước: không báo lại
    $progress->handle($this->em, $this->task->fresh(), 100, 'Xong.', false);

    expect(received($this->dung))->toEqualCanonicalizing([
        ['task.needs_help', 'Hoàng Em báo vướng mắc ở việc "Kết nối API" (v1.1).'],
        ['task.reported_done', 'Hoàng Em báo hoàn thành việc "Kết nối API" (v1.1), chờ bạn kiểm tra.'],
    ]);
    expect($this->dung->notifications()->where('type', 'task.needs_help')->first()->data['path'])->toBe('/projects/WEB/processes/v1.1');
});

it('trả lại, hủy, mở lại việc: người được giao nhận kèm lý do', function () {
    $status = app(ChangeTaskStatus::class);
    $this->task->update(['status' => TaskStatus::Review, 'progress_pct' => 100]);
    $status->returnTask($this->dung, $this->task, 'Thiếu kiểm thử.');
    $status->cancel($this->dung, $this->task->fresh(), 'Khách đổi ý.');
    $status->reopen($this->admin, $this->task->fresh(), 'Khách cần lại.');

    expect(received($this->em))->toEqualCanonicalizing([
        ['task.returned', 'Phạm Dung trả lại việc "Kết nối API" (Lỗi, sửa lại). Lý do: Thiếu kiểm thử.'],
        ['task.cancelled', 'Phạm Dung hủy việc "Kết nối API". Lý do: Khách đổi ý.'],
        ['task.reopened', 'Nguyễn An mở lại việc "Kết nối API". Lý do: Khách cần lại.'],
    ]);
});

it('xác nhận hoàn thành không gửi thông báo (không có trong danh sách sự kiện)', function () {
    $this->task->update(['status' => TaskStatus::Review, 'progress_pct' => 100]);
    app(ChangeTaskStatus::class)->confirm($this->dung, $this->task);

    expect($this->em->notifications()->count())->toBe(0);
});

it('quá trình được mở lại: trưởng nhóm của quá trình nhận', function () {
    $close = app(CloseProcess::class);
    $close->close($this->dung, $this->v11);
    $close->reopen($this->admin, $this->v11, 'Khách báo lỗi.');

    expect(received($this->dung))->toBe([
        ['process.reopened', 'Nguyễn An mở lại quá trình v1.1 (Ra mắt website) do bạn làm trưởng nhóm. Lý do: Khách báo lỗi.'],
    ]);
});

it('hỏi đáp: được hỏi, câu hỏi được trả lời, hỏi tiếp', function () {
    $question = app(AskQuestion::class)->handle($this->em, $this->v11, ['title' => 'Dùng môi trường thử nào?', 'asked_to' => $this->dung->id]);
    app(AnswerQuestion::class)->answer($this->dung, $question, 'Môi trường sandbox.');
    app(AnswerQuestion::class)->followup($this->em, $question->fresh(), 'Có tài khoản chưa?');

    expect(received($this->dung))->toEqualCanonicalizing([
        ['question.asked', 'Hoàng Em hỏi bạn: "Dùng môi trường thử nào?" (Ra mắt website).'],
        ['question.followup', 'Hoàng Em hỏi tiếp: "Dùng môi trường thử nào?" (Ra mắt website).'],
    ])->and(received($this->em))->toBe([
        ['question.answered', 'Phạm Dung đã trả lời câu hỏi "Dùng môi trường thử nào?" của bạn.'],
    ]);
    expect($this->em->notifications()->first()->data['path'])->toBe('/projects/WEB/qa?cau-hoi='.$question->id);
});

it('giờ bị trả lại: người nhập giờ nhận; ngày hiện theo ngôn ngữ người xem', function () {
    EmployeeRate::factory()->create(['user_id' => $this->em->id, 'hourly_rate' => 200000, 'effective_from' => '2026-01-01']);
    $entry = TimeEntry::factory()->create(['task_id' => $this->task->id, 'work_date' => '2026-12-21', 'hours' => 3.5, 'status' => TimeEntryStatus::Submitted]);

    app(ReviewTimeEntries::class)->reject($this->dung, $entry, 'Sai ngày.');

    expect(received($this->em))->toBe([
        ['time.rejected', 'Phạm Dung trả lại 3,5 giờ làm ngày 21/12/2026 (việc "Kết nối API"). Lý do: Sai ngày.'],
    ]);

    app()->setLocale('ja');
    expect(received($this->em)[0][1])->toContain('2026/12/21');
});

it('được mời vào dự án: chỉ người mới thêm nhận', function () {
    $giang = User::factory()->create(['full_name' => 'Võ Giang']);

    app(SaveProject::class)->handle($this->admin, $this->project, ['name' => $this->project->name], [
        $this->dung->id => ProjectRole::Member->value,
        $this->em->id => ProjectRole::Member->value,
        $giang->id => ProjectRole::Member->value,
    ]);

    expect(received($giang))->toBe([['project.invited', 'Nguyễn An thêm bạn vào dự án Ra mắt website.']])
        ->and($this->em->notifications()->count())->toBe(0)
        ->and($this->dung->notifications()->count())->toBe(0);
});

it('tài khoản bị khóa không nhận thông báo; thao tác bị hủy giữa chừng thì không có thông báo', function () {
    $this->em->update(['status' => UserStatus::Locked]);
    app(ChangeTaskStatus::class)->cancel($this->dung, $this->task, 'Bỏ.');
    expect($this->em->notifications()->count())->toBe(0);

    $this->em->update(['status' => UserStatus::Active]);
    try {
        DB::transaction(function () {
            app(ChangeTaskStatus::class)->reopen($this->dung, $this->task->fresh(), 'Làm lại.');
            throw new RuntimeException('lỗi giữa chừng');
        });
    } catch (RuntimeException) {
    }
    expect($this->em->notifications()->count())->toBe(0)
        ->and($this->task->fresh()->status)->toBe(TaskStatus::Cancelled);
});

it('chuông: số chưa đọc, bấm một thông báo thì đã đọc và mở đúng trang, đánh dấu đã đọc hết', function () {
    $status = app(ChangeTaskStatus::class);
    $status->cancel($this->dung, $this->task, 'Bỏ.');
    $status->reopen($this->dung, $this->task->fresh(), 'Làm lại.');
    $first = $this->em->notifications()->where('type', 'task.cancelled')->sole();

    Livewire::actingAs($this->em)->test(Bell::class)
        ->assertSee('Thông báo, 2 chưa đọc')
        ->assertSee('Phạm Dung hủy việc "Kết nối API". Lý do: Bỏ.')
        ->call('openItem', $first->id)
        ->assertRedirect(url('/my-tasks?viec='.$this->task->id));

    expect($first->fresh()->read_at)->not->toBeNull()
        ->and($this->em->unreadNotifications()->count())->toBe(1);

    Livewire::actingAs($this->em)->test(Bell::class)->call('markAllRead')->assertDontSee('chưa đọc');
    expect($this->em->unreadNotifications()->count())->toBe(0);

    // Không mở được thông báo của người khác.
    Livewire::actingAs($this->dung)->test(Bell::class)->call('openItem', $first->id)->assertNotFound();
});

it('chuông hiện ở menu trái của mọi trang', function () {
    $this->actingAs($this->em)->get(route('my-tasks'))->assertOk()->assertSee('aria-controls="ds-thong-bao"', false);
});

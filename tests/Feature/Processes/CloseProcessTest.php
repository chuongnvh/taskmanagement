<?php

use App\Actions\Documents\UploadDocument;
use App\Actions\Processes\CloseProcess;
use App\Actions\Questions\AnswerQuestion;
use App\Actions\Questions\AskQuestion;
use App\Actions\Tasks\SaveTask;
use App\Actions\Tasks\UpdateTaskProgress;
use App\Enums\AcceptanceResult;
use App\Enums\DocumentKind;
use App\Enums\ProcessStatus;
use App\Enums\ProjectRole;
use App\Enums\QuestionStatus;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Processes\Close;
use App\Livewire\Projects\History;
use App\Models\Acceptance;
use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F-PRJ-04 Đóng quá trình và nghiệm thu. Hôm nay: 23/12/2026.
| Dự án WEB: v1.0 do Cường làm trưởng nhóm, v1.1 do Dung làm trưởng nhóm.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));
    Storage::fake('local');
    config(['gonviec.documents_disk' => 'local']);
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->cuong = User::factory()->pm()->create(['full_name' => 'Lê Cường']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Em']);
    $this->project = Project::factory()->create(['code' => 'WEB']);
    foreach ([$this->cuong, $this->dung, $this->em] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id,
        'start_date' => '2026-11-01', 'planned_end_date' => '2026-11-30']);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);
    $this->task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id, 'title' => 'Kết nối API',
        'start_date' => '2026-12-01', 'due_date' => '2026-12-20', 'status' => TaskStatus::Doing, 'progress_pct' => 60]);
    $this->question = Question::create(['process_id' => $this->v11->id, 'title' => 'Ngày ra mắt có lùi không?',
        'asked_by' => $this->em->id, 'asked_to' => $this->dung->id, 'status' => QuestionStatus::Open]);
    $this->close = app(CloseProcess::class);
});

it('đóng được khi bỏ trống mọi ô, còn việc chưa xong và câu hỏi chưa trả lời; việc, câu hỏi giữ nguyên', function () {
    TimeEntry::factory()->create(['task_id' => $this->task->id, 'status' => TimeEntryStatus::Rejected]);

    Livewire::actingAs($this->dung)->test(Close::class, ['project' => $this->project, 'process' => $this->v11])
        ->assertSee('1 việc chưa xong')->assertSee('Kết nối API (Hoàng Em, 60%)')
        ->assertSee('1 câu hỏi chưa trả lời')->assertSee('Ngày ra mắt có lùi không?')
        ->set('confirmed', true)
        ->call('save')->assertHasNoErrors()
        ->assertSee('Đã đóng và khóa quá trình v1.1');

    $v11 = $this->v11->fresh();
    expect($v11->status)->toBe(ProcessStatus::Done)
        ->and($v11->isLocked())->toBeTrue()
        ->and($v11->actual_end_date->toDateString())->toBe('2026-12-23')
        ->and($this->task->fresh()->status)->toBe(TaskStatus::Doing)
        ->and($this->question->fresh()->status)->toBe(QuestionStatus::Open);

    $a = Acceptance::sole();
    expect($a->result)->toBeNull()->and($a->approver_id)->toBeNull()->and($a->minutes_document_id)->toBeNull()
        ->and($a->closed_by)->toBe($this->dung->id);
    expect(ActivityLog::where('action', 'process.close')->where('entity_id', $this->v11->id)->count())->toBe(1);
});

it('phải tích ô xác nhận trước khi đóng', function () {
    Livewire::actingAs($this->dung)->test(Close::class, ['project' => $this->project, 'process' => $this->v11])
        ->call('save')->assertHasErrors('confirmed');

    expect($this->v11->fresh()->isLocked())->toBeFalse();
});

it('không đóng được khi còn giờ chờ duyệt, báo rõ số dòng', function () {
    TimeEntry::factory()->count(2)->create(['task_id' => $this->task->id, 'status' => TimeEntryStatus::Submitted]);

    Livewire::actingAs($this->dung)->test(Close::class, ['project' => $this->project, 'process' => $this->v11])
        ->assertSee('Còn 2 dòng giờ làm chờ duyệt')
        ->set('confirmed', true)
        ->call('save')->assertHasErrors('close');

    expect(fn () => $this->close->close($this->admin, $this->v11))->toThrow(ValidationException::class);
    expect($this->v11->fresh()->isLocked())->toBeFalse();
});

it('Nhân viên và trưởng nhóm quá trình khác không đóng được, kể cả gửi thẳng', function () {
    expect(fn () => $this->close->close($this->em, $this->v11))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->close->close($this->cuong, $this->v11))->toThrow(AuthorizationException::class);

    $this->actingAs($this->cuong)->get(route('processes.close', [$this->project, $this->v11]))->assertForbidden();
    $this->actingAs($this->em)->get(route('processes.close', [$this->project, $this->v11]))->assertForbidden();
    $this->actingAs($this->dung)->get(route('processes.close', [$this->project, $this->v11]))->assertOk();
    $this->actingAs($this->admin)->get(route('processes.close', [$this->project, $this->v11]))->assertOk();

    expect($this->v11->fresh()->isLocked())->toBeFalse();
});

it('lưu kết quả, người ký duyệt và biên bản; đóng lại sau khi mở lại thì hiện sẵn thông tin cũ, vẫn một dòng nghiệm thu', function () {
    Livewire::actingAs($this->dung)->test(Close::class, ['project' => $this->project, 'process' => $this->v11])
        ->set('result', 'conditional')
        ->set('approverMode', 'external')->set('approverLabel', 'Khách hàng Sao Mai')
        ->set('note', 'Bổ sung ảnh sản phẩm.')
        ->set('minutes', UploadedFile::fake()->create('bien-ban.pdf', 100, 'application/pdf'))
        ->set('confirmed', true)
        ->call('save')->assertHasNoErrors();

    $a = Acceptance::sole();
    expect($a->result)->toBe(AcceptanceResult::Conditional)
        ->and($a->approver_label)->toBe('Khách hàng Sao Mai')
        ->and($a->minutes->kind)->toBe(DocumentKind::Minutes)
        ->and($a->minutes->process_id)->toBe($this->v11->id);

    $this->close->reopen($this->admin, $this->v11, 'Khách báo lỗi.');

    Livewire::actingAs($this->admin)->test(Close::class, ['project' => $this->project, 'process' => $this->v11])
        ->assertSet('result', 'conditional')->assertSet('approverMode', 'external')
        ->assertSet('approverLabel', 'Khách hàng Sao Mai')->assertSet('note', 'Bổ sung ảnh sản phẩm.')
        ->assertSee('bien-ban.pdf')
        ->set('result', 'pass')->set('approverMode', 'internal')->set('approverId', (string) $this->admin->id)
        ->set('confirmed', true)
        ->call('save')->assertHasNoErrors();

    $a = Acceptance::sole();
    expect($a->result)->toBe(AcceptanceResult::Pass)
        ->and($a->approver_id)->toBe($this->admin->id)->and($a->approver_label)->toBeNull()
        ->and($a->minutes_document_id)->not->toBeNull()
        ->and($a->closed_by)->toBe($this->admin->id);
    expect(ActivityLog::where('action', 'process.close')->count())->toBe(2)
        ->and(ActivityLog::where('action', 'process.reopen')->count())->toBe(1);
});

it('chỉ Quản lý mở lại được, thiếu lý do thì không mở lại được', function () {
    $this->close->close($this->dung, $this->v11);

    expect(fn () => $this->close->reopen($this->dung, $this->v11, 'Cần sửa'))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->close->reopen($this->admin, $this->v11, '  '))->toThrow(ValidationException::class);

    Livewire::actingAs($this->admin)->withQueryParams(['v' => 'v1.1'])->test(History::class, ['project' => $this->project])
        ->assertSee('Mở lại quá trình')
        ->call('startReopen')->call('reopen')->assertHasErrors('reopenReason')
        ->set('reopenReason', 'Khách hàng báo lỗi sau nghiệm thu.')->call('reopen')->assertHasNoErrors()
        ->assertSee('Đã mở lại quá trình v1.1.');

    $v11 = $this->v11->fresh();
    expect($v11->status)->toBe(ProcessStatus::Doing)->and($v11->locked_at)->toBeNull()->and($v11->actual_end_date)->toBeNull();
    $log = ActivityLog::where('action', 'process.reopen')->sole();
    expect($log->data['reason'])->toBe('Khách hàng báo lỗi sau nghiệm thu.')->and($log->actor_id)->toBe($this->admin->id);

    Livewire::actingAs($this->dung)->withQueryParams(['v' => 'v1.1'])->test(History::class, ['project' => $this->project])
        ->assertDontSee('Mở lại quá trình');
});

it('quá trình đã đóng: vẫn trả lời được câu hỏi, không thêm được câu hỏi, việc, tài liệu', function () {
    $this->close->close($this->dung, $this->v11);

    app(AnswerQuestion::class)->answer($this->dung, $this->question, 'Không lùi.');
    expect($this->question->fresh()->status)->toBe(QuestionStatus::Answered);

    expect(fn () => app(AskQuestion::class)->handle($this->em, $this->v11->fresh(), ['title' => 'Hỏi thêm', 'asked_to' => $this->dung->id]))
        ->toThrow(ProcessLockedException::class)
        ->and(fn () => app(SaveTask::class)->handle($this->dung, $this->v11->fresh(), null, [
            'title' => 'Việc mới', 'assignee_id' => $this->em->id, 'start_date' => '2026-12-23', 'due_date' => '2026-12-24', 'priority' => 'normal', 'requirement_id' => null, 'description' => null, 'weight_override' => null,
        ]))->toThrow(ProcessLockedException::class)
        ->and(fn () => app(UploadDocument::class)->upload($this->dung, $this->v11->fresh(), UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')))
        ->toThrow(ProcessLockedException::class);
});

it('sau khi mở lại, trưởng nhóm giao việc và người làm cập nhật được như trước', function () {
    $this->close->close($this->dung, $this->v11);
    $this->close->reopen($this->admin, $this->v11, 'Làm tiếp.');

    $task = app(SaveTask::class)->handle($this->dung, $this->v11->fresh(), null, [
        'title' => 'Sửa lỗi sau nghiệm thu', 'assignee_id' => $this->em->id, 'start_date' => '2026-12-23', 'due_date' => '2026-12-28', 'priority' => 'normal', 'requirement_id' => null, 'description' => null, 'weight_override' => null,
    ]);
    app(UpdateTaskProgress::class)->handle($this->em, $this->task->fresh(), 80, 'Gần xong.', false);

    expect($task->exists)->toBeTrue()->and($this->task->fresh()->progress_pct)->toBe(80);
});

it('nút Đóng quá trình chỉ hiện cho người đóng được', function () {
    $this->actingAs($this->dung)->get(route('processes.board', [$this->project, $this->v11]))->assertSee('Đóng quá trình');
    $this->actingAs($this->cuong)->get(route('processes.board', [$this->project, $this->v11]))->assertDontSee('Đóng quá trình');
    $this->actingAs($this->em)->get(route('processes.board', [$this->project, $this->v11]))->assertDontSee('Đóng quá trình');
});

<?php

use App\Actions\Questions\AnswerQuestion;
use App\Actions\Questions\AskQuestion;
use App\Enums\AnswerKind;
use App\Enums\ProjectRole;
use App\Enums\QuestionStatus;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Projects\History;
use App\Livewire\Projects\Questions;
use App\Livewire\Tasks\MyTasks;
use App\Models\Answer;
use App\Models\Document;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F-QA-01 Hỏi & đáp: đặt câu hỏi gắn quá trình (có thể gắn việc), trả lời / bổ sung / thay thế / hỏi tiếp,
| câu trả lời chỉ thêm, quy tắc quá trình đã đóng, quyền theo vai trò.
*/

const QA_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->cuong = User::factory()->pm()->create(['full_name' => 'Lê Minh Cường']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Trần Thị Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Văn Em']);
    $this->guest = User::factory()->guest()->create(['full_name' => 'Khách Minh Long']);
    $this->outsider = User::factory()->create();
    $this->project = Project::factory()->create(['code' => 'WEB']);
    foreach ([$this->cuong, $this->dung, $this->em] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->project->members()->attach($this->guest, ['project_role' => ProjectRole::View]);
    $this->v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id, 'start_date' => '2026-11-01']);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id, 'start_date' => '2026-12-01']);
    $this->actingAs($this->em);
});

function qaAsk(User $who, Process $process, array $data = [], array $files = []): Question
{
    return app(AskQuestion::class)->handle($who, $process, $data + ['title' => 'Có cần đăng nhập Google không?', 'asked_to' => $process->lead_id], $files);
}

function qaPage(Project $project, array $query = [])
{
    return Livewire::withQueryParams($query)->test(Questions::class, ['project' => $project]);
}

function lockProcess(Process $process): void
{
    $process->update(['locked_at' => now()]);
}

// ---------------- Đặt câu hỏi

it('đặt câu hỏi: mặc định gửi trưởng nhóm của quá trình, trạng thái Chờ trả lời', function () {
    qaPage($this->project)->call('openAsk')
        ->assertSet('aProcessId', (string) $this->v11->id)
        ->assertSet('aAskedTo', (string) $this->dung->id)
        ->set('aTitle', 'Phí giao tính theo km?')->set('aBody', 'Khách hỏi.')->set('aUrgent', true)
        ->call('ask')->assertHasNoErrors()->assertSee('Đã gửi câu hỏi');

    $q = Question::sole();
    expect($q->process_id)->toBe($this->v11->id)
        ->and($q->asked_by)->toBe($this->em->id)
        ->and($q->asked_to)->toBe($this->dung->id)
        ->and($q->urgent)->toBeTrue()
        ->and($q->status)->toBe(QuestionStatus::Open);
});

it('đổi quá trình trong biểu mẫu thì người được hỏi mặc định đổi theo trưởng nhóm', function () {
    qaPage($this->project)->call('openAsk')
        ->set('aProcessId', (string) $this->v10->id)
        ->assertSet('aAskedTo', (string) $this->cuong->id);
});

it('bắt buộc nhập câu hỏi', function () {
    qaPage($this->project)->call('openAsk')->set('aTitle', '  ')->call('ask')->assertHasErrors('aTitle');
    expect(Question::count())->toBe(0);
});

it('người được hỏi: người trong dự án, không phải Khách, đang hoạt động', function () {
    $names = AskQuestion::recipients($this->project)->pluck('id');
    expect($names)->toContain($this->dung->id, $this->em->id)
        ->not->toContain($this->guest->id, $this->outsider->id);

    expect(fn () => qaAsk($this->em, $this->v11, ['asked_to' => $this->guest->id]))->toThrow(ValidationException::class);
    expect(fn () => qaAsk($this->em, $this->v11, ['asked_to' => $this->outsider->id]))->toThrow(ValidationException::class);
});

it('gắn câu hỏi với công việc của đúng quá trình', function () {
    $task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id]);
    $other = Task::factory()->create(['process_id' => $this->v10->id, 'assignee_id' => $this->em->id]);

    $q = qaAsk($this->em, $this->v11, ['task_id' => $task->id]);
    expect($q->task_id)->toBe($task->id);
    expect(fn () => qaAsk($this->em, $this->v11, ['task_id' => $other->id]))->toThrow(ValidationException::class);
});

it('mở từ công việc thì biểu mẫu gắn sẵn quá trình và việc', function () {
    $task = Task::factory()->create(['process_id' => $this->v10->id, 'assignee_id' => $this->em->id]);

    qaPage($this->project, ['moi' => 1, 'viec' => $task->id])
        ->assertSet('showAsk', true)
        ->assertSet('aProcessId', (string) $this->v10->id)
        ->assertSet('aTaskId', (string) $task->id)
        ->set('aTitle', 'Hỏi về việc')->call('ask')->assertHasNoErrors();

    expect(Question::sole()->task_id)->toBe($task->id);
});

it('câu hỏi đính kèm được tệp, lưu thành tài liệu của quá trình', function () {
    qaPage($this->project)->call('openAsk')
        ->set('aTitle', 'Xem giúp bản thiết kế')
        ->set('aFiles', [UploadedFile::fake()->createWithContent('thiet-ke.pdf', QA_PDF)])
        ->call('ask')->assertHasNoErrors();

    $doc = Document::sole();
    expect($doc->question_id)->toBe(Question::sole()->id)
        ->and($doc->process_id)->toBe($this->v11->id);
});

it('chặn tệp mã đính kèm câu hỏi và không tạo câu hỏi dở dang', function () {
    expect(fn () => qaAsk($this->em, $this->v11, [], [UploadedFile::fake()->createWithContent('a.php', '<?php echo 1;')]))
        ->toThrow(ValidationException::class);
    expect(Question::count())->toBe(0)->and(Document::count())->toBe(0);
});

it('Khách đặt câu hỏi được nhưng không đính kèm tệp', function () {
    $this->actingAs($this->guest);
    $q = qaAsk($this->guest, $this->v11);
    expect($q->asked_by)->toBe($this->guest->id);

    expect(fn () => qaAsk($this->guest, $this->v11, [], [UploadedFile::fake()->createWithContent('a.pdf', QA_PDF)]))
        ->toThrow(AuthorizationException::class);

    qaPage($this->project)->call('openAsk')->assertDontSee(__('qa.f_files'));
});

it('người ngoài dự án không vào được trang và không hỏi được', function () {
    $this->actingAs($this->outsider)->get(route('projects.qa', $this->project))->assertForbidden();
    expect(fn () => qaAsk($this->outsider, $this->v11))->toThrow(AuthorizationException::class);
});

it('quá trình đã đóng: không đặt câu hỏi mới', function () {
    lockProcess($this->v10);
    expect(fn () => qaAsk($this->em, $this->v10->fresh()))->toThrow(ProcessLockedException::class);

    qaPage($this->project)->call('openAsk')->assertDontSee('v1.0 · '.$this->v10->name);
    lockProcess($this->v11);
    qaPage($this->project)->assertDontSee(__('qa.ask'))->assertSee(__('qa.no_open_process'));
});

// ---------------- Trả lời, bổ sung, thay thế, hỏi tiếp

it('trả lời đầu rồi bổ sung; câu hỏi thành Đã trả lời', function () {
    $q = qaAsk($this->em, $this->v11);
    $first = app(AnswerQuestion::class)->answer($this->dung, $q, 'Có.');
    $more = app(AnswerQuestion::class)->answer($this->cuong, $q->fresh(), 'Thêm: cả Facebook.');

    expect($first->kind)->toBe(AnswerKind::First)
        ->and($more->kind)->toBe(AnswerKind::Supplement)
        ->and($more->process_id)->toBe($this->v11->id)
        ->and($q->fresh()->status)->toBe(QuestionStatus::Answered)
        ->and($q->currentAnswers()->count())->toBe(2);
});

it('thay thế: câu trả lời cũ giữ lại, ghi đã được thay thế', function () {
    $q = qaAsk($this->em, $this->v11);
    $old = app(AnswerQuestion::class)->answer($this->em, $q, 'Không cần.');
    $this->actingAs($this->dung);

    qaPage($this->project, ['cau-hoi' => $q->id])
        ->set('replyMode', 'replace')->set('reply', 'Cần, theo khách mới chốt.')
        ->call('sendReply')->assertHasNoErrors()
        ->assertSee(__('qa.superseded'))->assertSee('Không cần.');

    $new = Answer::latest('id')->first();
    expect($old->fresh()->superseded_by)->toBe($new->id)
        ->and($new->kind)->toBe(AnswerKind::Replace)
        ->and($q->currentAnswers()->pluck('id')->all())->toBe([$new->id]);
});

it('chỉ trưởng nhóm của quá trình hoặc Quản lý thay thế được câu trả lời', function () {
    $q = qaAsk($this->em, $this->v11);
    app(AnswerQuestion::class)->answer($this->em, $q, 'Không cần.');

    expect(fn () => app(AnswerQuestion::class)->replace($this->cuong, $q, 'Khác'))->toThrow(AuthorizationException::class)
        ->and(fn () => app(AnswerQuestion::class)->replace($this->em, $q, 'Khác'))->toThrow(AuthorizationException::class);
    app(AnswerQuestion::class)->replace($this->admin, $q, 'Theo Quản lý');
    expect(Answer::count())->toBe(2);

    // Trên giao diện: Cường (không phải trưởng nhóm v1.1) không thấy lựa chọn thay thế; gửi thẳng bị chặn.
    $this->actingAs($this->cuong);
    qaPage($this->project, ['cau-hoi' => $q->id])
        ->assertDontSee(__('qa.mode_replace'))
        ->set('replyMode', 'replace')->set('reply', 'x')->call('sendReply')->assertForbidden();
});

it('chưa có câu trả lời thì không thay thế được', function () {
    $q = qaAsk($this->em, $this->v11);
    expect(fn () => app(AnswerQuestion::class)->replace($this->dung, $q, 'x'))->toThrow(ValidationException::class);
});

it('người hỏi hỏi tiếp: câu hỏi về Chờ trả lời; người khác không hỏi tiếp được', function () {
    $q = qaAsk($this->em, $this->v11);
    app(AnswerQuestion::class)->answer($this->dung, $q, 'Có.');

    qaPage($this->project, ['cau-hoi' => $q->id])
        ->assertSet('replyMode', 'followup')
        ->set('reply', 'Cả Apple nữa không?')->call('sendReply')->assertHasNoErrors();

    expect($q->fresh()->status)->toBe(QuestionStatus::Open)
        ->and(Answer::latest('id')->first()->kind)->toBe(AnswerKind::Followup)
        // Dòng hỏi tiếp không tính là câu trả lời còn hiệu lực.
        ->and($q->currentAnswers()->count())->toBe(1);

    expect(fn () => app(AnswerQuestion::class)->followup($this->dung, $q, 'x'))->toThrow(AuthorizationException::class);
});

it('Khách không trả lời được; chỉ hỏi tiếp câu của mình', function () {
    $q = qaAsk($this->guest, $this->v11);
    expect(fn () => app(AnswerQuestion::class)->answer($this->guest, $q, 'x'))->toThrow(AuthorizationException::class);

    $this->actingAs($this->guest);
    $other = qaAsk($this->em, $this->v11);
    qaPage($this->project, ['cau-hoi' => $other->id])->assertSee(__('qa.no_permission_reply'));
});

it('quá trình đã đóng: vẫn trả lời, bổ sung, thay thế được; không hỏi tiếp', function () {
    $q = qaAsk($this->em, $this->v10);
    lockProcess($this->v10);
    $q = $q->fresh();

    app(AnswerQuestion::class)->answer($this->em, $q, 'Trả lời sau khi đóng.');
    app(AnswerQuestion::class)->replace($this->cuong, $q->fresh(), 'Thay thế sau khi đóng.');
    expect(fn () => app(AnswerQuestion::class)->followup($this->em, $q->fresh(), 'x'))->toThrow(ProcessLockedException::class);
    expect($q->fresh()->status)->toBe(QuestionStatus::Answered)->and(Answer::count())->toBe(2);

    qaPage($this->project, ['cau-hoi' => $q->id])
        ->assertSee(__('qa.locked', ['code' => 'v1.0']))
        ->assertDontSee(__('qa.mode_followup'));
});

it('câu trả lời rỗng bị từ chối', function () {
    $q = qaAsk($this->em, $this->v11);
    $this->actingAs($this->dung);
    qaPage($this->project, ['cau-hoi' => $q->id])->set('reply', '   ')->call('sendReply')->assertHasErrors('reply');
    expect(Answer::count())->toBe(0);
});

it('câu trả lời chỉ thêm: không sửa nội dung, không xóa', function () {
    $q = qaAsk($this->em, $this->v11);
    $a = app(AnswerQuestion::class)->answer($this->dung, $q, 'Có.');

    expect(fn () => $a->update(['body' => 'Sửa']))->toThrow(LogicException::class)
        ->and(fn () => $a->delete())->toThrow(LogicException::class);
    expect($a->fresh()->body)->toBe('Có.');
});

// ---------------- Danh sách, lọc

it('lọc theo quá trình, trạng thái, hỏi tôi và tìm kiếm', function () {
    $a = qaAsk($this->em, $this->v11, ['title' => 'Câu A']);
    $b = qaAsk($this->em, $this->v10, ['title' => 'Câu B']);
    $c = qaAsk($this->dung, $this->v11, ['title' => 'Câu C', 'asked_to' => $this->em->id]);
    app(AnswerQuestion::class)->answer($this->dung, $a, 'Có.');

    qaPage($this->project)->assertSee(['Câu A', 'Câu B', 'Câu C'])
        ->call('filterProcess', 'v1.0')->assertSee('Câu B')->assertDontSee('Câu A')
        ->call('filterProcess', '')->call('filterStatus', 'answered')->assertSee('Câu A')->assertDontSee('Câu B')
        ->call('filterStatus', 'mine')->assertSee('Câu C')->assertDontSee('Câu A')->assertDontSee('Câu B')
        ->call('filterStatus', '')->set('search', 'Câu B')->assertSee('Câu B')->assertDontSee('Câu C');
});

it('không chọn được câu hỏi của dự án khác', function () {
    $other = Project::factory()->create();
    $p = Process::factory()->create(['project_id' => $other->id, 'lead_id' => $this->admin->id]);
    $other->members()->attach($this->admin, ['project_role' => ProjectRole::Member]);
    $q = qaAsk($this->admin, $p, ['asked_to' => $this->admin->id]);

    qaPage($this->project, ['cau-hoi' => $q->id])->assertSet('selected', null);
});

// ---------------- Ở chỗ khác: Lịch sử dự án, Việc của tôi

it('thẻ Hỏi & đáp ở Lịch sử dự án liệt kê câu hỏi của quá trình đang chọn', function () {
    qaAsk($this->em, $this->v11, ['title' => 'Câu của v1.1']);
    qaAsk($this->em, $this->v10, ['title' => 'Câu của v1.0']);

    Livewire::withQueryParams(['v' => 'v1.1', 'tab' => 'qa'])->test(History::class, ['project' => $this->project])
        ->assertSee('Câu của v1.1')->assertDontSee('Câu của v1.0')
        ->assertSee(__('qa.ask_for', ['code' => 'v1.1']));
});

it('Việc của tôi hiện các câu hỏi về việc đang chọn', function () {
    $task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id]);
    qaAsk($this->em, $this->v11, ['title' => 'Hỏi về việc này', 'task_id' => $task->id]);

    Livewire::withQueryParams(['viec' => $task->id])->test(MyTasks::class)
        ->assertSee(__('qa.task_block', ['count' => 1]))->assertSee('Hỏi về việc này');
});

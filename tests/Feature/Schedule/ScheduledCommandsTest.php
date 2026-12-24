<?php

use App\Enums\AnswerKind;
use App\Enums\DocumentKind;
use App\Enums\ProjectRole;
use App\Enums\QuestionStatus;
use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Models\Answer;
use App\Models\CompanySetting;
use App\Models\Document;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TimeEntry;
use App\Models\User;
use App\Notifications\AppNotification;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Storage;

/*
| Lệnh chạy hằng ngày: nhắc việc đến hạn (F-NTF-01), xóa hẳn dữ liệu đã xóa mềm quá 90 ngày (KT-12).
| Hôm nay: 23/12/2026 (Thứ Tư) → "ngày mai" là 24/12/2026.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Em']);
    $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    $this->project->members()->attach($this->em, ['project_role' => ProjectRole::Member]);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-12-01', 'planned_end_date' => '2026-12-31']);
});

function dueTask(array $attrs = []): Task
{
    return Task::factory()->create($attrs + [
        'process_id' => test()->v11->id, 'assignee_id' => test()->em->id, 'title' => 'Kết nối API',
        'start_date' => '2026-12-01', 'due_date' => '2026-12-24', 'status' => TaskStatus::Doing,
    ]);
}

it('nhắc việc đến hạn ngày mai: chỉ việc chưa xong, quá trình chưa đóng; chạy lại không gửi trùng', function () {
    $due = dueTask();
    dueTask(['title' => 'Chờ kiểm tra', 'status' => TaskStatus::Review]);
    dueTask(['title' => 'Hạn ngày kia', 'due_date' => '2026-12-25']);
    $closed = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->dung->id]);
    dueTask(['title' => 'Quá trình đã đóng', 'process_id' => $closed->id]);
    Process::whereKey($closed->id)->update(['locked_at' => now()]);

    $this->artisan('gonviec:remind-due')->assertSuccessful();
    $this->artisan('gonviec:remind-due')->assertSuccessful();

    $n = $this->em->notifications()->sole();
    expect($n->type)->toBe('task.due_soon')
        ->and($n->data['path'])->toBe('/my-tasks?viec='.$due->id)
        ->and($n->email_sent_at)->not->toBeNull()
        ->and(AppNotification::text($n->type, $n->data['params']))
        ->toBe('Việc "Kết nối API" (Ra mắt website · v1.1) đến hạn ngày mai, 24/12/2026.');

    // Đổi hạn sang ngày khác rồi lại đến sát hạn: được nhắc lần nữa.
    $due->update(['due_date' => '2026-12-28']);
    $this->travelTo(CarbonImmutable::parse('2026-12-27 07:00', 'Asia/Ho_Chi_Minh'));
    $this->artisan('gonviec:remind-due')->assertSuccessful();
    expect($this->em->notifications()->count())->toBe(2);
});

it('xóa hẳn dữ liệu đã xóa mềm quá 90 ngày, kèm tệp; chưa đủ 90 ngày thì giữ', function () {
    Storage::fake('local');
    Storage::disk('local')->put('p/old.pdf', 'x');
    Storage::disk('local')->put('p/new.pdf', 'x');
    $doc = fn (string $path) => Document::create(['project_id' => $this->project->id, 'process_id' => $this->v11->id,
        'version_no' => 1, 'name' => $path, 'kind' => DocumentKind::Other, 'disk' => 'local', 'storage_path' => $path,
        'original_name' => 'a.pdf', 'extension' => 'pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1,
        'uploaded_by' => $this->dung->id]);

    $oldTask = dueTask(['title' => 'Xóa lâu rồi']);
    TaskProgressLog::create(['task_id' => $oldTask->id, 'user_id' => $this->em->id, 'action' => TaskLogAction::Progress,
        'pct_before' => 0, 'pct_after' => 10, 'status_before' => 'doing', 'status_after' => 'doing']);
    TimeEntry::factory()->create(['task_id' => $oldTask->id, 'user_id' => $this->em->id, 'project_id' => $this->project->id,
        'process_id' => $this->v11->id, 'status' => TimeEntryStatus::Submitted]);
    $keptTask = dueTask(['title' => 'Còn giờ đã duyệt']);
    TimeEntry::factory()->create(['task_id' => $keptTask->id, 'user_id' => $this->em->id, 'project_id' => $this->project->id,
        'process_id' => $this->v11->id, 'status' => TimeEntryStatus::Approved]);
    $recentTask = dueTask(['title' => 'Mới xóa']);

    $oldDoc = $doc('p/old.pdf');
    $recentDoc = $doc('p/new.pdf');

    $question = Question::create(['process_id' => $this->v11->id, 'title' => 'Hỏi', 'body' => 'Nội dung',
        'asked_by' => $this->em->id, 'asked_to' => $this->dung->id, 'status' => QuestionStatus::Answered]);
    $a1 = Answer::create(['question_id' => $question->id, 'process_id' => $this->v11->id, 'body' => 'Trả lời',
        'answered_by' => $this->dung->id, 'kind' => AnswerKind::First]);
    $a2 = Answer::create(['question_id' => $question->id, 'process_id' => $this->v11->id, 'body' => 'Thay thế',
        'answered_by' => $this->dung->id, 'kind' => AnswerKind::Replace]);
    Answer::whereKey($a1->id)->update(['superseded_by' => $a2->id]);

    // Xóa mềm 91 ngày trước (trừ "Mới xóa" và tài liệu mới: 10 ngày trước).
    $this->travelTo(now()->subDays(91));
    foreach ([$oldTask, $keptTask, $oldDoc, $question] as $m) {
        $m->delete();
    }
    $this->travelBack();
    $this->travelTo(CarbonImmutable::parse('2026-12-13 10:00', 'Asia/Ho_Chi_Minh'));
    $recentTask->delete();
    $recentDoc->delete();
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));

    $this->artisan('gonviec:purge-trashed')->assertSuccessful();

    expect(Task::withTrashed()->find($oldTask->id))->toBeNull()
        ->and(TaskProgressLog::where('task_id', $oldTask->id)->exists())->toBeFalse()
        ->and(TimeEntry::withTrashed()->where('task_id', $oldTask->id)->exists())->toBeFalse()
        ->and(Task::withTrashed()->find($keptTask->id))->not->toBeNull()
        ->and(Task::withTrashed()->find($recentTask->id))->not->toBeNull()
        ->and(Document::withTrashed()->find($oldDoc->id))->toBeNull()
        ->and(Document::withTrashed()->find($recentDoc->id))->not->toBeNull()
        ->and(Question::withTrashed()->find($question->id))->toBeNull()
        ->and(Answer::where('question_id', $question->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing('p/old.pdf');
    Storage::disk('local')->assertExists('p/new.pdf');
});

it('lịch chạy có đủ hai lệnh hằng ngày', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('gonviec:remind-due')
        ->expectsOutputToContain('gonviec:purge-trashed')
        ->assertSuccessful();
});

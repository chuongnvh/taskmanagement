<?php

use App\Actions\Documents\UploadDocument;
use App\Enums\DocumentKind;
use App\Enums\ProjectRole;
use App\Livewire\Documents\Attachments;
use App\Livewire\Processes\Create;
use App\Models\Document;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| F-DOC-01 – tài liệu ở các màn hình khác: nút "Tài liệu (n)" ở Lịch sử dự án, phần "Tài liệu đầu vào"
| của biểu mẫu Mở quá trình (F-PRJ-03), tài liệu của việc ở Việc của tôi và Bảng phân công việc.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00', 'Asia/Ho_Chi_Minh'));
    Storage::fake('documents');
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->dung = User::factory()->pm()->create();
    $this->em = User::factory()->create();
    $this->guest = User::factory()->guest()->create();
    $this->project = Project::factory()->create(['code' => 'WEB']);
    $this->project->members()->attach($this->em, ['project_role' => ProjectRole::Member]);
    $this->project->members()->attach($this->dung, ['project_role' => ProjectRole::Member]);
    $this->project->members()->attach($this->guest, ['project_role' => ProjectRole::View]);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id, 'start_date' => '2026-12-01']);
    $this->task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id, 'title' => 'Làm trang chủ',
        'start_date' => '2026-12-01', 'due_date' => '2026-12-20', 'status' => 'doing', 'progress_pct' => 20]);
});

function placePdf(string $name = 'a.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF\n");
}

it('Lịch sử dự án có nút "Tài liệu (n)" đếm tài liệu, không đếm bản cũ; Khách không thấy nút', function () {
    $doc = app(UploadDocument::class)->upload($this->em, $this->v11, placePdf());
    app(UploadDocument::class)->uploadVersion($this->em, $doc, placePdf());
    app(UploadDocument::class)->upload($this->em, $this->v11, placePdf('b.pdf'));

    $this->actingAs($this->em)->get(route('projects.show', $this->project))->assertOk()
        ->assertSee('Tài liệu (2)')
        ->assertSee(route('processes.documents', [$this->project, 'v1.1']), false);

    $this->actingAs($this->guest)->get(route('projects.show', $this->project))->assertOk()
        ->assertDontSee('Tài liệu (');
});

it('Mở quá trình mới: tải kèm tài liệu đầu vào (không bắt buộc), lưu vào quá trình vừa mở', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class, ['project' => $this->project])
        ->set('name', 'Bản sửa lỗi')->set('code', 'v1.2')
        ->set('startDate', '2026-12-10')->set('endDate', '2026-12-31')
        ->set('leadId', (string) $this->dung->id)->set('parallelReason', 'Sửa lỗi gấp')
        ->set('inputFiles', [placePdf('Đặc tả v1.2.pdf'), placePdf('Biên bản họp.pdf')])
        ->set('inputKind', 'requirement')
        ->call('save')->assertHasNoErrors()->assertRedirect();

    $process = Process::where('code', 'v1.2')->sole();
    expect($process->documents()->pluck('name')->sort()->values()->all())->toBe(['Biên bản họp.pdf', 'Đặc tả v1.2.pdf'])
        ->and($process->documents()->pluck('kind')->unique()->all())->toBe([DocumentKind::Requirement]);
});

it('Mở quá trình mới: có tệp bị chặn thì báo lỗi và KHÔNG mở quá trình', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class, ['project' => $this->project])
        ->set('name', 'Bản sửa lỗi')->set('code', 'v1.2')
        ->set('startDate', '2026-12-10')->set('endDate', '2026-12-31')
        ->set('leadId', (string) $this->dung->id)->set('parallelReason', 'Sửa lỗi gấp')
        ->set('inputFiles', [placePdf(), UploadedFile::fake()->createWithContent('hack.php', '<?php echo 1;')])
        ->call('save')->assertHasErrors('inputFiles.1');

    expect(Process::where('code', 'v1.2')->exists())->toBeFalse()->and(Document::count())->toBe(0);
});

it('tài liệu của việc: người làm tải lên ở Việc của tôi; hiện trong khối của việc và trang Tài liệu', function () {
    $this->actingAs($this->em);
    $this->get(route('my-tasks', ['viec' => $this->task->id]))->assertOk()->assertSee('Tài liệu (0)');

    Livewire::test(Attachments::class, ['processId' => $this->v11->id, 'taskId' => $this->task->id])
        ->set('file', placePdf('Ảnh chụp lỗi.pdf'))->call('saveUpload')->assertHasNoErrors()
        ->assertSee('Ảnh chụp lỗi.pdf')->assertSee('Tài liệu (1)');

    $doc = Document::sole();
    expect($doc->task_id)->toBe($this->task->id)->and($doc->kind)->toBe(DocumentKind::Other);

    $this->get(route('processes.documents', [$this->project, 'v1.1']))->assertSee('Ảnh chụp lỗi.pdf')->assertSee('Việc: Làm trang chủ');
});

it('khối tài liệu của việc: Khách không thấy gì; không gắn được vào việc của quá trình khác', function () {
    app(UploadDocument::class)->upload($this->em, $this->v11, placePdf('Bí mật.pdf'), ['task_id' => $this->task->id]);

    $this->actingAs($this->guest);
    Livewire::test(Attachments::class, ['processId' => $this->v11->id, 'taskId' => $this->task->id])
        ->assertDontSee('Bí mật.pdf')->call('saveUpload')->assertForbidden();

    $other = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->dung->id]);
    $this->actingAs($this->em);
    Livewire::test(Attachments::class, ['processId' => $other->id, 'taskId' => $this->task->id])->assertNotFound();
});

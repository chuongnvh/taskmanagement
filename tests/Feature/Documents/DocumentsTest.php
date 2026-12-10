<?php

use App\Actions\Documents\DeleteDocument;
use App\Actions\Documents\UploadDocument;
use App\Enums\DocumentKind;
use App\Enums\ProjectRole;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Processes\Documents;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F-DOC-01 Tài liệu theo quá trình: tải lên (50 MB, chặn tệp mã), nhiều phiên bản, xem trước, tải xuống, xóa, quyền.
*/

const PDF_CONTENT = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

beforeEach(function () {
    Storage::fake('documents');
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->cuong = User::factory()->pm()->create();
    $this->dung = User::factory()->pm()->create();
    $this->em = User::factory()->create();
    $this->viewer = User::factory()->create();
    $this->guest = User::factory()->guest()->create();
    $this->outsider = User::factory()->create();
    $this->project = Project::factory()->create(['code' => 'WEB']);
    foreach ([$this->cuong, $this->dung, $this->em] as $u) {
        $this->project->members()->attach($u, ['project_role' => ProjectRole::Member]);
    }
    $this->project->members()->attach($this->viewer, ['project_role' => ProjectRole::View]);
    $this->project->members()->attach($this->guest, ['project_role' => ProjectRole::View]);
    $this->v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id, 'start_date' => '2026-11-01']);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id, 'start_date' => '2026-12-01']);
    $this->actingAs($this->em);
});

function pdf(string $name = 'yeu-cau.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, PDF_CONTENT);
}

function uploadDoc(User $who, Process $process, ?UploadedFile $file = null, array $data = []): Document
{
    return app(UploadDocument::class)->upload($who, $process, $file ?? pdf(), $data);
}

function docsPage(Process $process)
{
    return Livewire::test(Documents::class, ['project' => $process->project, 'process' => $process]);
}

it('tải lên tài liệu: lưu tên ngẫu nhiên trên ổ riêng, loại tệp do máy chủ nhận diện', function () {
    docsPage($this->v11)->call('openUpload')
        ->set('file', pdf('Đặc tả v1.1.pdf'))->set('uKind', 'requirement')
        ->call('saveUpload')->assertHasNoErrors()->assertSee('Đã tải lên');

    $doc = Document::sole();
    expect($doc->name)->toBe('Đặc tả v1.1.pdf')
        ->and($doc->kind)->toBe(DocumentKind::Requirement)
        ->and($doc->version_no)->toBe(1)
        ->and($doc->root_document_id)->toBeNull()
        ->and($doc->mime_type)->toBe('application/pdf')
        ->and($doc->extension)->toBe('pdf')
        ->and($doc->project_id)->toBe($this->project->id)
        ->and($doc->uploaded_by)->toBe($this->em->id)
        ->and($doc->storage_path)->not->toContain('Đặc tả')
        ->and($doc->storage_path)->toStartWith('project-'.$this->project->id.'/process-'.$this->v11->id.'/');
    Storage::disk('documents')->assertExists($doc->storage_path);
});

it('chặn tệp mã và tệp chạy: theo đuôi tệp và theo nội dung thật (kể cả đổi đuôi)', function (string $name, string $content) {
    expect(fn () => uploadDoc($this->em, $this->v11, UploadedFile::fake()->createWithContent($name, $content)))
        ->toThrow(ValidationException::class);
    expect(Document::count())->toBe(0);
})->with([
    'đuôi .php' => ['loi.php', 'xin chào'],
    'đuôi .js' => ['app.js', 'console.log(1)'],
    'đuôi .exe' => ['cai-dat.exe', 'abc'],
    'đuôi .sh' => ['chay.sh', 'echo 1'],
    'đuôi .bat' => ['chay.bat', 'echo 1'],
    'đuôi .svg' => ['hinh.svg', '<svg></svg>'],
    'đuôi viết hoa .PHP' => ['LOI.PHP', 'x'],
    'mã PHP đổi đuôi .jpg' => ['anh.jpg', "\xFF\xD8\xFF\xE0 dữ liệu ảnh <?php system(\$_GET['c']); ?>"],
    'tệp chạy Windows đổi đuôi .pdf' => ['tai-lieu.pdf', "MZ\x90\x00\x03\x00\x00\x00"],
    'tệp chạy Linux đổi đuôi .doc' => ['bao-cao.doc', "\x7FELF\x02\x01\x01"],
    'kịch bản shell đổi đuôi .txt' => ['ghi-chu.txt', "#!/bin/sh\nrm -rf /\n"],
    'trang web đổi đuôi .txt' => ['ghi-chu.txt', '<!DOCTYPE html><html><script>alert(1)</script></html>'],
    'SVG đổi đuôi .png' => ['hinh.png', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"></svg>'],
]);

it('nhận tệp thường: PDF, Word, ảnh, tệp nén, văn bản', function (string $name, string $content) {
    $doc = uploadDoc($this->em, $this->v11, UploadedFile::fake()->createWithContent($name, $content));
    expect($doc->exists)->toBeTrue();
})->with([
    'pdf' => ['a.pdf', PDF_CONTENT],
    'docx (zip)' => ['a.docx', "PK\x03\x04\x14\x00\x06\x00 noi dung"],
    'ảnh png' => ['a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')],
    'zip' => ['a.zip', "PK\x03\x04\x0A\x00\x00\x00"],
    'txt' => ['ghi-chu.txt', "Biên bản họp ngày 08/12.\nCần thêm nút thanh toán.\n"],
]);

it('tệp quá 50 MB bị từ chối', function () {
    $big = UploadedFile::fake()->create('lon.pdf', 51201);

    expect(fn () => uploadDoc($this->em, $this->v11, $big))->toThrow(ValidationException::class);
    docsPage($this->v11)->call('openUpload')->set('file', $big)->call('saveUpload')->assertHasErrors('file');
    expect(Document::count())->toBe(0);
});

it('Tải phiên bản mới: tăng số phiên bản, chép loại và chỗ gắn từ bản đầu; danh sách chỉ hiện bản mới nhất', function () {
    $task = Task::factory()->create(['process_id' => $this->v11->id, 'assignee_id' => $this->em->id]);
    $first = uploadDoc($this->em, $this->v11, pdf('thiet-ke.pdf'), ['kind' => 'design', 'task_id' => $task->id]);

    docsPage($this->v11)->call('select', $first->id)->call('openVersionUpload')
        ->set('versionFile', pdf('thiet-ke-sua.pdf'))->call('uploadVersion')->assertHasNoErrors()
        ->assertSee('Đã tải lên phiên bản v2');
    $v3 = app(UploadDocument::class)->uploadVersion($this->dung, $first->fresh(), pdf('thiet-ke-final.pdf'));

    expect($v3->version_no)->toBe(3)
        ->and($v3->root_document_id)->toBe($first->id)
        ->and($v3->kind)->toBe(DocumentKind::Design)
        ->and($v3->task_id)->toBe($task->id)
        ->and($v3->original_name)->toBe('thiet-ke-final.pdf')
        ->and($v3->name)->toBe('thiet-ke.pdf');

    // Tải phiên bản mới từ một bản cũ vẫn tính theo cả nhóm.
    $v2 = Document::where('version_no', 2)->sole();
    expect(app(UploadDocument::class)->uploadVersion($this->em, $v2, pdf())->version_no)->toBe(4);

    $page = docsPage($this->v11);
    expect($page->instance()->documents->pluck('version_no')->all())->toBe([4]);
    $page->call('select', $first->id)->assertSee('Các phiên bản (4)');

    // Tệp trùng tên tải bằng nút thường là tài liệu riêng.
    uploadDoc($this->em, $this->v11, pdf('thiet-ke.pdf'));
    expect(docsPage($this->v11)->instance()->documents)->toHaveCount(2);
});

it('lọc theo loại và tìm theo tên', function () {
    uploadDoc($this->em, $this->v11, pdf('Đặc tả.pdf'), ['kind' => 'requirement']);
    uploadDoc($this->em, $this->v11, pdf('Bản vẽ.pdf'), ['kind' => 'design']);
    uploadDoc($this->em, $this->v10, pdf('Tài liệu v1.0.pdf'), ['kind' => 'design']);

    $page = docsPage($this->v11);
    expect($page->instance()->documents->pluck('name')->sort()->values()->all())->toBe(['Bản vẽ.pdf', 'Đặc tả.pdf'])
        ->and($page->instance()->kindCounts)->toBe(['design' => 1, 'requirement' => 1]);

    $page->call('filterKind', 'design');
    expect($page->instance()->documents->pluck('name')->all())->toBe(['Bản vẽ.pdf']);

    $page->call('filterKind', '')->set('search', 'đặc');
    expect($page->instance()->documents->pluck('name')->all())->toBe(['Đặc tả.pdf']);
});

it('tải xuống và xem trước qua đường dẫn có kiểm tra quyền', function () {
    $pdf = uploadDoc($this->em, $this->v11, pdf('Đặc tả.pdf'));
    $txt = uploadDoc($this->em, $this->v11, UploadedFile::fake()->createWithContent('ghi-chu.txt', 'xin chao'));

    $download = $this->get(route('documents.download', $pdf))->assertOk()
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    // Tên tệp có dấu được gửi dạng UTF-8 (filename*), kèm tên dự phòng không dấu.
    expect($download->headers->get('Content-Disposition'))->toStartWith('attachment')
        ->toContain("filename*=utf-8''".rawurlencode('Đặc tả.pdf'));
    $this->get(route('documents.preview', $pdf))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('documents.preview', $txt))->assertNotFound();

    foreach ([$this->guest, $this->outsider] as $user) {
        $this->actingAs($user)->get(route('documents.download', $pdf))->assertForbidden();
        $this->actingAs($user)->get(route('documents.preview', $pdf))->assertForbidden();
    }
});

it('quyền xem trang: thành viên và Quản lý xem được; Khách và người ngoài dự án không', function () {
    $this->get(route('processes.documents', [$this->project, 'v1.1']))->assertOk();
    $this->actingAs($this->viewer)->get(route('processes.documents', [$this->project, 'v1.1']))->assertOk();
    $this->actingAs($this->admin)->get(route('processes.documents', [$this->project, 'v1.1']))->assertOk();
    $this->actingAs($this->guest)->get(route('processes.documents', [$this->project, 'v1.1']))->assertForbidden();
    $this->actingAs($this->outsider)->get(route('processes.documents', [$this->project, 'v1.1']))->assertForbidden();
});

it('tải lên: người "Chỉ xem" tải được; Khách và người ngoài dự án không, kể cả gửi thẳng', function () {
    foreach ([$this->guest, $this->outsider] as $user) {
        expect(fn () => uploadDoc($user, $this->v11))->toThrow(AuthorizationException::class);
    }
    $this->actingAs($this->guest);
    docsPage($this->v11)->assertForbidden();
    expect(Document::count())->toBe(0);

    $this->actingAs($this->viewer);
    docsPage($this->v11)->assertSee('Tải lên tài liệu')->call('openUpload')
        ->set('file', pdf('Ghi chú khách hàng.pdf'))->call('saveUpload')->assertHasNoErrors();
    expect(Document::sole()->uploaded_by)->toBe($this->viewer->id)
        ->and(uploadDoc($this->admin, $this->v11)->exists)->toBeTrue();
});

it('xóa tài liệu của chính mình: được khi mọi phiên bản đều của mình; có phiên bản của người khác thì không', function () {
    $own = uploadDoc($this->viewer, $this->v11, pdf('Của tôi.pdf'));
    app(UploadDocument::class)->uploadVersion($this->viewer, $own, pdf());
    $mixed = uploadDoc($this->em, $this->v11, pdf('Chung.pdf'));
    app(UploadDocument::class)->uploadVersion($this->viewer, $mixed, pdf());
    $others = uploadDoc($this->em, $this->v11, pdf('Của Em.pdf'));

    $this->actingAs($this->viewer);
    docsPage($this->v11)->call('select', $mixed->id)->assertDontSee('Xóa tài liệu')->call('deleteDocument')->assertForbidden();
    docsPage($this->v11)->call('select', $others->id)->assertDontSee('Xóa tài liệu')->call('deleteDocument')->assertForbidden();
    expect(fn () => app(DeleteDocument::class)->handle($this->em, $mixed))->toThrow(AuthorizationException::class);

    docsPage($this->v11)->call('select', $own->id)->assertSee('Xóa tài liệu')
        ->call('deleteDocument')->call('deleteDocument')->assertSee('Đã xóa tài liệu');
    app(DeleteDocument::class)->handle($this->em, $others);

    expect(Document::pluck('name')->unique()->values()->all())->toBe(['Chung.pdf']);
});

it('xóa: bấm hai lần, xóa mọi phiên bản, ghi nhật ký; trưởng nhóm quá trình khác không xóa được tài liệu của người khác', function () {
    $doc = uploadDoc($this->em, $this->v11);
    app(UploadDocument::class)->uploadVersion($this->em, $doc, pdf());

    expect(fn () => app(DeleteDocument::class)->handle($this->cuong, $doc))->toThrow(AuthorizationException::class);
    $this->actingAs($this->cuong);
    docsPage($this->v11)->call('select', $doc->id)->assertDontSee('Xóa tài liệu')->call('deleteDocument')->assertForbidden();

    $this->actingAs($this->dung);
    $page = docsPage($this->v11)->call('select', $doc->id)->call('deleteDocument')->assertSee('Bấm lần nữa');
    expect(Document::count())->toBe(2);

    $page->call('deleteDocument')->assertSee('Đã xóa tài liệu');
    expect(Document::count())->toBe(0)
        ->and(Document::onlyTrashed()->count())->toBe(2)
        ->and(ActivityLog::where('action', 'document.delete')->sole()->data['versions'])->toBe(2);

    $this->get(route('documents.download', $doc))->assertNotFound();
});

it('quá trình đã đóng: chỉ xem và tải về; không tải lên, không tải phiên bản mới, không xóa', function () {
    $doc = uploadDoc($this->em, $this->v11);
    $this->v11->update(['locked_at' => now(), 'status' => 'done']);

    $this->get(route('documents.download', $doc))->assertOk();
    docsPage($this->v11)->assertSee('đã đóng')->assertDontSee('Tải lên tài liệu')->call('openUpload')->assertForbidden();

    expect(fn () => uploadDoc($this->em, $this->v11->fresh()))->toThrow(ProcessLockedException::class)
        ->and(fn () => app(UploadDocument::class)->uploadVersion($this->em, $doc->fresh(), pdf()))->toThrow(ProcessLockedException::class)
        ->and(fn () => app(DeleteDocument::class)->handle($this->admin, $doc->fresh()))->toThrow(ProcessLockedException::class);
});

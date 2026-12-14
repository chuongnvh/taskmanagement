<?php

namespace App\Livewire\Processes;

use App\Actions\Documents\DeleteDocument;
use App\Actions\Documents\UploadDocument;
use App\Enums\DocumentKind;
use App\Models\Document;
use App\Models\Process;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * F-DOC-01 Tài liệu theo quá trình: lọc theo loại, tìm theo tên, xem trước PDF và ảnh, tải xuống;
 * nhiều phiên bản ("Tải phiên bản mới", xem và tải bản cũ); xóa (mọi phiên bản, bấm hai lần).
 * Danh sách chỉ hiện bản mới nhất của mỗi tài liệu, gồm cả tài liệu tải lên từ công việc, câu hỏi.
 * Quyền: DocumentPolicy. Quá trình đã đóng: chỉ xem và tải về.
 */
class Documents extends Component
{
    use AuthorizesRequests, WithFileUploads;

    #[Locked]
    public int $projectId;

    #[Locked]
    public int $processId;

    /** Lọc theo loại; trống = tất cả. */
    #[Url(as: 'loai')]
    public string $kind = '';

    #[Url(as: 'q')]
    public string $search = '';

    /** Tài liệu đang chọn (id bản đầu của nhóm). */
    #[Url(as: 'tai-lieu')]
    public ?int $selected = null;

    /** Phiên bản đang xem trong nhóm; null = bản mới nhất. */
    public ?int $versionId = null;

    // Biểu mẫu "Tải lên tài liệu"
    public bool $showUpload = false;

    public $file = null;

    public string $uName = '';

    public string $uKind = 'requirement';

    // "Tải phiên bản mới" cho tài liệu đang chọn
    public bool $showVersionUpload = false;

    public $versionFile = null;

    public bool $confirmDelete = false;

    public string $notice = '';

    public function boot(): void
    {
        if (isset($this->processId)) {
            $this->authorize('viewAny', [Document::class, Process::findOrFail($this->processId)]);
        }
    }

    public function mount(Project $project, Process $process): void
    {
        $this->authorize('viewAny', [Document::class, $process]);
        $this->projectId = $project->id;
        $this->processId = $process->id;

        if (! DocumentKind::tryFrom($this->kind)) {
            $this->kind = '';
        }
        if ($this->selected !== null && $this->current === null) {
            $this->selected = null;
        }
    }

    public function filterKind(string $kind): void
    {
        $this->kind = DocumentKind::tryFrom($kind) ? $kind : '';
    }

    public function select(int $rootId): void
    {
        $this->selected = $rootId;
        $this->versionId = null;
        $this->showVersionUpload = false;
        $this->confirmDelete = false;
        $this->versionFile = null;
        $this->resetErrorBag();
        unset($this->current, $this->versions);
    }

    public function showVersion(int $documentId): void
    {
        $this->versionId = $this->versions->contains('id', $documentId) ? $documentId : null;
    }

    // ---- Tải lên ----

    public function openUpload(): void
    {
        $this->authorizeUpload();
        $this->reset('file', 'uName');
        $this->uKind = DocumentKind::Requirement->value;
        $this->resetErrorBag();
        $this->showUpload = true;
    }

    public function closeUpload(): void
    {
        $this->reset('showUpload', 'file', 'uName');
        $this->resetErrorBag();
    }

    public function saveUpload(UploadDocument $action): void
    {
        $this->authorizeUpload();
        $this->validate([
            'file' => ['required', 'file', 'max:'.config('gonviec.upload_max_kb')],
            'uName' => ['nullable', 'string', 'max:250'],
            'uKind' => ['required', Rule::enum(DocumentKind::class)],
        ], attributes: ['file' => __('document.file'), 'uName' => __('document.name'), 'uKind' => __('document.kind_label')]);

        $document = $action->upload(auth()->user(), $this->process, $this->file, ['name' => $this->uName, 'kind' => $this->uKind]);

        $this->closeUpload();
        $this->kind = '';
        $this->search = '';
        $this->select($document->id);
        $this->notice = __('document.uploaded', ['name' => $document->name]);
        $this->refresh();
    }

    public function openVersionUpload(): void
    {
        $this->authorizeUpload();
        $this->reset('versionFile');
        $this->resetErrorBag();
        $this->showVersionUpload = true;
    }

    public function uploadVersion(UploadDocument $action): void
    {
        $this->authorizeUpload();
        abort_if($this->current === null, 404);
        $this->validate(['versionFile' => ['required', 'file', 'max:'.config('gonviec.upload_max_kb')]],
            attributes: ['versionFile' => __('document.file')]);

        $document = $action->uploadVersion(auth()->user(), $this->current, $this->versionFile, 'versionFile');

        $this->reset('showVersionUpload', 'versionFile', 'versionId');
        $this->notice = __('document.version_uploaded', ['name' => $document->name, 'version' => $document->version_no]);
        $this->refresh();
    }

    private function authorizeUpload(): void
    {
        $this->authorize('upload', [Document::class, $this->process]);
        abort_if($this->process->isLocked(), 403);
    }

    // ---- Xóa (mọi phiên bản, bấm hai lần) ----

    public function deleteDocument(DeleteDocument $action): void
    {
        $document = $this->current;
        abort_if($document === null, 404);
        $this->authorize('delete', $document);
        abort_if($this->process->isLocked(), 403);

        if (! $this->confirmDelete) {
            $this->confirmDelete = true;

            return;
        }

        $action->handle(auth()->user(), $document);
        $this->notice = __('document.deleted', ['name' => $document->name]);
        $this->selected = null;
        $this->confirmDelete = false;
        $this->refresh();
    }

    private function refresh(): void
    {
        unset($this->documents, $this->kindCounts, $this->current, $this->versions);
    }

    // ---- Dữ liệu ----

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    #[Computed]
    public function process(): Process
    {
        return Process::with('lead')->findOrFail($this->processId);
    }

    /** Các quá trình của dự án, để chuyển nhanh. */
    #[Computed]
    public function processes(): Collection
    {
        return $this->project->processes()->orderBy('start_date')->orderBy('id')->get(['id', 'code', 'name']);
    }

    /** Bản mới nhất của mỗi tài liệu trong quá trình, theo bộ lọc. */
    #[Computed]
    public function documents(): Collection
    {
        $q = trim($this->search);

        $documents = Document::query()
            ->where('process_id', $this->processId)
            ->latestVersions()
            ->when($this->kind !== '', fn ($query) => $query->where('kind', $this->kind))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('original_name', 'like', '%'.$q.'%')))
            ->with(['uploader', 'task'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $documents;
    }

    /** Số tài liệu (bản mới nhất) theo loại, cho các nút lọc. */
    #[Computed]
    public function kindCounts(): array
    {
        return Document::query()
            ->where('process_id', $this->processId)
            ->latestVersions()
            ->select('kind', DB::raw('count(*) as total'))
            ->groupBy('kind')
            ->pluck('total', 'kind')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    /** Bản mới nhất của tài liệu đang chọn. */
    #[Computed]
    public function current(): ?Document
    {
        if ($this->selected === null) {
            return null;
        }

        return Document::query()
            ->where('process_id', $this->processId)
            ->group($this->selected)
            ->with(['uploader', 'task'])
            ->orderByDesc('version_no')
            ->first();
    }

    /** Mọi phiên bản của tài liệu đang chọn, mới nhất trước. */
    #[Computed]
    public function versions(): Collection
    {
        if ($this->current === null) {
            return collect();
        }

        return Document::query()->group($this->current->rootId())->with('uploader')->orderByDesc('version_no')->get();
    }

    /** Phiên bản đang xem trong khung bên phải. */
    public function shown(): ?Document
    {
        return $this->versionId ? $this->versions->firstWhere('id', $this->versionId) : $this->current;
    }

    public function render()
    {
        return view('livewire.processes.documents')
            ->title(__('document.title', ['code' => $this->process->code]));
    }
}

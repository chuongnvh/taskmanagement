<?php

namespace App\Livewire\Documents;

use App\Actions\Documents\UploadDocument;
use App\Enums\DocumentKind;
use App\Models\Document;
use App\Models\Process;
use App\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Khối "Tài liệu (n)" gắn với một công việc (F-TSK-02, F-TSK-01 biểu mẫu sửa việc; bước 3c thêm câu hỏi).
 * Hiện bản mới nhất của từng tài liệu gắn với việc; xem trước, tải về; tải lên tài liệu mới (chọn loại,
 * mặc định "Khác"). Phiên bản mới và xóa làm ở trang Tài liệu của quá trình.
 * Người không có quyền xem tài liệu (Khách) thì khối này không hiện gì.
 */
class Attachments extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $processId;

    #[Locked]
    public ?int $taskId = null;

    public $file = null;

    public string $kind = 'other';

    public string $notice = '';

    public function mount(int $processId, ?int $taskId = null): void
    {
        $this->processId = $processId;
        $this->taskId = $taskId;

        // Việc phải thuộc đúng quá trình.
        abort_if($taskId !== null && ! Task::whereKey($taskId)->where('process_id', $processId)->exists(), 404);
    }

    public function saveUpload(UploadDocument $action): void
    {
        abort_unless($this->canUpload(), 403);
        $this->validate([
            'file' => ['required', 'file', 'max:'.config('gonviec.upload_max_kb')],
            'kind' => ['required', Rule::enum(DocumentKind::class)],
        ], [], ['file' => __('document.file')]);

        $document = $action->upload(auth()->user(), $this->process, $this->file, [
            'kind' => $this->kind,
            'task_id' => $this->taskId,
        ]);

        $this->reset('file');
        $this->kind = DocumentKind::Other->value;
        $this->notice = __('document.uploaded', ['name' => $document->name]);
        unset($this->documents);
    }

    #[Computed]
    public function process(): Process
    {
        return Process::with('project')->findOrFail($this->processId);
    }

    public function canView(): bool
    {
        return Gate::allows('viewAny', [Document::class, $this->process]);
    }

    public function canUpload(): bool
    {
        return $this->canView()
            && ! $this->process->isLocked()
            && Gate::allows('upload', [Document::class, $this->process]);
    }

    /** Bản mới nhất của các tài liệu gắn với việc. */
    #[Computed]
    public function documents(): Collection
    {
        if (! $this->canView()) {
            return collect();
        }

        return Document::query()
            ->where('process_id', $this->processId)
            ->where('task_id', $this->taskId)
            ->latestVersions()
            ->with('uploader')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function render()
    {
        return view('livewire.documents.attachments');
    }
}

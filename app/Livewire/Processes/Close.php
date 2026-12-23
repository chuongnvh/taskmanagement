<?php

namespace App\Livewire\Processes;

use App\Actions\Processes\CloseProcess;
use App\Enums\QuestionStatus;
use App\Enums\TaskStatus;
use App\Models\Process;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * F-PRJ-04 Đóng quá trình và nghiệm thu: trưởng nhóm của quá trình hoặc Quản lý.
 * Theo bản thiết kế "Đóng quá trình và nghiệm thu", bỏ phần "Danh sách thay đổi" và lựa chọn xử lý việc chưa xong
 * (đặc tả: việc, câu hỏi chưa xong chỉ là ghi chú). Ba phần: 1. Kiểm tra · 2. Nghiệm thu · 3. Xác nhận và khóa.
 * Quy tắc lưu: App\Actions\Processes\CloseProcess.
 */
class Close extends Component
{
    use AuthorizesRequests, WithFileUploads;

    #[Locked]
    public int $projectId;

    #[Locked]
    public int $processId;

    public string $result = '';

    /** Người ký duyệt: 'internal' (người trong công ty) hoặc 'external' (gõ tên người bên ngoài). */
    public string $approverMode = 'internal';

    public string $approverId = '';

    public string $approverLabel = '';

    public string $note = '';

    /** Biên bản mới chọn để tải lên. */
    public $minutes = null;

    /** Bỏ biên bản đã có từ lần đóng trước. */
    public bool $removeMinutes = false;

    public bool $confirmed = false;

    /** Vừa đóng xong ở trang này: hiện khung "Đã đóng và khóa". */
    public bool $justClosed = false;

    public function mount(Project $project, Process $process): void
    {
        $this->authorize('close', $process);
        $this->projectId = $project->id;
        $this->processId = $process->id;

        // Đóng lại sau khi mở lại: biểu mẫu hiện sẵn thông tin nghiệm thu cũ.
        if ($a = $process->acceptance()->first()) {
            $this->result = $a->result?->value ?? '';
            $this->approverId = $a->approver_id ? (string) $a->approver_id : '';
            $this->approverLabel = (string) $a->approver_label;
            $this->approverMode = $a->approver_id === null && $a->approver_label ? 'external' : 'internal';
            $this->note = (string) $a->note;
        }
    }

    public function updatedMinutes(): void
    {
        $this->resetErrorBag('minutes');
        $this->validateOnly('minutes', ['minutes' => ['nullable', 'file', 'max:'.config('gonviec.upload_max_kb')]],
            attributes: ['minutes' => __('acceptance.minutes')]);
    }

    public function clearMinutes(): void
    {
        $this->minutes = null;
        $this->removeMinutes = true;
    }

    public function save(CloseProcess $action): void
    {
        $this->resetErrorBag();

        if (! $this->confirmed) {
            $this->addError('confirmed', __('acceptance.errors.confirm'));

            return;
        }

        $this->validate(['minutes' => ['nullable', 'file', 'max:'.config('gonviec.upload_max_kb')]],
            attributes: ['minutes' => __('acceptance.minutes')]);

        $external = $this->approverMode === 'external';

        $action->close(auth()->user(), $this->process, [
            'result' => $this->result,
            'approver_id' => $external ? null : $this->approverId,
            'approver_label' => $external ? $this->approverLabel : null,
            'note' => $this->note,
            'remove_minutes' => $this->removeMinutes,
        ], $this->minutes);

        $this->minutes = null;
        $this->justClosed = true;
        unset($this->process);
    }

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    #[Computed]
    public function process(): Process
    {
        return Process::with(['lead', 'acceptance.minutes', 'acceptance.approver'])->findOrFail($this->processId);
    }

    /** Việc chưa xong (mọi trạng thái trừ Hoàn thành và Hủy): chỉ để người đóng biết. */
    #[Computed]
    public function openTasks(): Collection
    {
        return $this->process->tasks()->with('assignee:id,full_name')
            ->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Cancelled->value])
            ->orderBy('due_date')->get();
    }

    #[Computed]
    public function taskCounts(): array
    {
        $tasks = $this->process->tasks()->where('status', '!=', TaskStatus::Cancelled->value);

        return ['total' => (clone $tasks)->count(), 'done' => (clone $tasks)->where('status', TaskStatus::Done->value)->count()];
    }

    #[Computed]
    public function openQuestions(): Collection
    {
        return $this->process->questions()->where('status', QuestionStatus::Open->value)->latest()->get(['id', 'title']);
    }

    #[Computed]
    public function pendingHours(): int
    {
        return CloseProcess::pendingHours($this->process);
    }

    #[Computed]
    public function approvers(): Collection
    {
        return CloseProcess::approverCandidates();
    }

    public function render()
    {
        return view('livewire.processes.close')
            ->title(__('acceptance.title', ['code' => $this->process->code]));
    }
}

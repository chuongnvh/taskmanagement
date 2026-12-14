<?php

namespace App\Livewire\Tasks;

use App\Actions\Tasks\UpdateTaskProgress;
use App\Enums\PermissionCode;
use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Support\TaskDue;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F-TSK-02 Việc của tôi: mọi việc được giao cho mình ở mọi dự án, chia nhóm; chọn một việc để cập nhật
 * % tiến độ, ghi chú, báo vướng mắc, báo hoàn thành. Đây là nơi DUY NHẤT sửa % tiến độ.
 * Ô nhập giờ (F-TSK-03): giai đoạn 4. Tài liệu và hỏi đáp của việc: bước 3b, 3c.
 */
class MyTasks extends Component
{
    use AuthorizesRequests;

    /** Thứ tự nhóm theo đặc tả. Việc Hủy không hiện. */
    public const GROUPS = ['rework', 'overdue', 'soon', 'doing', 'todo', 'review', 'done'];

    /** Việc đang mở khung cập nhật. */
    #[Url(as: 'viec')]
    public ?int $selected = null;

    /** Bản nháp của khung cập nhật. */
    public int $pct = 0;

    public string $note = '';

    public bool $needsHelp = false;

    public string $notice = '';

    public function boot(): void
    {
        $this->authorize(PermissionCode::TaskUpdateOwn->value);
    }

    public function mount(): void
    {
        if ($this->selected !== null && $this->current === null) {
            $this->selected = null;
        }
        $this->loadDraft();
    }

    public function select(int $taskId): void
    {
        $this->selected = $taskId;
        unset($this->current, $this->logs, $this->reworkReason);

        if ($this->current === null) {
            $this->selected = null;
        }
        $this->notice = '';
        $this->resetErrorBag();
        $this->loadDraft();
    }

    public function setPct(int $pct): void
    {
        $this->pct = max(0, min(100, $pct));
    }

    public function save(UpdateTaskProgress $action): void
    {
        $task = $this->current;
        abort_if($task === null, 404);

        $action->handle(auth()->user(), $task, (int) $this->pct, $this->note, $this->needsHelp);

        $this->notice = $task->status === TaskStatus::Review
            ? __('my_tasks.submitted', ['lead' => $task->process->lead->full_name])
            : __('my_tasks.saved');
        unset($this->tasks, $this->groups, $this->current, $this->logs, $this->reworkReason);
        $this->loadDraft();
    }

    private function loadDraft(): void
    {
        $task = $this->current;
        $this->pct = (int) ($task?->progress_pct ?? 0);
        $this->needsHelp = (bool) ($task?->needs_help ?? false);
        $this->note = '';
    }

    #[Computed]
    public function today(): CarbonImmutable
    {
        return TaskDue::today();
    }

    /** Việc được giao cho mình, trừ việc Hủy; bỏ việc của dự án, quá trình đã xóa. */
    #[Computed]
    public function tasks(): Collection
    {
        return Task::query()
            ->where('assignee_id', auth()->id())
            ->where('status', '!=', TaskStatus::Cancelled)
            ->whereHas('process', fn ($q) => $q->whereHas('project'))
            ->with(['process.project', 'process.lead', 'requirement'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();
    }

    /** @return array<string, Collection<int, Task>> nhóm → việc, theo thứ tự GROUPS. */
    #[Computed]
    public function groups(): array
    {
        $byGroup = $this->tasks->groupBy(fn (Task $task) => $this->groupOf($task));

        return collect(self::GROUPS)->mapWithKeys(fn (string $key) => [$key => $byGroup->get($key, collect())->values()])->all();
    }

    /** Mỗi việc thuộc đúng một nhóm, xét theo thứ tự của đặc tả. */
    public function groupOf(Task $task): string
    {
        return match (true) {
            $task->status === TaskStatus::Rework => 'rework',
            $task->status === TaskStatus::Done => 'done',
            $task->status === TaskStatus::Review => 'review',
            $task->isOverdue($this->today) => 'overdue',
            TaskDue::daysLeft($task, $this->today) <= TaskDue::SOON_DAYS => 'soon',
            $task->status === TaskStatus::Doing => 'doing',
            default => 'todo',
        };
    }

    public function dueInfo(Task $task): array
    {
        return TaskDue::info($task, $this->today);
    }

    #[Computed]
    public function current(): ?Task
    {
        return $this->selected === null ? null : $this->tasks->firstWhere('id', $this->selected);
    }

    /** Nhật ký cập nhật của việc đang chọn, mới nhất trước. */
    #[Computed]
    public function logs(): Collection
    {
        if ($this->current === null) {
            return collect();
        }

        return TaskProgressLog::query()
            ->where('task_id', $this->current->id)
            ->with('user')
            ->orderByDesc('id')
            ->get();
    }

    /** Lý do trả lại gần nhất, hiện khi việc đang "Lỗi, sửa lại". */
    #[Computed]
    public function reworkReason(): ?string
    {
        if ($this->current?->status !== TaskStatus::Rework) {
            return null;
        }

        return $this->logs->first(fn (TaskProgressLog $log) => in_array($log->action, [TaskLogAction::Return, TaskLogAction::Reopen], true))?->note;
    }

    public function render()
    {
        return view('livewire.tasks.my-tasks')->title(__('nav.my_tasks'));
    }
}

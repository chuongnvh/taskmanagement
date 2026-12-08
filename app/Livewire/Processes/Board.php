<?php

namespace App\Livewire\Processes;

use App\Actions\Processes\OpenProcess;
use App\Actions\Tasks\ChangeTaskStatus;
use App\Actions\Tasks\DeleteTask;
use App\Actions\Tasks\SaveTask;
use App\Enums\PermissionCode;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\CompanySetting;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F-TSK-01 Bảng phân công việc của một quá trình: thanh tóm tắt, biểu đồ Gantt theo ngày, bảng cột theo trạng thái.
 * Xem: người có tên trong dự án và có quyền task.view (Khách không xem được – ma trận quyền).
 * Thao tác (thêm/sửa/xóa việc, chuyển trạng thái): trưởng nhóm của quá trình hoặc Quản lý, khi quá trình chưa đóng
 * (ProcessPolicy::manage). Màn hình này không sửa % tiến độ.
 */
class Board extends Component
{
    use AuthorizesRequests;

    /** Cột của bảng theo thứ tự; việc Hủy gom riêng ở nhóm "Đã hủy (n)". */
    public const COLUMNS = [TaskStatus::Todo, TaskStatus::Doing, TaskStatus::Review, TaskStatus::Rework, TaskStatus::Done];

    #[Locked]
    public int $projectId;

    #[Locked]
    public int $processId;

    /** Tìm theo tên việc hoặc tên người làm. */
    #[Url(as: 'q')]
    public string $search = '';

    /** Lọc theo ưu tiên; trống = tất cả. */
    #[Url(as: 'uu-tien')]
    public string $priority = '';

    public function boot(): void
    {
        if (isset($this->projectId)) {
            $this->authorizeView(Project::findOrFail($this->projectId));
        }
    }

    public function mount(Project $project, Process $process): void
    {
        $this->authorizeView($project);
        $this->projectId = $project->id;
        $this->processId = $process->id;

        if (! TaskPriority::tryFrom($this->priority)) {
            $this->priority = '';
        }
    }

    private function authorizeView(Project $project): void
    {
        $this->authorize('view', $project);
        $this->authorize(PermissionCode::TaskView->value);
    }

    public function filterPriority(string $priority): void
    {
        $this->priority = TaskPriority::tryFrom($priority) ? $priority : '';
    }

    // ---- Biểu mẫu thêm / sửa việc (trưởng nhóm của quá trình hoặc Quản lý, quá trình chưa đóng) ----

    /** null = đóng; 'add' | 'edit'. */
    public ?string $formMode = null;

    #[Locked]
    public ?int $editingId = null;

    public string $fTitle = '';

    public string $fAssignee = '';

    public string $fStart = '';

    public string $fDue = '';

    public string $fPriority = 'normal';

    public string $fDescription = '';

    public string $fRequirement = '';

    /** Trọng số sửa tay; trống = tự tính theo số ngày làm việc. */
    public string $fWeight = '';

    /** Xóa việc phải bấm hai lần. */
    public bool $confirmDelete = false;

    /** Dòng báo sau khi lưu, xóa, chuyển trạng thái. */
    public string $notice = '';

    private function authorizeManage(): void
    {
        $this->authorize('manage', $this->process);
        abort_if($this->process->isLocked(), 403);
    }

    public function openAdd(): void
    {
        $this->authorizeManage();
        $this->resetForm();
        $start = self::day($this->process->start_date);
        $this->fStart = $start->max($this->today)->min(self::day($this->process->planned_end_date))->toDateString();
        $this->formMode = 'add';
    }

    public function openEdit(int $taskId): void
    {
        $this->authorizeManage();
        $task = $this->findTask($taskId);
        $this->resetForm();

        $this->fill([
            'editingId' => $task->id,
            'fTitle' => $task->title,
            'fAssignee' => (string) $task->assignee_id,
            'fStart' => $task->start_date?->toDateString() ?? '',
            'fDue' => $task->due_date->toDateString(),
            'fPriority' => $task->priority->value,
            'fDescription' => (string) $task->description,
            'fRequirement' => (string) ($task->requirement_id ?? ''),
            'fWeight' => $task->weight_override !== null ? rtrim(rtrim((string) $task->weight_override, '0'), '.') : '',
        ]);
        $this->formMode = 'edit';
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('formMode', 'editingId', 'fTitle', 'fAssignee', 'fStart', 'fDue', 'fPriority', 'fDescription', 'fRequirement', 'fWeight', 'confirmDelete', 'notice',
            'actionTaskId', 'actionType', 'actionReason');
        $this->resetValidation();
    }

    public function saveTask(SaveTask $action): void
    {
        $this->authorizeManage();
        $this->fWeight = str_replace(',', '.', trim($this->fWeight));

        $this->validate([
            'fTitle' => ['required', 'string', 'max:255'],
            'fAssignee' => ['required', Rule::in($this->assignees->pluck('id')->map(fn ($id) => (string) $id)->all())],
            'fStart' => ['required', 'date'],
            'fDue' => ['required', 'date', 'after_or_equal:fStart'],
            'fPriority' => ['required', Rule::enum(TaskPriority::class)],
            'fDescription' => ['nullable', 'string', 'max:5000'],
            'fRequirement' => ['nullable', Rule::in($this->process->requirements->pluck('id')->map(fn ($id) => (string) $id)->all())],
            'fWeight' => ['nullable', 'numeric', 'min:0.25', 'max:9999'],
        ], [
            'fAssignee.in' => __('process.open.errors.assignee_invalid'),
        ], [
            'fTitle' => __('board.form.title_field'),
            'fAssignee' => __('board.form.assignee'),
            'fStart' => __('board.form.start'),
            'fDue' => __('board.form.due'),
            'fWeight' => __('board.form.weight'),
        ]);

        $task = $action->handle(auth()->user(), $this->process, $this->editingId ? $this->findTask($this->editingId) : null, [
            'title' => trim($this->fTitle),
            'assignee_id' => (int) $this->fAssignee,
            'start_date' => $this->fStart,
            'due_date' => $this->fDue,
            'priority' => $this->fPriority,
            'description' => trim($this->fDescription),
            'requirement_id' => $this->fRequirement !== '' ? (int) $this->fRequirement : null,
            'weight_override' => $this->fWeight,
        ]);

        $added = $this->formMode === 'add';
        $this->resetForm();
        $this->notice = __($added ? 'board.form.added' : 'board.form.saved', ['title' => $task->title]);
        $this->refreshTasks();
    }

    public function deleteTask(DeleteTask $action): void
    {
        $this->authorizeManage();
        $task = $this->findTask((int) $this->editingId);

        if (! $this->confirmDelete) {
            $this->confirmDelete = true;

            return;
        }

        $action->handle(auth()->user(), $task);
        $this->resetForm();
        $this->notice = __('board.form.deleted', ['title' => $task->title]);
        $this->refreshTasks();
    }

    /** Bỏ bộ nhớ đệm để lần vẽ lại đọc dữ liệu mới. */
    private function refreshTasks(): void
    {
        unset($this->tasks, $this->visibleTasks, $this->summary, $this->timeline);
    }

    // ---- Chuyển trạng thái (trưởng nhóm của quá trình hoặc Quản lý) ----

    /** Việc đang mở ô nhập lý do và thao tác: return | cancel | reopen. */
    #[Locked]
    public ?int $actionTaskId = null;

    #[Locked]
    public ?string $actionType = null;

    public string $actionReason = '';

    public function confirmTask(int $taskId, ChangeTaskStatus $action): void
    {
        $this->authorizeManage();
        $task = $action->confirm(auth()->user(), $this->findTask($taskId));
        $this->afterStatusChange(__('board.status.confirmed', ['title' => $task->title]));
    }

    /** Mở ô nhập lý do cho Trả lại / Hủy / Mở lại. */
    public function startAction(int $taskId, string $type): void
    {
        $this->authorizeManage();
        abort_unless(in_array($type, ['return', 'cancel', 'reopen'], true), 404);
        $this->findTask($taskId);

        $this->closeForm();
        $this->actionTaskId = $taskId;
        $this->actionType = $type;
        $this->actionReason = '';
    }

    public function cancelAction(): void
    {
        $this->reset('actionTaskId', 'actionType', 'actionReason');
        $this->resetValidation();
    }

    public function submitAction(ChangeTaskStatus $action): void
    {
        $this->authorizeManage();
        abort_if($this->actionTaskId === null, 404);

        $this->validate(['actionReason' => ['required', 'string', 'max:2000']], [
            'actionReason.required' => __('board.status.errors.reason_required'),
        ]);

        $task = $this->findTask($this->actionTaskId);
        $user = auth()->user();
        $task = match ($this->actionType) {
            'return' => $action->returnTask($user, $task, $this->actionReason),
            'cancel' => $action->cancel($user, $task, $this->actionReason),
            'reopen' => $action->reopen($user, $task, $this->actionReason),
        };

        $this->afterStatusChange(__('board.status.done_'.$this->actionType, ['title' => $task->title, 'status' => $task->status->label()]));
    }

    private function afterStatusChange(string $notice): void
    {
        $this->cancelAction();
        $this->resetForm();
        $this->notice = $notice;
        $this->refreshTasks();
    }

    private function findTask(int $taskId): Task
    {
        return Task::where('process_id', $this->processId)->findOrFail($taskId);
    }

    /** Người giao việc được: thành viên "Nhân viên" đang hoạt động của dự án. */
    #[Computed]
    public function assignees(): Collection
    {
        return User::whereIn('id', OpenProcess::assignableIds($this->project))->orderBy('full_name')->get();
    }

    /** Trọng số tự tính theo ngày đang nhập trên biểu mẫu (số ngày làm việc, tối thiểu 1). */
    #[Computed]
    public function autoWeight(): ?int
    {
        try {
            return $this->fStart !== '' && $this->fDue !== '' ? WorkingDays::count($this->fStart, $this->fDue) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    #[Computed]
    public function process(): Process
    {
        return Process::with('lead')->where('project_id', $this->projectId)->findOrFail($this->processId);
    }

    #[Computed]
    public function today(): CarbonImmutable
    {
        return self::day(CarbonImmutable::now(CompanySetting::timezone()));
    }

    /** Mọi việc của quá trình (kể cả Hủy), xếp theo ngày bắt đầu. */
    #[Computed]
    public function tasks(): Collection
    {
        return $this->process->tasks()
            ->with(['assignee', 'requirement', 'carriedFrom.process'])
            ->orderBy('start_date')->orderBy('due_date')->orderBy('id')
            ->get();
    }

    /** Việc sau khi tìm kiếm và lọc ưu tiên (dùng cho Gantt và bảng cột; thanh tóm tắt luôn tính trên mọi việc). */
    #[Computed]
    public function visibleTasks(): Collection
    {
        $q = mb_strtolower(trim($this->search));

        return $this->tasks->filter(function (Task $task) use ($q) {
            if ($this->priority !== '' && $task->priority->value !== $this->priority) {
                return false;
            }

            return $q === ''
                || str_contains(mb_strtolower($task->title), $q)
                || str_contains(mb_strtolower((string) $task->assignee?->full_name), $q);
        })->values();
    }

    /** Thanh tóm tắt: số việc theo trạng thái, số việc trễ, tiến độ chung theo trọng số (bỏ việc Hủy). */
    #[Computed]
    public function summary(): array
    {
        $tasks = $this->tasks;
        $active = $tasks->where('status', '!=', TaskStatus::Cancelled);
        $weight = $active->sum(fn (Task $t) => $t->weight());

        return [
            'total' => $active->count(),
            'counts' => collect(TaskStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $tasks->where('status', $s)->count()])->all(),
            'overdue' => $tasks->filter(fn (Task $t) => $t->isOverdue($this->today))->count(),
            'progress' => $weight > 0 ? (int) round($active->sum(fn (Task $t) => $t->weight() * $t->progress_pct) / $weight) : 0,
        ];
    }

    /**
     * Khung ngày của biểu đồ Gantt: từ ngày sớm nhất đến ngày muộn nhất của quá trình và mọi việc
     * (không đổi khi lọc, để các thanh không bị co giãn). Ngày nghỉ (Thứ Bảy, Chủ nhật, ngày lễ, nghỉ bù) tô nền.
     */
    #[Computed]
    public function timeline(): array
    {
        $process = $this->process;
        $start = self::day($process->start_date);
        $end = self::day($process->planned_end_date);

        foreach ($this->tasks as $task) {
            $start = $start->min(self::day($task->start_date ?? $task->due_date));
            $end = $end->max(self::day($task->due_date));
        }

        $count = (int) $start->diffInDays($end) + 1;
        $holidays = array_flip(WorkingDays::holidayDates($start, $end));
        // Nhiều ngày thì chỉ ghi số ở một số cột cho đỡ chật (khoảng 31 nhãn).
        $step = max(1, (int) ceil($count / 31));

        $days = [];
        for ($i = 0, $day = $start; $i < $count; $i++, $day = $day->addDay()) {
            $days[] = [
                'date' => $day,
                'label' => $i % $step === 0 || $day->day === 1 ? (string) $day->day : '',
                'off' => $day->isWeekend() || isset($holidays[$day->toDateString()]),
                'today' => $day->equalTo($this->today),
            ];
        }

        $todayIndex = (int) $start->diffInDays($this->today, false);

        return [
            'start' => $start,
            'end' => $end,
            'count' => $count,
            'days' => $days,
            'today_pct' => $todayIndex >= 0 && $todayIndex < $count ? ($todayIndex + 0.5) / $count * 100 : null,
        ];
    }

    /** Vị trí thanh của một việc trên Gantt, theo phần trăm bề rộng. */
    public function barPosition(Task $task): array
    {
        $tl = $this->timeline;
        $from = self::day($task->start_date ?? $task->due_date);
        $to = self::day($task->due_date)->max($from);
        $left = (int) $tl['start']->diffInDays($from);
        $width = (int) $from->diffInDays($to) + 1;

        return ['left' => $left / $tl['count'] * 100, 'width' => $width / $tl['count'] * 100];
    }

    /**
     * Chữ về thời hạn trên thẻ và trên Gantt.
     * tone: late (trễ, đỏ) · review_late (chờ kiểm tra đã qua hạn – không tính trễ, chỉ nhắc) · soon · normal · done · cancelled.
     */
    public function dueInfo(Task $task): array
    {
        if ($task->status === TaskStatus::Done) {
            return ['text' => __('board.due.done'), 'tone' => 'done'];
        }
        if ($task->status === TaskStatus::Cancelled) {
            return ['text' => __('board.due.cancelled'), 'tone' => 'cancelled'];
        }

        $days = (int) $this->today->diffInDays(self::day($task->due_date));

        if ($days < 0) {
            return $task->status === TaskStatus::Review
                ? ['text' => __('board.due.review_late', ['days' => -$days]), 'tone' => 'review_late']
                : ['text' => __('board.due.late', ['days' => -$days]), 'tone' => 'late'];
        }

        return match (true) {
            $days === 0 => ['text' => __('board.due.today'), 'tone' => 'soon'],
            $days <= 2 => ['text' => __('board.due.left', ['days' => $days]), 'tone' => 'soon'],
            default => ['text' => __('board.due.left', ['days' => $days]), 'tone' => 'normal'],
        };
    }

    /**
     * Ngày thuần (00:00, múi giờ mặc định) từ một ngày hoặc chuỗi Y-m-d, để phép trừ ngày không lệch
     * giữa "hôm nay" theo giờ Việt Nam và ngày lưu kiểu DATE.
     */
    private static function day(CarbonInterface|string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value instanceof CarbonInterface ? $value->toDateString() : $value);
    }

    public function render()
    {
        return view('livewire.processes.board')
            ->title(__('board.title').' · '.$this->process->code);
    }
}

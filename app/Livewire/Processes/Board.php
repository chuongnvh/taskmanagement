<?php

namespace App\Livewire\Processes;

use App\Enums\PermissionCode;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\CompanySetting;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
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

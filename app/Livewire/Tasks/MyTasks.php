<?php

namespace App\Livewire\Tasks;

use App\Actions\Tasks\UpdateTaskProgress;
use App\Actions\Time\ChangeOwnTimeEntry;
use App\Actions\Time\LogTime;
use App\Enums\DayType;
use App\Enums\PermissionCode;
use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TimeEntry;
use App\Support\Hours;
use App\Support\TaskDue;
use App\Support\TimeCostCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F-TSK-02 Việc của tôi: mọi việc được giao cho mình ở mọi dự án, chia nhóm; chọn một việc để cập nhật
 * % tiến độ, ghi chú, báo vướng mắc, báo hoàn thành. Đây là nơi DUY NHẤT sửa % tiến độ.
 * Ô nhập giờ (F-TSK-03): gửi cùng nút "Lưu cập nhật"; việc chờ kiểm tra / hoàn thành vẫn nhập giờ được
 * (khung chỉ còn phần giờ). Danh sách "Giờ đã nhập": sửa, xóa dòng chờ duyệt hoặc bị trả lại.
 * Người làm không thấy tiền (Nhân viên không xem chi phí): chỉ hiện cách chia giờ và hệ số.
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

    /** Ô nhập giờ (F-TSK-03). Bỏ trống số giờ = không nhập giờ. */
    public string $workDate = '';

    public string $hours = '';

    /** Sửa một dòng giờ ngay trên danh sách. */
    public ?int $editingEntry = null;

    public string $eDate = '';

    public string $eHours = '';

    public string $eNote = '';

    /** Dòng đang chờ bấm "Xóa" lần hai. */
    public ?int $confirmingDelete = null;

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
        unset($this->current, $this->logs, $this->reworkReason, $this->entries);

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

    /**
     * Nút "Lưu cập nhật" / "Báo hoàn thành" / "Lưu giờ làm": cập nhật tiến độ (nếu còn sửa % được và có thay đổi)
     * và nhập giờ (nếu có số giờ) trong CÙNG một giao dịch, để lỗi ở phần nào cũng không lưu nửa chừng.
     */
    public function save(UpdateTaskProgress $progress, LogTime $logTime): void
    {
        $task = $this->current;
        abort_if($task === null, 404);
        $user = auth()->user();

        $hasHours = trim($this->hours) !== '';
        $canProgress = ! $task->process->isLocked() && UpdateTaskProgress::canUpdate($task);
        $progressChanged = $canProgress && (
            (int) $this->pct !== (int) $task->progress_pct
            || trim($this->note) !== ''
            || $this->needsHelp !== (bool) $task->needs_help
        );

        $entry = DB::transaction(function () use ($progress, $logTime, $task, $user, $hasHours, $canProgress, $progressChanged) {
            $logId = null;
            // Không có giờ thì luôn gọi cập nhật tiến độ (để báo "chưa có gì thay đổi" khi bấm lưu suông).
            if ($canProgress && ($progressChanged || ! $hasHours)) {
                $progress->handle($user, $task, (int) $this->pct, $this->note, $this->needsHelp);
                $logId = TaskProgressLog::query()->where('task_id', $task->id)->max('id');
            }
            if ($hasHours || ! $canProgress) {
                return $logTime->handle($user, $task, $this->workDate, $this->hours, $this->note, $logId);
            }

            return null;
        });

        $progressNotice = match (true) {
            ! $progressChanged => '',
            $task->status === TaskStatus::Review => __('my_tasks.submitted', ['lead' => $task->process->lead->full_name]),
            default => __('my_tasks.saved'),
        };
        $this->notice = $entry === null ? $progressNotice : trim($progressNotice.' '.__('time.logged', [
            'hours' => Hours::format($entry->hours),
            'date' => $entry->work_date->format('d/m/Y'),
        ]));

        unset($this->tasks, $this->groups, $this->current, $this->logs, $this->reworkReason, $this->entries);
        $this->loadDraft();
    }

    /** Mở sửa một dòng giờ của mình (chỉ dòng chưa duyệt). */
    public function editEntry(int $entryId): void
    {
        $entry = $this->entries->firstWhere('id', $entryId);
        if ($entry === null || $entry->status === TimeEntryStatus::Approved) {
            return;
        }
        $this->editingEntry = $entry->id;
        $this->eDate = $entry->work_date->toDateString();
        $this->eHours = Hours::format($entry->hours);
        $this->eNote = (string) $entry->note;
        $this->confirmingDelete = null;
        $this->resetErrorBag();
    }

    public function cancelEntryEdit(): void
    {
        $this->editingEntry = null;
        $this->resetErrorBag();
    }

    public function saveEntry(ChangeOwnTimeEntry $action): void
    {
        $entry = $this->ownEntry($this->editingEntry);

        try {
            $action->update(auth()->user(), $entry, $this->eDate, $this->eHours, $this->eNote);
        } catch (ValidationException $e) {
            // Lỗi của ô sửa hiện dưới chính ô đó (workDate → eDate, hours → eHours).
            $map = ['workDate' => 'eDate', 'hours' => 'eHours'];
            foreach ($e->errors() as $key => $messages) {
                $this->addError($map[$key] ?? $key, $messages[0]);
            }

            return;
        }

        $this->editingEntry = null;
        $this->notice = __('time.updated');
        unset($this->entries);
    }

    /** Xóa dòng giờ: bấm lần đầu để hỏi lại, bấm lần hai mới xóa. */
    public function deleteEntry(int $entryId, ChangeOwnTimeEntry $action): void
    {
        $entry = $this->ownEntry($entryId);

        if ($this->confirmingDelete !== $entry->id) {
            $this->confirmingDelete = $entry->id;

            return;
        }

        $action->delete(auth()->user(), $entry);
        $this->confirmingDelete = null;
        $this->editingEntry = null;
        $this->notice = __('time.deleted');
        unset($this->entries);
    }

    private function ownEntry(?int $entryId): TimeEntry
    {
        $entry = $entryId === null ? null : $this->entries->firstWhere('id', $entryId);
        abort_if($entry === null, 404);

        return $entry;
    }

    private function loadDraft(): void
    {
        $task = $this->current;
        $this->pct = (int) ($task?->progress_pct ?? 0);
        $this->needsHelp = (bool) ($task?->needs_help ?? false);
        $this->note = '';
        $this->hours = '';
        $this->workDate = $this->workDate !== '' ? $this->workDate : $this->today->toDateString();
        $this->editingEntry = null;
        $this->confirmingDelete = null;
    }

    /** Còn nhập giờ được cho việc đang chọn: quá trình chưa đóng, việc chưa Hủy. */
    public function canLogTime(): bool
    {
        $task = $this->current;

        return $task !== null && ! $task->process->isLocked() && $task->status !== TaskStatus::Cancelled
            && auth()->user()->can('logTime', $task);
    }

    /** Dòng giải thích cách tính cho ô nhập giờ (hoặc ô đang sửa), không có tiền. */
    public function hoursPreview(string $date, string $hours, ?int $ignoreEntryId = null): string
    {
        try {
            $day = LogTime::validDate($date);
            $value = LogTime::validHours($hours);
        } catch (ValidationException) {
            return __('time.preview_empty');
        }

        $p = app(TimeCostCalculator::class)->preview(auth()->id(), $day, $value, $ignoreEntryId);
        $parsed = CarbonImmutable::parse($day);
        $head = __('time.preview_day', [
            'weekday' => __('common.weekdays.'.$parsed->dayOfWeekIso),
            'date' => $parsed->format('d/m/Y'),
            'type' => $p['day_type']->label(),
        ]);
        if ($p['hours_before'] > 0) {
            $head .= ' · '.__('time.preview_before', ['hours' => Hours::format($p['hours_before'])]);
        }

        return $head.' → '.self::describeSplit($p['day_type'], $p['regular'], $p['overtime'], $p['multiplier']);
    }

    /** "2 giờ thường + 1,5 giờ làm thêm × 1,5" hoặc "3 giờ × 2". Dùng cả cho danh sách "Giờ đã nhập". */
    public static function describeSplit(DayType $type, float|string $regular, float|string $overtime, float|string $multiplier): string
    {
        $parts = [];
        if ((float) $regular > 0) {
            $parts[] = __('time.part_regular', ['hours' => Hours::format($regular)]);
        }
        if ((float) $overtime > 0) {
            $key = $type === DayType::Weekday ? 'time.part_overtime' : 'time.part_all';
            $parts[] = __($key, ['hours' => Hours::format($overtime), 'm' => Hours::format($multiplier)]);
        }

        return implode(' + ', $parts);
    }

    /** Giờ đã nhập của chính mình cho việc đang chọn, mới nhất trước. */
    #[Computed]
    public function entries(): Collection
    {
        if ($this->current === null) {
            return collect();
        }

        return TimeEntry::query()
            ->where('task_id', $this->current->id)
            ->where('user_id', auth()->id())
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->get();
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

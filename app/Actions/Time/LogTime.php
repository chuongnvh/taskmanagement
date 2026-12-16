<?php

namespace App\Actions\Time;

use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Exceptions\ProcessLockedException;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\TaskDue;
use App\Support\TimeCostCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Nhập giờ làm cho một việc (F-TSK-03), trạng thái Chờ duyệt:
 * - Chỉ người được giao việc (TaskPolicy::logTime). Quá trình đã đóng hoặc việc Hủy thì không nhập được;
 *   việc chờ kiểm tra hoặc hoàn thành vẫn nhập được.
 * - Ngày làm không được là ngày tương lai (theo múi giờ công ty); số giờ 0,25–24, bước 0,25.
 * - Tiền tính bằng TimeCostCalculator (tính lại cả ngày của người đó).
 */
class LogTime
{
    public const STEP = 0.25;

    public function __construct(private TimeCostCalculator $calculator) {}

    public function handle(User $actor, Task $task, ?string $workDate, string|float|null $hours, ?string $note = null, ?int $progressLogId = null): TimeEntry
    {
        Gate::forUser($actor)->authorize('logTime', $task);
        self::ensureTaskOpen($task);

        $date = self::validDate($workDate);
        $value = self::validHours($hours);

        return DB::transaction(function () use ($actor, $task, $date, $value, $note, $progressLogId) {
            $entry = TimeEntry::create([
                'user_id' => $actor->id,
                'task_id' => $task->id,
                'process_id' => $task->process_id,
                'project_id' => $task->process->project_id,
                'work_date' => $date,
                'hours' => $value,
                'note' => self::cleanNote($note),
                'day_type' => $this->calculator->dayType($date),
                'multiplier' => 1,
                'status' => TimeEntryStatus::Submitted,
                'progress_log_id' => $progressLogId,
            ]);
            $this->calculator->recalculateDay($actor->id, $date);

            return $entry->fresh();
        });
    }

    /** Quá trình đã đóng hoặc việc Hủy thì không thêm, sửa, xóa giờ được. */
    public static function ensureTaskOpen(Task $task): void
    {
        $process = $task->process;
        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }
        if ($task->status === TaskStatus::Cancelled) {
            throw ValidationException::withMessages(['hours' => __('time.errors.task_cancelled')]);
        }
    }

    /** Ngày làm dạng Y-m-d, không phải ngày tương lai. */
    public static function validDate(?string $workDate): string
    {
        $workDate = trim((string) $workDate);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
            throw ValidationException::withMessages(['workDate' => __('time.errors.date')]);
        }
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $workDate);
        } catch (\Throwable) {
            $date = false;
        }
        if (! $date || $date->toDateString() !== $workDate) {
            throw ValidationException::withMessages(['workDate' => __('time.errors.date')]);
        }
        // So theo chuỗi ngày (Y-m-d) để không lệch múi giờ: "hôm nay" là ngày theo giờ công ty.
        if ($workDate > TaskDue::today()->toDateString()) {
            throw ValidationException::withMessages(['workDate' => __('time.errors.future')]);
        }

        return $workDate;
    }

    /** Số giờ 0,25–24, bước 0,25. Nhận cả dấu phẩy (3,5). */
    public static function validHours(string|float|null $hours): float
    {
        $raw = str_replace(',', '.', trim((string) $hours));
        if ($raw === '' || ! is_numeric($raw)) {
            throw ValidationException::withMessages(['hours' => __('time.errors.hours')]);
        }
        $value = (float) $raw;
        $quarters = $value / self::STEP;
        if ($value < self::STEP || $value > 24 || abs($quarters - round($quarters)) > 1e-9) {
            throw ValidationException::withMessages(['hours' => __('time.errors.hours')]);
        }

        return round($value, 2);
    }

    public static function cleanNote(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : Str::limit($note, 250, '…');
    }
}

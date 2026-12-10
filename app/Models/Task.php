<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Concerns\BelongsToLockableProcess;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Công việc trong một quá trình (database.md mục 5).
 * - planned_days tự tính lại mỗi khi đổi ngày bắt đầu hoặc hạn chót (số ngày làm việc, tối thiểu 1).
 * - Trọng số = weight_override nếu đã sửa tay, nếu không = planned_days.
 * - "Trễ hạn" không lưu mà tính khi hiển thị: qua hạn chót và đang Chưa làm, Đang làm hoặc Lỗi sửa lại.
 */
class Task extends Model
{
    use BelongsToLockableProcess, HasFactory, SoftDeletes;

    protected $fillable = [
        'process_id', 'requirement_id', 'title', 'description', 'assignee_id', 'priority',
        'start_date', 'due_date', 'weight_override', 'progress_pct', 'status', 'needs_help',
        'carried_from_task_id', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'planned_days' => 'integer',
            'weight_override' => 'decimal:2',
            'progress_pct' => 'integer',
            'needs_help' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            if ($task->isDirty(['start_date', 'due_date']) || ! $task->exists) {
                $task->planned_days = WorkingDays::count($task->start_date, $task->due_date);
            }
        });
    }

    /** Trọng số dùng để tính tiến độ quá trình. */
    public function weight(): float
    {
        return $this->weight_override !== null ? (float) $this->weight_override : (float) $this->planned_days;
    }

    /** Trễ hạn: hạn chót đã qua (theo ngày của công ty) và còn Chưa làm, Đang làm hoặc Lỗi sửa lại. */
    public function isOverdue(?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::now(CompanySetting::timezone())->startOfDay();

        return $this->status->canBeOverdue()
            && $this->due_date->toDateString() < $today->toDateString();
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(Requirement::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function carriedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'carried_from_task_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TaskProgressLog::class)->orderBy('id');
    }

    /** Câu hỏi gắn với việc này (F-QA-01). */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}

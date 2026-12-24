<?php

namespace App\Models;

use App\Enums\ChangeLevel;
use App\Enums\ProcessSource;
use App\Enums\ProcessStatus;
use App\Enums\ProcessType;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Quá trình (giai đoạn) của dự án, ví dụ v1.0. Mỗi quá trình có đúng một trưởng nhóm (lead_id).
 * Đã đóng (locked_at) thì dữ liệu con chỉ được xem (BelongsToLockableProcess).
 */
class Process extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'code', 'name', 'type', 'type_other', 'change_level', 'change_level_other',
        'source', 'source_other', 'reason', 'lead_id', 'start_date', 'planned_end_date',
        'actual_end_date', 'status', 'locked_at', 'previous_process_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProcessType::class,
            'change_level' => ChangeLevel::class,
            'source' => ProcessSource::class,
            'status' => ProcessStatus::class,
            'start_date' => 'date',
            'planned_end_date' => 'date',
            'actual_end_date' => 'date',
            'locked_at' => 'datetime',
        ];
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    /**
     * Tiến độ quá trình (%) = trung bình % các việc theo trọng số; bỏ việc Hủy (đặc tả F-TSK-01).
     * Chưa có việc nào thì 0.
     */
    public function progress(): int
    {
        $tasks = $this->tasks()->where('status', '!=', TaskStatus::Cancelled->value)->get();
        $totalWeight = $tasks->sum(fn (Task $t) => $t->weight());

        if ($totalWeight <= 0) {
            return 0;
        }

        return (int) round($tasks->sum(fn (Task $t) => $t->weight() * $t->progress_pct) / $totalWeight);
    }

    /** Tên hiển thị của loại giai đoạn (kể cả "Khác" gõ tự do). */
    public function typeLabel(): string
    {
        return $this->type === ProcessType::Other && $this->type_other ? $this->type_other : $this->type->label();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_id');
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_process_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(Requirement::class)->orderBy('seq');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Mọi phiên bản tài liệu của quá trình; muốn đếm tài liệu thì thêm ->latestVersions(). */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /** Nghiệm thu (tạo ở lần đóng đầu tiên; F-PRJ-04). */
    public function acceptance(): HasOne
    {
        return $this->hasOne(Acceptance::class);
    }
}

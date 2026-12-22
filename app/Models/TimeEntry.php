<?php

namespace App\Models;

use App\Enums\DayType;
use App\Enums\TimeEntryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

/**
 * Một dòng giờ làm việc (database.md mục 3). Phần tiền (day_type, regular/overtime_hours, multiplier,
 * rate_id, hourly_rate, cost_amount) do TimeCostCalculator tính, không nhập tay.
 * Dòng ĐÃ DUYỆT giữ nguyên đơn giá, hệ số, số tiền lúc duyệt: không sửa, không xóa (CLAUDE.md quy tắc 5).
 */
class TimeEntry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'task_id', 'process_id', 'project_id', 'work_date', 'hours', 'note',
        'day_type', 'regular_hours', 'overtime_hours', 'multiplier', 'rate_id', 'hourly_rate', 'cost_amount',
        'status', 'reviewed_by', 'reviewed_at', 'reject_reason', 'progress_log_id',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'hours' => 'decimal:2',
            'regular_hours' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'multiplier' => 'decimal:2',
            'hourly_rate' => 'integer',
            'cost_amount' => 'integer',
            'day_type' => DayType::class,
            'status' => TimeEntryStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (TimeEntry $entry) {
            if ($entry->getOriginal('status') === TimeEntryStatus::Approved) {
                throw new LogicException('Dòng giờ đã duyệt không được sửa.');
            }
        });
        static::deleting(function (TimeEntry $entry) {
            if ($entry->getOriginal('status') === TimeEntryStatus::Approved) {
                throw new LogicException('Dòng giờ đã duyệt không được xóa.');
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(EmployeeRate::class, 'rate_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Chưa có đơn giá vào ngày làm: thành tiền tạm 0, không duyệt được. */
    public function hasNoRate(): bool
    {
        return $this->rate_id === null;
    }
}

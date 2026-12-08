<?php

namespace App\Models;

use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Exceptions\ProcessLockedException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Nhật ký cập nhật tiến độ và chuyển trạng thái của một việc: CHỈ THÊM, không sửa, không xóa
 * (CLAUDE.md quy tắc 5). Quá trình đã đóng thì không thêm được.
 */
class TaskProgressLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'task_id', 'user_id', 'action', 'pct_before', 'pct_after',
        'status_before', 'status_after', 'note', 'needs_help',
    ];

    protected function casts(): array
    {
        return [
            'action' => TaskLogAction::class,
            'status_before' => TaskStatus::class,
            'status_after' => TaskStatus::class,
            'pct_before' => 'integer',
            'pct_after' => 'integer',
            'needs_help' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TaskProgressLog $log) {
            $process = Task::withTrashed()->find($log->task_id)?->process;

            if ($process?->isLocked()) {
                throw new ProcessLockedException($process);
            }
        });

        static::updating(fn () => throw new LogicException('Nhật ký tiến độ không được sửa.'));
        static::deleting(fn () => throw new LogicException('Nhật ký tiến độ không được xóa.'));
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Nhật ký hoạt động: CHỈ THÊM, không sửa, không xóa (CLAUDE.md quy tắc 5).
 * Ghi bằng ActivityLog::record('role.change', $user, ['before' => …, 'after' => …]).
 */
class ActivityLog extends Model
{
    // Bảng chỉ có created_at.
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id', 'action', 'entity_type', 'entity_id', 'project_id', 'data', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Nhật ký hoạt động không được sửa.');
        });

        static::deleting(function () {
            throw new LogicException('Nhật ký hoạt động không được xóa.');
        });
    }

    /**
     * Ghi một dòng nhật ký.
     * Người làm mặc định là người đang đăng nhập; chạy từ lệnh (không có ai đăng nhập) thì rỗng = hệ thống.
     */
    public static function record(
        string $action,
        ?Model $entity = null,
        array $data = [],
        ?int $projectId = null,
        ?User $actor = null,
    ): self {
        return static::create([
            'actor_id' => $actor?->id ?? auth()->id(),
            'action' => $action,
            'entity_type' => $entity?->getTable() !== null ? str($entity->getTable())->singular()->toString() : null,
            'entity_id' => $entity?->getKey(),
            'project_id' => $projectId,
            'data' => $data ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

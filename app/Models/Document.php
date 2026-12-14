<?php

namespace App\Models;

use App\Enums\DocumentKind;
use App\Models\Concerns\BelongsToLockableProcess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Một PHIÊN BẢN của một tài liệu (database.md mục 6).
 * Nhóm phiên bản = bản đầu (root_document_id rỗng) + các dòng có root_document_id = id bản đầu.
 * Bản mới nhất là dòng có version_no lớn nhất trong nhóm. Tệp thật nằm trên ổ `disk`, đường dẫn `storage_path`.
 */
class Document extends Model
{
    use BelongsToLockableProcess, SoftDeletes;

    /** Loại tệp được xem trước trong trình duyệt (theo loại do máy chủ nhận diện). */
    public const PREVIEW_MIMES = ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    protected $fillable = [
        'project_id', 'process_id', 'task_id', 'question_id', 'root_document_id', 'version_no', 'name', 'kind',
        'disk', 'storage_path', 'original_name', 'extension', 'mime_type', 'size_bytes', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => DocumentKind::class,
            'version_no' => 'integer',
            'size_bytes' => 'integer',
        ];
    }

    /** id của bản đầu trong nhóm phiên bản. */
    public function rootId(): int
    {
        return $this->root_document_id ?? $this->id;
    }

    /** Mọi phiên bản cùng nhóm với tài liệu có bản đầu là $rootId. */
    public function scopeGroup(Builder $query, int $rootId): Builder
    {
        return $query->where(fn ($q) => $q->whereKey($rootId)->orWhere('root_document_id', $rootId));
    }

    /** Chỉ lấy bản mới nhất của mỗi nhóm. */
    public function scopeLatestVersions(Builder $query): Builder
    {
        return $query->whereNotExists(function ($q) {
            $q->selectRaw('1')->from('documents as newer')
                ->whereNull('newer.deleted_at')
                ->whereRaw('COALESCE(newer.root_document_id, newer.id) = COALESCE(documents.root_document_id, documents.id)')
                ->whereColumn('newer.version_no', '>', 'documents.version_no');
        });
    }

    public function isPreviewable(): bool
    {
        return in_array($this->mime_type, self::PREVIEW_MIMES, true);
    }

    /** Dung lượng dễ đọc: 512 KB, 3,4 MB. */
    public function humanSize(): string
    {
        $kb = $this->size_bytes / 1024;

        return $kb < 1024
            ? number_format(max(1, $kb), 0, ',', '.').' KB'
            : number_format($kb / 1024, 1, ',', '.').' MB';
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class)->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class)->withTrashed();
    }
}

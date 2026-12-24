<?php

namespace App\Models;

use App\Enums\AcceptanceResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nghiệm thu của một quá trình (F-PRJ-04). Ghi bởi App\Actions\Processes\CloseProcess.
 * Người ký duyệt: người trong công ty (approver_id) hoặc tên người bên ngoài (approver_label).
 */
class Acceptance extends Model
{
    protected $fillable = [
        'process_id', 'result', 'approver_id', 'approver_label', 'note', 'minutes_document_id', 'closed_by', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'result' => AcceptanceResult::class,
            'closed_at' => 'datetime',
        ];
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function minutes(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'minutes_document_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** Tên người ký duyệt để hiển thị; không có thì null. */
    public function approverName(): ?string
    {
        return $this->approver?->full_name ?? ($this->approver_label ?: null);
    }
}

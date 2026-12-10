<?php

namespace App\Models;

use App\Enums\AnswerKind;
use App\Enums\QuestionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Câu hỏi của một quá trình, có thể gắn thêm một công việc (F-QA-01, database.md mục 7).
 * Hai trạng thái: Chờ trả lời · Đã trả lời. Quá trình đã đóng: không thêm câu hỏi (kiểm tra ở AskQuestion),
 * nhưng status vẫn đổi được khi có câu trả lời mới (ngoại lệ của quy tắc khóa).
 */
class Question extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'process_id', 'task_id', 'title', 'body', 'asked_by', 'asked_by_label', 'asked_to', 'urgent', 'status',
        'carried_from_question_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuestionStatus::class,
            'urgent' => 'boolean',
        ];
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class)->withTrashed();
    }

    public function asker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asked_by');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asked_to');
    }

    /** Mọi dòng trả lời và hỏi tiếp, theo thứ tự thời gian. */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class)->orderBy('id');
    }

    /** Tệp đính kèm câu hỏi (mọi phiên bản; lọc bản mới nhất bằng latestVersions()). */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /** Câu trả lời còn hiệu lực (không phải dòng hỏi tiếp, chưa bị thay thế). */
    public function currentAnswers(): HasMany
    {
        return $this->hasMany(Answer::class)
            ->where('kind', '!=', AnswerKind::Followup->value)
            ->whereNull('superseded_by')
            ->orderBy('id');
    }

    /** Người hỏi để hiển thị: tên người dùng hoặc nhãn nguồn. */
    public function askerName(): string
    {
        return $this->asker?->full_name ?? (string) $this->asked_by_label;
    }
}

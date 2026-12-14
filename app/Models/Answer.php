<?php

namespace App\Models;

use App\Enums\AnswerKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Một dòng trong chuỗi hỏi đáp: trả lời đầu, thay thế, bổ sung, hoặc người hỏi hỏi tiếp.
 * CHỈ THÊM (CLAUDE.md quy tắc 5): không sửa nội dung, không xóa. Ngoại lệ duy nhất: ghi superseded_by
 * MỘT LẦN (rỗng → id câu thay thế) khi có câu trả lời thay thế; câu cũ vẫn còn trong lịch sử.
 */
class Answer extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['question_id', 'process_id', 'body', 'answered_by', 'kind', 'superseded_by'];

    protected function casts(): array
    {
        return [
            'kind' => AnswerKind::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Answer $answer) {
            $onlySupersede = array_keys($answer->getDirty()) === ['superseded_by']
                && $answer->getOriginal('superseded_by') === null;

            if (! $onlySupersede) {
                throw new LogicException('Câu trả lời không được sửa.');
            }
        });
        static::deleting(fn () => throw new LogicException('Câu trả lời không được xóa.'));
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function isSuperseded(): bool
    {
        return $this->superseded_by !== null;
    }
}

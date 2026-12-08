<?php

namespace App\Models;

use App\Enums\RequirementKind;
use App\Models\Concerns\BelongsToLockableProcess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Hạng mục yêu cầu Y1, Y2… của quá trình; cũng là nội dung thẻ "Kết quả thay đổi". */
class Requirement extends Model
{
    use BelongsToLockableProcess;

    protected $fillable = ['process_id', 'seq', 'kind', 'title', 'note'];

    protected function casts(): array
    {
        return [
            'kind' => RequirementKind::class,
            'seq' => 'integer',
        ];
    }

    /** Mã hiển thị, ví dụ "Y1". */
    public function label(): string
    {
        return 'Y'.$this->seq;
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}

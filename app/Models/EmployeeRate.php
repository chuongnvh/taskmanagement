<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Đơn giá theo giờ của một nhân viên trong một khoảng ngày (database.md mục 3).
 * effective_to rỗng = "từ ngày này về sau". Các khoảng của cùng một người không chồng nhau
 * (kiểm tra khi thêm đơn giá ở F-COST-01).
 */
class EmployeeRate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'hourly_rate', 'effective_from', 'effective_to', 'note', 'created_by'];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'integer',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Đơn giá đang áp dụng vào một ngày. */
    public function scopeActiveOn(Builder $query, CarbonInterface|string $date): void
    {
        $day = $date instanceof CarbonInterface ? $date->toDateString() : substr($date, 0, 10);

        $query->where('effective_from', '<=', $day)
            ->where(fn (Builder $q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $day));
    }
}

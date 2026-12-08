<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Dự án. Giai đoạn 1 chỉ có bảng và dữ liệu mẫu; màn hình làm ở giai đoạn 2. */
class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'code', 'description', 'client_name', 'created_by', 'color', 'status',
        'start_date', 'target_date', 'forecast_date', 'budget_amount', 'status_note',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'start_date' => 'date',
            'target_date' => 'date',
            'forecast_date' => 'date',
            'budget_amount' => 'integer',
        ];
    }

    /** Đường dẫn dùng mã dự án (dễ đọc), ví dụ /projects/WEB. */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** Mã dự án luôn chữ in hoa. */
    protected function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = mb_strtoupper(trim($value));
    }

    /** Các quá trình của dự án, mới nhất ở trên (Lịch sử dự án). */
    public function processes(): HasMany
    {
        return $this->hasMany(Process::class)->orderByDesc('start_date')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Thành viên dự án; pivot->project_role là ProjectRole (view/member). */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->using(ProjectMember::class)
            ->withPivot('project_role')
            ->withTimestamps();
    }
}

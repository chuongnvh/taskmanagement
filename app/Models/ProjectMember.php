<?php

namespace App\Models;

use App\Enums\ProjectRole;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Dòng nối dự án – người dùng (bảng project_members). Không có dòng = không tham gia. */
class ProjectMember extends Pivot
{
    protected $table = 'project_members';

    protected function casts(): array
    {
        return [
            'project_role' => ProjectRole::class,
        ];
    }
}

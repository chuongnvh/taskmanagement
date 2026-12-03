<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Một quyền trong ma trận phân quyền (ví dụ process.close). Danh sách nạp ở bước F-USR-01. */
class Permission extends Model
{
    protected $fillable = ['code', 'group_code', 'name_key'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions')->withTimestamps();
    }
}

<?php

namespace App\Models;

use App\Enums\RoleCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Vai trò trong công ty: 4 vai trò có sẵn (admin, pm, member, guest). */
class Role extends Model
{
    protected $fillable = ['code', 'name_key', 'is_system'];

    protected function casts(): array
    {
        return [
            'code' => RoleCode::class,
            'is_system' => 'boolean',
        ];
    }

    /** Lấy vai trò theo mã, ví dụ Role::byCode(RoleCode::Admin). */
    public static function byCode(RoleCode $code): self
    {
        return static::where('code', $code->value)->firstOrFail();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')->withTimestamps();
    }
}

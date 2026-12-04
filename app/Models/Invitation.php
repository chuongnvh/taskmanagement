<?php

namespace App\Models;

use App\Actions\Auth\InviteUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lời mời nhân viên. Luồng gửi thư và kích hoạt làm ở bước F-AUTH-02 / F-USR-01. */
class Invitation extends Model
{
    protected $fillable = [
        'email', 'role_id', 'project_roles', 'token_hash', 'invited_by', 'expires_at', 'accepted_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'project_roles' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    protected function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    /** Tìm lời mời theo mã trong link (so bản băm). */
    public static function findByToken(string $token): ?self
    {
        return static::where('token_hash', InviteUser::hash($token))->first();
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}

<?php

namespace App\Models;

use App\Enums\PermissionCode;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Notifications\ResetPasswordNotification;
use App\Support\RolePermissions;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Tài khoản người dùng. Mỗi người một vai trò trong công ty (role_id)
 * và quyền riêng trong từng dự án (project_members).
 */
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'email', 'password', 'full_name', 'avatar_path', 'locale', 'role_id', 'job_title',
        'status', 'locked_reason', 'last_login_at', 'email_verified_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    /** Email luôn lưu chữ thường, bỏ khoảng trắng hai đầu. */
    protected function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Các dự án người này tham gia; pivot->project_role là ProjectRole. */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->using(ProjectMember::class)
            ->withPivot('project_role')
            ->withTimestamps();
    }

    public function roleCode(): RoleCode
    {
        return $this->role->code;
    }

    public function hasRole(RoleCode ...$codes): bool
    {
        return in_array($this->roleCode(), $codes, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleCode::Admin);
    }

    /**
     * Vai trò của người này có quyền $code trong bảng quyền không (đặc tả F-USR-01).
     * Quản lý luôn có mọi quyền. Phạm vi (dự án tham gia, quá trình mình làm trưởng nhóm)
     * kiểm tra thêm ở Policy. Mọi màn hình hỏi quyền qua Gate cùng tên mã (AppServiceProvider).
     */
    public function hasPermission(PermissionCode|string $code): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return RolePermissions::roleHas($this->role_id, $code instanceof PermissionCode ? $code->value : $code);
    }

    /** Quản lý đã bật xác minh 2 bước (đã quét mã và xác nhận). */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /** Ngôn ngữ của người dùng: dùng khi gửi email, thông báo (F-NTF-01: ghép câu theo ngôn ngữ người nhận). */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('app.locale');
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /** Chữ viết tắt trên ảnh đại diện: chữ đầu của từ đầu và từ cuối, ví dụ "Nguyễn Văn An" → "NA". */
    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim((string) $this->full_name)) ?: [''];

        return mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    }

    /**
     * Thư "Quên mật khẩu" (F-AUTH-02): chỉ gửi cho tài khoản đang hoạt động.
     * Tài khoản chờ kích hoạt đi qua thư mời; tài khoản bị khóa có đặt lại cũng không đăng nhập được.
     * Người bấm "Quên mật khẩu" luôn thấy cùng một câu, nên không lộ trạng thái tài khoản.
     */
    public function sendPasswordResetNotification($token): void
    {
        if ($this->isActive()) {
            $this->notify(new ResetPasswordNotification($token));
        }
    }
}

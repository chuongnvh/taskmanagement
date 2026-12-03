<?php

namespace Database\Factories;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Tạo người dùng giả cho kiểm thử và dữ liệu mẫu.
 * Mặc định: Nhân viên đang hoạt động. Cần có sẵn bảng roles (chạy RoleSeeder trước).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Matkhau@123'),
            'remember_token' => Str::random(10),
            'locale' => 'vi',
            'role_id' => fn () => Role::byCode(RoleCode::Member)->id,
            'status' => UserStatus::Active,
        ];
    }

    public function role(RoleCode $code): static
    {
        return $this->state(fn () => ['role_id' => Role::byCode($code)->id]);
    }

    public function admin(): static
    {
        return $this->role(RoleCode::Admin);
    }

    public function pm(): static
    {
        return $this->role(RoleCode::Pm);
    }

    public function guest(): static
    {
        return $this->role(RoleCode::Guest);
    }

    /** Chờ kích hoạt: chưa có mật khẩu, chưa xác minh email. */
    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => UserStatus::Pending,
            'password' => null,
            'email_verified_at' => null,
        ]);
    }

    public function locked(string $reason = 'Đã nghỉ việc'): static
    {
        return $this->state(fn () => [
            'status' => UserStatus::Locked,
            'locked_reason' => $reason,
        ]);
    }
}

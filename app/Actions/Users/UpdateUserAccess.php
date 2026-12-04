<?php

namespace App\Actions\Users;

use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lưu thay đổi của một người ở trang Nhân viên và phân quyền (F-USR-01):
 * vai trò, quyền theo từng dự án, khóa/mở khóa. Chạy trong một giao dịch, ghi nhật ký từng thay đổi.
 *
 * Quy tắc (kiểm tra ở máy chủ):
 * - Không tự đổi vai trò, không tự khóa chính mình.
 * - Công ty luôn còn ít nhất một Quản lý đang hoạt động.
 * - Khách chỉ "Chỉ xem" ở dự án.
 * - Hạ Quản lý xuống vai trò khác thì xóa xác minh 2 bước (vai trò khác không có xác minh 2 bước).
 * - Người chờ kích hoạt: vai trò và dự án ghi vào lời mời đang chờ, có hiệu lực khi kích hoạt.
 */
class UpdateUserAccess
{
    /**
     * @param  array<int|string, string>  $projectRoles  id dự án → 'view' | 'member' (không có = không tham gia)
     */
    public function handle(User $actor, User $user, RoleCode $role, array $projectRoles, bool $locked, ?string $lockedReason = null): void
    {
        $projectRoles = $this->cleanProjectRoles($projectRoles, $role);
        $currentRole = $user->roleCode();
        $currentlyLocked = $user->status === UserStatus::Locked;

        if ($user->is($actor) && ($role !== $currentRole || $locked !== $currentlyLocked)) {
            throw ValidationException::withMessages(['user' => __('users.errors.self')]);
        }

        DB::transaction(function () use ($actor, $user, $role, $projectRoles, $locked, $lockedReason, $currentRole, $currentlyLocked) {
            $user = User::lockForUpdate()->findOrFail($user->id);

            // Hạ vai trò hoặc khóa một Quản lý đang hoạt động: phải còn Quản lý hoạt động khác.
            $losesActiveAdmin = $currentRole === RoleCode::Admin && $user->status === UserStatus::Active
                && ($role !== RoleCode::Admin || $locked);
            if ($losesActiveAdmin && ! $this->hasOtherActiveAdmin($user)) {
                throw ValidationException::withMessages(['user' => __('users.errors.last_admin')]);
            }

            if ($role !== $currentRole) {
                $user->role_id = Role::byCode($role)->id;

                if ($currentRole === RoleCode::Admin) {
                    $user->forceFill([
                        'two_factor_secret' => null,
                        'two_factor_recovery_codes' => null,
                        'two_factor_confirmed_at' => null,
                    ]);
                }

                ActivityLog::record('user.role_change', $user, [
                    'before' => $currentRole->value,
                    'after' => $role->value,
                ], actor: $actor);
            }

            if ($locked && ! $currentlyLocked) {
                $user->status = UserStatus::Locked;
                $user->locked_reason = $lockedReason ?: null;
                ActivityLog::record('user.lock', $user, ['reason' => $user->locked_reason], actor: $actor);
            } elseif (! $locked && $currentlyLocked) {
                // Mở khóa: chưa từng đặt mật khẩu thì quay về chờ kích hoạt.
                $user->status = $user->password === null ? UserStatus::Pending : UserStatus::Active;
                $user->locked_reason = null;
                ActivityLog::record('user.unlock', $user, actor: $actor);
            } elseif ($locked && $currentlyLocked) {
                $user->locked_reason = $lockedReason ?: null;
            }

            $user->save();

            $this->saveProjectRoles($actor, $user, $role, $projectRoles);
        });
    }

    /** Bỏ dự án không tồn tại hoặc giá trị lạ; Khách chỉ được "Chỉ xem". */
    private function cleanProjectRoles(array $projectRoles, RoleCode $role): array
    {
        $existing = Project::whereIn('id', array_keys($projectRoles))->pluck('id')->all();
        $clean = [];

        foreach ($projectRoles as $projectId => $value) {
            $projectRole = ProjectRole::tryFrom((string) $value);

            if ($projectRole === null || ! in_array((int) $projectId, $existing, true)) {
                continue;
            }

            if ($role === RoleCode::Guest && $projectRole !== ProjectRole::View) {
                throw ValidationException::withMessages(['projects' => __('users.errors.guest_view_only')]);
            }

            $clean[(int) $projectId] = $projectRole->value;
        }

        ksort($clean);

        return $clean;
    }

    private function saveProjectRoles(User $actor, User $user, RoleCode $role, array $projectRoles): void
    {
        // Người chờ kích hoạt chưa có tên trong dự án: ghi vào lời mời đang chờ.
        if ($user->status === UserStatus::Pending) {
            $invitation = Invitation::where('email', $user->email)->whereNull('accepted_at')->latest('id')->first();
            $before = $invitation?->project_roles ?? [];

            $invitation?->update([
                'role_id' => Role::byCode($role)->id,
                'project_roles' => $projectRoles ?: null,
            ]);
        } else {
            $before = $user->projects()->get()
                ->mapWithKeys(fn ($p) => [$p->id => $p->pivot->project_role->value])->sort()->all();
            ksort($before);

            $user->projects()->sync(array_map(fn ($r) => ['project_role' => $r], $projectRoles));
        }

        $before = collect($before)->mapWithKeys(fn ($r, $id) => [(int) $id => $r])->sortKeys()->all();

        if ($before !== $projectRoles) {
            ActivityLog::record('user.projects_change', $user, ['before' => $before, 'after' => $projectRoles], actor: $actor);
        }
    }

    private function hasOtherActiveAdmin(User $user): bool
    {
        return User::where('id', '!=', $user->id)
            ->where('status', UserStatus::Active)
            ->where('role_id', Role::byCode(RoleCode::Admin)->id)
            ->exists();
    }
}

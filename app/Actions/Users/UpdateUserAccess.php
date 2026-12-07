<?php

namespace App\Actions\Users;

use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lưu thay đổi của một người ở trang Nhân viên và phân quyền (F-USR-01): vai trò, khóa/mở khóa.
 * Dự án tham gia KHÔNG sửa ở đây (chỉ sửa ở Thiết lập dự án, F-PRJ-00).
 * Chạy trong một giao dịch, ghi nhật ký từng thay đổi.
 *
 * Quy tắc (kiểm tra ở máy chủ):
 * - Không tự đổi vai trò, không tự khóa chính mình.
 * - Công ty luôn còn ít nhất một Quản lý đang hoạt động.
 * - Đổi sang Khách: các dự án đang "Nhân viên" chuyển thành "Chỉ xem" (Khách chỉ được xem).
 * - Hạ Quản lý xuống vai trò khác thì xóa xác minh 2 bước (vai trò khác không có xác minh 2 bước).
 * - Người chờ kích hoạt: vai trò ghi cả vào lời mời đang chờ, có hiệu lực khi kích hoạt.
 */
class UpdateUserAccess
{
    public function handle(User $actor, User $user, RoleCode $role, bool $locked, ?string $lockedReason = null): void
    {
        $currentRole = $user->roleCode();
        $currentlyLocked = $user->status === UserStatus::Locked;

        if ($user->is($actor) && ($role !== $currentRole || $locked !== $currentlyLocked)) {
            throw ValidationException::withMessages(['user' => __('users.errors.self')]);
        }

        DB::transaction(function () use ($actor, $user, $role, $locked, $lockedReason, $currentRole, $currentlyLocked) {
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

            if ($role !== $currentRole) {
                $this->syncPendingInvitation($user, $role);

                if ($role === RoleCode::Guest) {
                    $this->downgradeToViewOnly($actor, $user);
                }
            }
        });
    }

    /** Người chờ kích hoạt: vai trò trong lời mời đang chờ cũng đổi theo. */
    private function syncPendingInvitation(User $user, RoleCode $role): void
    {
        if ($user->status !== UserStatus::Pending) {
            return;
        }

        $invitation = Invitation::where('email', $user->email)->whereNull('accepted_at')->latest('id')->first();
        $invitation?->update(['role_id' => Role::byCode($role)->id]);
    }

    /** Khách chỉ được "Chỉ xem": các dự án đang "Nhân viên" (hoặc trong lời mời đang chờ) chuyển thành "Chỉ xem". */
    private function downgradeToViewOnly(User $actor, User $user): void
    {
        if ($user->status === UserStatus::Pending) {
            $invitation = Invitation::where('email', $user->email)->whereNull('accepted_at')->latest('id')->first();
            $before = $invitation?->project_roles ?? [];
            $after = array_map(fn () => ProjectRole::View->value, $before);
            $invitation?->update(['project_roles' => $after ?: null]);
        } else {
            $before = $user->projects()->get()
                ->mapWithKeys(fn ($p) => [$p->id => $p->pivot->project_role->value])->all();
            $after = array_map(fn () => ProjectRole::View->value, $before);

            foreach (array_keys($before) as $projectId) {
                $user->projects()->updateExistingPivot($projectId, ['project_role' => ProjectRole::View->value]);
            }
        }

        if ($before != $after) {
            ActivityLog::record('user.projects_change', $user, ['before' => $before, 'after' => $after], actor: $actor);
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

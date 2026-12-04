<?php

namespace App\Actions\Auth;

use App\Enums\ProjectRole;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Kích hoạt tài khoản từ thư mời (F-AUTH-02): đặt mật khẩu lần đầu, chuyển sang "Đang hoạt động",
 * thêm vào các dự án đã chọn lúc mời, đánh dấu lời mời đã dùng. Chạy trong một giao dịch.
 * Lời mời phải còn hiệu lực (kiểm tra ở InvitationController trước khi gọi).
 */
class AcceptInvitation
{
    public function handle(Invitation $invitation, string $password): User
    {
        return DB::transaction(function () use ($invitation, $password) {
            $user = User::where('email', $invitation->email)->lockForUpdate()->firstOrFail();

            $user->forceFill([
                'password' => $password,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
                'role_id' => $invitation->role_id,
            ])->save();

            // Dự án đã bị xóa sau khi mời thì bỏ qua.
            $projectRoles = collect($invitation->project_roles ?? [])
                ->filter(fn ($role, $projectId) => ProjectRole::tryFrom($role) !== null)
                ->only(Project::whereIn('id', array_keys($invitation->project_roles ?? []))->pluck('id')->all());

            foreach ($projectRoles as $projectId => $role) {
                $user->projects()->syncWithoutDetaching([$projectId => ['project_role' => $role]]);
            }

            $invitation->forceFill(['accepted_at' => now()])->save();

            ActivityLog::record('user.activate', $user, ['project_roles' => $projectRoles->all()], actor: $user);

            return $user;
        });
    }
}

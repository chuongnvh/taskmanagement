<?php

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mời một người vào hệ thống (F-USR-01) và gửi thư có link kích hoạt (F-AUTH-02).
 *
 * - Tạo tài khoản ở trạng thái "Chờ kích hoạt" (chưa có mật khẩu) với họ tên và vai trò.
 * - Tạo lời mời: link có hiệu lực 7 ngày; chỉ lưu bản băm của mã trong link.
 * - Dự án tham gia được thêm khi người đó kích hoạt (project_members chỉ chứa người đang hoạt động).
 * - Mời lại người đang chờ kích hoạt: cập nhật họ tên, vai trò; link cũ không dùng được nữa.
 * - Không mời được email đã có tài khoản đang hoạt động hoặc bị khóa (bị khóa thì mở khóa).
 *
 * Màn hình mời (Nhân viên và phân quyền) làm ở bước 1e; dữ liệu mẫu cũng dùng lớp này.
 */
class InviteUser
{
    public const VALID_DAYS = 7;

    /**
     * @param  array<int|string, string>  $projectRoles  mã dự án (id) → quyền (view/member)
     * @return array{invitation: Invitation, url: string}
     */
    public function handle(string $email, string $fullName, Role $role, array $projectRoles, User $inviter): array
    {
        $email = mb_strtolower(trim($email));
        $existing = User::where('email', $email)->first();

        if ($existing && $existing->status !== UserStatus::Pending) {
            throw ValidationException::withMessages(['email' => __('account.invite.already_exists')]);
        }

        $token = Str::random(48);

        $invitation = DB::transaction(function () use ($existing, $email, $fullName, $role, $projectRoles, $inviter, $token) {
            $user = $existing ?? new User(['email' => $email]);
            $user->fill([
                'full_name' => $fullName,
                'role_id' => $role->id,
                'status' => UserStatus::Pending,
                'locale' => $user->locale ?? CompanySetting::query()->value('default_locale') ?? 'vi',
            ])->save();

            // Mời lại: các link cũ chưa dùng không còn hiệu lực.
            Invitation::where('email', $email)->whereNull('accepted_at')->delete();

            $invitation = Invitation::create([
                'email' => $email,
                'role_id' => $role->id,
                'project_roles' => $projectRoles ?: null,
                'token_hash' => self::hash($token),
                'invited_by' => $inviter->id,
                'expires_at' => now()->addDays(self::VALID_DAYS),
            ]);

            ActivityLog::record('user.invite', $user, [
                'role' => $role->code->value,
                'project_roles' => $projectRoles,
            ], actor: $inviter);

            return $invitation;
        });

        $url = route('invitation.show', ['token' => $token]);

        User::where('email', $email)->first()->notify(new InvitationNotification($url, $inviter));

        return ['invitation' => $invitation, 'url' => $url];
    }

    /** Bản băm lưu trong invitations.token_hash. */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

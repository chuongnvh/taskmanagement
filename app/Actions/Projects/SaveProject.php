<?php

namespace App\Actions\Projects;

use App\Actions\Auth\InviteUser;
use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\TaskStatus;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Process;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Support\ProjectNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tạo dự án hoặc lưu Thiết lập dự án (F-PRJ-00). Đây là nơi DUY NHẤT sửa thành viên dự án.
 *
 * - $attributes: các trường của bảng projects (đã kiểm tra ở biểu mẫu).
 * - $members: id người dùng → 'member' | 'view' (người trong công ty, không phải Khách).
 * - $keepGuests: id các Khách đang có trong dự án muốn giữ lại.
 * - $newGuests: [['email' => …, 'name' => …]] khách mời thêm. Email chưa có tài khoản: tạo tài khoản Khách,
 *   gửi thư mời (luồng InviteUser), khách được "Chỉ xem" khi kích hoạt. Email đã có tài khoản: thêm thẳng "Chỉ xem".
 *
 * Quy tắc: Khách chỉ "Chỉ xem"; không bỏ được người đang là trưởng nhóm của quá trình chưa đóng
 * hoặc đang có việc chưa xong trong dự án. Ghi nhật ký tạo, sửa, đổi thành viên.
 */
class SaveProject
{
    public function __construct(private InviteUser $inviteUser) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int|string, string>  $members
     * @param  list<int>  $keepGuests
     * @param  list<array{email: string, name: string}>  $newGuests
     */
    public function handle(User $actor, ?Project $project, array $attributes, array $members, array $keepGuests = [], array $newGuests = []): Project
    {
        $toInvite = [];

        $project = DB::transaction(function () use ($actor, $project, $attributes, $members, $keepGuests, $newGuests, &$toInvite) {
            $isNew = $project === null;
            $project ??= new Project(['created_by' => $actor->id]);

            $before = $project->only(array_keys($attributes));
            $project->fill($attributes)->save();

            if ($isNew) {
                ActivityLog::record('project.create', $project, ['code' => $project->code], $project->id, $actor);
            } else {
                $changed = collect($project->getChanges())->except(['updated_at'])->keys()->all();
                if ($changed) {
                    ActivityLog::record('project.update', $project, [
                        'before' => array_intersect_key($this->plain($before), array_flip($changed)),
                        'after' => array_intersect_key($this->plain($project->only($changed)), array_flip($changed)),
                    ], $project->id, $actor);
                }
            }

            // Thành viên mong muốn: người trong công ty + Khách giữ lại + khách mời đã có tài khoản.
            $desired = $this->staffMembers($members);
            foreach ($project->members()->whereRelation('role', 'code', RoleCode::Guest->value)->pluck('users.id') as $guestId) {
                if (in_array($guestId, $keepGuests, true)) {
                    $desired[$guestId] = ProjectRole::View->value;
                }
            }

            foreach ($newGuests as $guest) {
                $email = mb_strtolower(trim($guest['email']));
                $existing = User::where('email', $email)->first();

                if ($existing === null) {
                    $toInvite[] = ['email' => $email, 'name' => trim($guest['name'])];
                } elseif ($existing->status === UserStatus::Active) {
                    $desired[$existing->id] = ProjectRole::View->value;
                } elseif ($existing->status === UserStatus::Pending) {
                    $this->addToPendingInvitation($existing, $project);
                } else {
                    throw ValidationException::withMessages(['guestEmail' => __('project.form.errors.guest_locked', ['email' => $email])]);
                }
            }

            $this->syncMembers($actor, $project, $desired);

            return $project;
        });

        // Gửi thư mời sau khi lưu dự án thành công.
        foreach ($toInvite as $guest) {
            $this->inviteUser->handle($guest['email'], $guest['name'], Role::byCode(RoleCode::Guest),
                [$project->id => ProjectRole::View->value], $actor);
        }

        return $project;
    }

    /**
     * Lý do không bỏ được một thành viên khỏi dự án; null = bỏ được.
     * Đang là trưởng nhóm quá trình chưa đóng, hoặc còn việc chưa xong trong dự án.
     */
    public static function removalBlocker(Project $project, int $userId): ?string
    {
        $leading = Process::where('project_id', $project->id)->where('lead_id', $userId)
            ->whereNull('locked_at')->pluck('code');
        if ($leading->isNotEmpty()) {
            return __('project.form.errors.is_lead', ['codes' => $leading->implode(', ')]);
        }

        $openTasks = Task::whereIn('process_id', Process::where('project_id', $project->id)->select('id'))
            ->where('assignee_id', $userId)
            ->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Cancelled->value])
            ->count();

        return $openTasks > 0 ? __('project.form.errors.has_tasks', ['count' => $openTasks]) : null;
    }

    /** Chỉ người đang hoạt động, không phải Khách; quyền phải là 'member' hoặc 'view'. */
    private function staffMembers(array $members): array
    {
        $ids = User::whereIn('id', array_keys($members))
            ->where('status', UserStatus::Active)
            ->whereRelation('role', 'code', '!=', RoleCode::Guest->value)
            ->pluck('id');

        $clean = [];
        foreach ($ids as $id) {
            $role = ProjectRole::tryFrom((string) $members[$id]);
            if ($role !== null) {
                $clean[$id] = $role->value;
            }
        }

        return $clean;
    }

    private function syncMembers(User $actor, Project $project, array $desired): void
    {
        $current = $project->members()->get()
            ->mapWithKeys(fn ($u) => [$u->id => $u->pivot->project_role->value])->all();

        foreach (array_diff_key($current, $desired) as $userId => $role) {
            if ($reason = self::removalBlocker($project, $userId)) {
                $name = User::find($userId)?->full_name;
                throw ValidationException::withMessages(['members' => __('project.form.errors.cannot_remove', ['name' => $name, 'reason' => $reason])]);
            }
        }

        ksort($current);
        ksort($desired);

        if ($current === $desired) {
            return;
        }

        $project->members()->sync(array_map(fn ($r) => ['project_role' => $r], $desired));

        foreach (array_keys(array_diff_key($desired, $current)) as $userId) {
            ProjectNotifications::invited($project, $userId, $actor);
        }

        ActivityLog::record('project.members_change', $project, ['before' => $current, 'after' => $desired], $project->id, $actor);
    }

    /** Người đã được mời nhưng chưa kích hoạt: thêm dự án vào lời mời đang chờ (Chỉ xem). */
    private function addToPendingInvitation(User $user, Project $project): void
    {
        $invitation = Invitation::where('email', $user->email)->whereNull('accepted_at')->latest('id')->first();

        if ($invitation) {
            $roles = $invitation->project_roles ?? [];
            $roles[(string) $project->id] ??= ProjectRole::View->value;
            $invitation->update(['project_roles' => $roles]);
        }
    }

    /** Đổi giá trị Enum, ngày sang chữ để lưu nhật ký. */
    private function plain(array $values): array
    {
        return array_map(fn ($v) => match (true) {
            $v instanceof \BackedEnum => $v->value,
            $v instanceof \DateTimeInterface => $v->format('Y-m-d'),
            default => $v,
        }, $values);
    }
}

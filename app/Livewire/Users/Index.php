<?php

namespace App\Livewire\Users;

use App\Actions\Auth\InviteUser;
use App\Actions\Users\UpdateUserAccess;
use App\Enums\PermissionCode;
use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Trang Nhân viên và phân quyền (F-USR-01), chỉ Quản lý.
 *
 * - Thẻ "Nhân viên": danh sách, tìm, lọc theo vai trò; chi tiết một người với các thay đổi ở dạng NHÁP
 *   (vai trò, quyền theo dự án, khóa/mở khóa), chỉ có hiệu lực khi bấm "Lưu thay đổi".
 *   Có thể sửa nhiều người rồi lưu từng người; người có nháp hiện nhãn "Chưa lưu".
 * - Thẻ "Bảng quyền theo vai trò": chỉ để xem (bản đầu quyền cố định, phương án B).
 * - Mời nhân viên, gửi lại lời mời, gửi thư đặt lại mật khẩu.
 *
 * Mọi thao tác kiểm tra quyền admin.manage ở máy chủ (boot() chạy ở mọi yêu cầu Livewire).
 * Quy tắc khi lưu nằm ở App\Actions\Users\UpdateUserAccess.
 */
class Index extends Component
{
    use AuthorizesRequests;

    #[Url]
    public string $tab = 'users';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'role')]
    public string $roleFilter = '';

    #[Url(as: 'u')]
    public ?int $selectedId = null;

    /**
     * Nháp theo từng người: id → ['role' => mã vai trò, 'projects' => [id dự án => 'none'|'view'|'member'],
     * 'locked' => bool, 'locked_reason' => string].
     */
    public array $drafts = [];

    public bool $inviting = false;

    public string $inviteEmail = '';

    public string $inviteName = '';

    public string $inviteRole = 'member';

    /** @var list<int|string> id dự án được chọn khi mời */
    public array $inviteProjects = [];

    public ?string $notice = null;

    public function boot(): void
    {
        $this->authorize(PermissionCode::AdminManage->value);
    }

    public function mount(): void
    {
        if (! in_array($this->tab, ['users', 'roles'], true)) {
            $this->tab = 'users';
        }

        if ($this->selectedId !== null && ! User::whereKey($this->selectedId)->exists()) {
            $this->selectedId = null;
        }

        $this->selectedId ??= auth()->id();
        $this->ensureDraft($this->selectedId);
    }

    // ---------------------------------------------------------------- Chọn, lọc

    public function select(int $id): void
    {
        $this->selectedId = $id;
        $this->notice = null;
        $this->resetErrorBag();
        $this->ensureDraft($id);
    }

    public function filterRole(string $role): void
    {
        $this->roleFilter = RoleCode::tryFrom($role)?->value ?? '';
    }

    public function showTab(string $tab): void
    {
        $this->tab = $tab === 'roles' ? 'roles' : 'users';
    }

    /** Đổi vai trò trong nháp: Khách chỉ "Chỉ xem" nên hạ các dự án "Nhân viên" xuống "Chỉ xem". */
    public function updatedDrafts($value, string $key): void
    {
        [$id, $field] = array_pad(explode('.', $key, 3), 2, null);

        if ($field === 'role' && $value === RoleCode::Guest->value && isset($this->drafts[$id]['projects'])) {
            foreach ($this->drafts[$id]['projects'] as $projectId => $projectRole) {
                if ($projectRole === ProjectRole::Member->value) {
                    $this->drafts[$id]['projects'][$projectId] = ProjectRole::View->value;
                }
            }
        }
    }

    public function toggleLock(): void
    {
        $id = $this->selectedId;
        $this->ensureDraft($id);
        $this->drafts[$id]['locked'] = ! $this->drafts[$id]['locked'];
    }

    // ---------------------------------------------------------------- Lưu, hủy

    public function save(UpdateUserAccess $update): void
    {
        $user = User::findOrFail($this->selectedId);
        $draft = $this->drafts[$user->id] ?? null;

        if ($draft === null) {
            return;
        }

        $role = RoleCode::tryFrom($draft['role']);
        if ($role === null) {
            throw ValidationException::withMessages(['user' => __('validation.in', ['attribute' => __('users.role')])]);
        }

        $projects = array_filter($draft['projects'], fn ($r) => $r !== 'none');

        $update->handle(auth()->user(), $user, $role, $projects, (bool) $draft['locked'], $draft['locked_reason'] ?? null);

        unset($this->drafts[$user->id]);
        $this->ensureDraft($user->id);
        unset($this->users, $this->counts);
        $this->notice = __('users.flash.saved', ['name' => $user->full_name]);
    }

    public function discard(): void
    {
        unset($this->drafts[$this->selectedId]);
        $this->ensureDraft($this->selectedId);
        $this->resetErrorBag();
    }

    // ---------------------------------------------------------------- Mời

    public function openInvite(): void
    {
        $this->inviting = true;
        $this->notice = null;
    }

    public function cancelInvite(): void
    {
        $this->reset('inviting', 'inviteEmail', 'inviteName', 'inviteRole', 'inviteProjects');
        $this->resetErrorBag();
    }

    public function invite(InviteUser $inviteUser): void
    {
        $this->inviteEmail = mb_strtolower(trim($this->inviteEmail));

        $data = $this->validate([
            'inviteEmail' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->where(
                fn ($q) => $q->where('status', '!=', UserStatus::Pending->value)
            )],
            'inviteName' => ['required', 'string', 'max:100'],
            'inviteRole' => ['required', Rule::enum(RoleCode::class)],
            'inviteProjects' => ['array'],
            'inviteProjects.*' => ['integer', Rule::exists('projects', 'id')->whereNull('deleted_at')],
        ], [
            'inviteEmail.unique' => __('account.invite.already_exists'),
        ], [
            'inviteEmail' => __('users.email'),
            'inviteName' => __('users.full_name'),
            'inviteRole' => __('users.role'),
        ]);

        $role = RoleCode::from($data['inviteRole']);
        $projectRole = $role === RoleCode::Guest ? ProjectRole::View : ProjectRole::Member;
        $projectRoles = collect($data['inviteProjects'])->mapWithKeys(fn ($id) => [(int) $id => $projectRole->value])->all();

        $inviteUser->handle($data['inviteEmail'], trim($data['inviteName']), Role::byCode($role), $projectRoles, auth()->user());

        $user = User::where('email', $data['inviteEmail'])->firstOrFail();
        $email = $data['inviteEmail'];
        $this->cancelInvite();
        unset($this->drafts[$user->id], $this->users, $this->counts);
        $this->select($user->id);
        $this->notice = __('users.flash.invited', ['email' => $email]);
    }

    public function resendInvite(InviteUser $inviteUser): void
    {
        $user = User::findOrFail($this->selectedId);

        if ($user->status !== UserStatus::Pending) {
            throw ValidationException::withMessages(['user' => __('users.errors.not_pending')]);
        }

        $invitation = Invitation::where('email', $user->email)->whereNull('accepted_at')->latest('id')->first();

        $inviteUser->handle($user->email, $user->full_name, $user->role, $invitation?->project_roles ?? [], auth()->user());

        ActivityLog::record('user.invite_resend', $user);
        $this->notice = __('users.flash.resent', ['email' => $user->email]);
    }

    public function sendPasswordReset(): void
    {
        $user = User::findOrFail($this->selectedId);

        if (! $user->isActive()) {
            throw ValidationException::withMessages(['user' => __('users.errors.not_active')]);
        }

        Password::broker()->sendResetLink(['email' => $user->email]);

        ActivityLog::record('user.password_reset_link', $user);
        $this->notice = __('users.flash.reset_sent', ['email' => $user->email]);
    }

    // ---------------------------------------------------------------- Dữ liệu cho giao diện

    #[Computed]
    public function users(): Collection
    {
        return User::query()
            ->with(['role', 'projects'])
            ->when($this->roleFilter !== '', fn ($q) => $q->whereRelation('role', 'code', $this->roleFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($q) => $q->where('full_name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByRaw('status = ? desc', [UserStatus::Active->value])
            ->orderBy('full_name')
            ->get();
    }

    /** Đếm theo vai trò và trạng thái (không theo bộ lọc). */
    #[Computed]
    public function counts(): array
    {
        $rows = User::query()->join('roles', 'roles.id', '=', 'users.role_id')
            ->selectRaw('roles.code as role, users.status, count(*) as total')
            ->groupBy('roles.code', 'users.status')->get();

        return [
            'total' => (int) $rows->sum('total'),
            'roles' => $rows->groupBy('role')->map(fn ($g) => (int) $g->sum('total'))->all(),
            'statuses' => $rows->groupBy(fn ($r) => $r->status)->map(fn ($g) => (int) $g->sum('total'))->all(),
        ];
    }

    #[Computed]
    public function projects(): Collection
    {
        return Project::query()->orderByRaw("status = 'active' desc")->orderBy('name')->get();
    }

    #[Computed]
    public function selected(): ?User
    {
        return $this->selectedId ? User::with(['role', 'projects'])->find($this->selectedId) : null;
    }

    /** 5 dòng nhật ký gần nhất: việc người này làm, hoặc việc làm với người này. */
    #[Computed]
    public function activity(): Collection
    {
        if (! $this->selectedId) {
            return collect();
        }

        return ActivityLog::query()->with('actor')
            ->where(fn ($q) => $q->where('actor_id', $this->selectedId)
                ->orWhere(fn ($q) => $q->where('entity_type', 'user')->where('entity_id', $this->selectedId)))
            ->latest('id')->limit(5)->get();
    }

    /** Ma trận quyền hiện tại: mã quyền → danh sách mã vai trò có quyền. */
    #[Computed]
    public function matrix(): array
    {
        $roles = Role::with('permissions')->get();

        return collect(PermissionCode::cases())->mapWithKeys(fn (PermissionCode $code) => [
            $code->value => $roles->filter(fn ($r) => $r->code === RoleCode::Admin || $r->permissions->contains('code', $code->value))
                ->map(fn ($r) => $r->code->value)->values()->all(),
        ])->all();
    }

    /** Nháp có khác dữ liệu thật không. */
    public function isDirty(int $id): bool
    {
        if (! isset($this->drafts[$id])) {
            return false;
        }

        $user = User::with(['role', 'projects'])->find($id);

        return $user !== null && $this->draftFor($user) != $this->drafts[$id];
    }

    public function render()
    {
        $dirtyIds = collect(array_keys($this->drafts))->filter(fn ($id) => $this->isDirty((int) $id))->values()->all();

        return view('livewire.users.index', ['dirtyIds' => $dirtyIds])
            ->title(__('users.title'));
    }

    // ---------------------------------------------------------------- Nội bộ

    private function ensureDraft(?int $id): void
    {
        if ($id === null || isset($this->drafts[$id])) {
            return;
        }

        $user = User::with(['role', 'projects'])->find($id);

        if ($user) {
            $this->drafts[$id] = $this->draftFor($user);
        }
    }

    /** Giá trị nháp ban đầu lấy từ dữ liệu thật (người chờ kích hoạt: lấy dự án từ lời mời). */
    private function draftFor(User $user): array
    {
        if ($user->status === UserStatus::Pending) {
            $invitation = Invitation::where('email', $user->email)->whereNull('accepted_at')->latest('id')->first();
            $current = collect($invitation?->project_roles ?? [])->mapWithKeys(fn ($r, $id) => [(int) $id => $r]);
        } else {
            $current = $user->projects->mapWithKeys(fn ($p) => [$p->id => $p->pivot->project_role->value]);
        }

        $projects = [];
        foreach ($this->projects as $project) {
            $projects[$project->id] = $current[$project->id] ?? 'none';
        }

        return [
            'role' => $user->roleCode()->value,
            'projects' => $projects,
            'locked' => $user->status === UserStatus::Locked,
            'locked_reason' => (string) $user->locked_reason,
        ];
    }
}

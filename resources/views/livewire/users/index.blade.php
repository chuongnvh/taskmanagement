{{--
    F-USR-01 Nhân viên và phân quyền (component App\Livewire\Users\Index).
    Bố cục theo bản thiết kế: đầu trang + nút "Mời nhân viên", hai thẻ (Nhân viên / Bảng quyền theo vai trò),
    thẻ Nhân viên gồm thanh tóm tắt, danh sách bên trái và chi tiết bên phải.
    Bảng dùng cột theo tỷ lệ (minmax(0, Nfr)), không có thanh cuộn ngang từ 1280px.
--}}
@use('App\Enums\PermissionCode')
@use('App\Enums\ProjectRole')
@use('App\Enums\RoleCode')
@use('App\Enums\UserStatus')
@use('App\Models\CompanySetting')
@php
    $tz = CompanySetting::timezone();
    $statusDot = [
        'active' => 'bg-[#16A34A]',
        'pending' => 'bg-[#D97706]',
        'locked' => 'bg-[#9CA3AF]',
    ];
    $selected = $this->selected;
    $draft = $selected ? ($drafts[$selected->id] ?? null) : null;
    $isSelf = $selected && $selected->id === auth()->id();
    $selectedDirty = $selected && in_array($selected->id, $dirtyIds);
    $draftRole = $draft ? RoleCode::tryFrom($draft['role']) : null;

    $button = 'inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-[10px] px-4 text-sm font-semibold';
    $buttonPrimary = $button.' bg-primary text-white hover:bg-[#1D4ED8]';
    $buttonSecondary = $button.' border border-gray-300 bg-white text-gray-900 hover:bg-gray-50';
    $input = 'h-10 w-full rounded-[10px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $label = 'text-[13px] font-semibold text-gray-700';
@endphp

<div class="flex flex-col gap-5">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <p class="text-sm text-gray-600">{{ __('users.crumb') }}</p>
            <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('users.title') }}</h1>
        </div>
        <button type="button" wire:click="openInvite" class="{{ $buttonPrimary }} h-11 px-[18px] font-bold">
            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            {{ __('users.invite') }}
        </button>
    </header>

    <div role="group" aria-label="{{ __('users.tabs.label') }}" class="flex w-fit gap-1 rounded-[10px] border border-gray-200 bg-white p-1">
        @foreach (['users', 'roles'] as $t)
            <button type="button" wire:click="showTab('{{ $t }}')" aria-pressed="{{ $tab === $t ? 'true' : 'false' }}"
                    class="min-h-9 cursor-pointer rounded-[7px] px-3.5 text-[13px] {{ $tab === $t ? 'bg-gray-900 font-bold text-white' : 'font-semibold text-gray-700 hover:bg-gray-100' }}">
                {{ __('users.tabs.'.$t) }}
            </button>
        @endforeach
    </div>

    @if ($notice)
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm text-[#14532D]">{{ $notice }}</p>
    @endif

    @error('user')
        <p role="alert" class="rounded-[10px] border border-[#FCA5A5] bg-[#FEF2F2] px-3.5 py-3 text-sm text-[#7F1D1D]">{{ $message }}</p>
    @enderror
    @error('projects')
        <p role="alert" class="rounded-[10px] border border-[#FCA5A5] bg-[#FEF2F2] px-3.5 py-3 text-sm text-[#7F1D1D]">{{ $message }}</p>
    @enderror

    {{-- ================================================================ Mời nhân viên --}}
    @if ($inviting)
        <form wire:submit="invite" class="flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">{{ __('users.invite_title') }}</h2>
                <p class="text-sm text-gray-600">{{ __('users.invite_intro', ['days' => \App\Actions\Auth\InviteUser::VALID_DAYS]) }}</p>
            </div>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,220px),1fr))] gap-4">
                <div class="flex flex-col gap-1.5">
                    <label for="moi-email" class="{{ $label }}">{{ __('users.email') }} <span class="text-[#B91C1C]">*</span></label>
                    <input id="moi-email" type="email" wire:model="inviteEmail" placeholder="{{ __('login.email_placeholder') }}"
                           @error('inviteEmail') aria-invalid="true" aria-describedby="moi-email-error" @enderror class="{{ $input }} @error('inviteEmail') border-[#DC2626] @enderror">
                    @error('inviteEmail') <span id="moi-email-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="moi-ten" class="{{ $label }}">{{ __('users.full_name') }} <span class="text-[#B91C1C]">*</span></label>
                    <input id="moi-ten" type="text" wire:model="inviteName" placeholder="{{ __('users.full_name_placeholder') }}"
                           @error('inviteName') aria-invalid="true" aria-describedby="moi-ten-error" @enderror class="{{ $input }} @error('inviteName') border-[#DC2626] @enderror">
                    @error('inviteName') <span id="moi-ten-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="moi-vai-tro" class="{{ $label }}">{{ __('users.role') }}</label>
                    <select id="moi-vai-tro" wire:model.live="inviteRole" class="{{ $input }}">
                        @foreach (RoleCode::cases() as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if ($inviteRole === RoleCode::Guest->value)
                <span class="text-[13px] text-gray-600">{{ __('users.invite_guest_hint') }}</span>
            @endif

            <fieldset class="flex flex-col gap-2">
                <legend class="{{ $label }} mb-2">{{ __('users.invite_projects') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @forelse ($this->projects as $project)
                        <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 text-sm hover:bg-gray-50">
                            <input type="checkbox" wire:model="inviteProjects" value="{{ $project->id }}" class="size-4 accent-primary">
                            <span aria-hidden="true" class="size-2.5 rounded-[3px]" style="background: {{ $project->color }}"></span>
                            {{ $project->name }}
                        </label>
                    @empty
                        <span class="text-sm text-gray-600">{{ __('users.no_projects_yet') }}</span>
                    @endforelse
                </div>
            </fieldset>

            <div class="flex justify-end gap-2.5">
                <button type="button" wire:click="cancelInvite" class="{{ $buttonSecondary }}">{{ __('users.cancel') }}</button>
                <button type="submit" class="{{ $buttonPrimary }}">{{ __('users.send_invite') }}</button>
            </div>
        </form>
    @endif

    {{-- ================================================================ Thẻ Nhân viên --}}
    @if ($tab === 'users')
        <section aria-label="{{ __('users.summary') }}" class="flex flex-wrap items-center gap-x-5 gap-y-3 rounded-[14px] border border-gray-200 bg-white px-4 py-3">
            <span class="text-sm font-bold">{{ __('users.count', ['count' => $this->counts['total']]) }}</span>

            <div role="group" aria-label="{{ __('users.filter_role') }}" class="flex flex-wrap gap-1.5">
                <button type="button" wire:click="filterRole('')" aria-pressed="{{ $roleFilter === '' ? 'true' : 'false' }}"
                        class="min-h-8 cursor-pointer rounded-full border px-3 text-[13px] {{ $roleFilter === '' ? 'border-gray-900 bg-gray-900 font-semibold text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}">
                    {{ __('users.all_roles') }}
                </button>
                @foreach (RoleCode::cases() as $r)
                    <button type="button" wire:click="filterRole('{{ $r->value }}')" aria-pressed="{{ $roleFilter === $r->value ? 'true' : 'false' }}"
                            class="min-h-8 cursor-pointer rounded-full border px-3 text-[13px] {{ $roleFilter === $r->value ? 'border-gray-900 bg-gray-900 font-semibold text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}">
                        {{ $r->label() }} <b>{{ $this->counts['roles'][$r->value] ?? 0 }}</b>
                    </button>
                @endforeach
            </div>

            <span class="flex flex-wrap items-center gap-3 text-[13px] text-gray-600">
                @foreach (UserStatus::cases() as $s)
                    <span class="flex items-center gap-1.5">
                        <span aria-hidden="true" class="size-2 rounded-full {{ $statusDot[$s->value] }}"></span>
                        {{ $s->label() }} <b class="text-gray-900">{{ $this->counts['statuses'][$s->value] ?? 0 }}</b>
                    </span>
                @endforeach
                @if (count($dirtyIds))
                    <span class="font-semibold text-[#B45309]">· {{ __('users.unsaved_count', ['count' => count($dirtyIds)]) }}</span>
                @endif
            </span>
        </section>

        <div class="flex flex-wrap items-start gap-5">
            {{-- Danh sách --}}
            <section aria-label="{{ __('users.list') }}" class="flex min-w-0 flex-[3_1_520px] flex-col gap-3 rounded-[14px] border border-gray-200 bg-white p-4">
                <div class="flex flex-col gap-1.5">
                    <label for="tim-tv" class="{{ $label }}">{{ __('users.search') }}</label>
                    <input id="tim-tv" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('users.search_placeholder') }}" class="{{ $input }}">
                </div>

                <div class="grid grid-cols-[minmax(0,5fr)_minmax(0,2fr)_minmax(0,3fr)_minmax(0,2fr)] gap-3 border-b border-gray-200 px-2 pb-2 text-xs font-semibold tracking-[0.04em] text-gray-500 uppercase">
                    <span>{{ __('users.col_user') }}</span><span>{{ __('users.col_role') }}</span><span>{{ __('users.col_projects') }}</span><span>{{ __('users.col_status') }}</span>
                </div>

                <div class="flex flex-col">
                    @forelse ($this->users as $u)
                        @php $pressed = $selected && $selected->id === $u->id; @endphp
                        <button type="button" wire:key="u-{{ $u->id }}" wire:click="select({{ $u->id }})" aria-pressed="{{ $pressed ? 'true' : 'false' }}"
                                class="grid cursor-pointer grid-cols-[minmax(0,5fr)_minmax(0,2fr)_minmax(0,3fr)_minmax(0,2fr)] items-center gap-3 rounded-lg px-2 py-2.5 text-left text-sm {{ $pressed ? 'bg-[#EFF6FF] ring-1 ring-primary/40' : 'hover:bg-gray-50' }}">
                            <span class="flex min-w-0 items-center gap-2.5">
                                <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gray-200 text-xs font-bold text-gray-700">{{ $u->initials() }}</span>
                                <span class="flex min-w-0 flex-col">
                                    <span class="truncate font-semibold">{{ $u->full_name }}</span>
                                    <span class="truncate text-xs text-gray-500">{{ $u->job_title ? $u->job_title.' · ' : '' }}{{ $u->email }}</span>
                                </span>
                            </span>
                            <span class="truncate">{{ $u->role->code->label() }}</span>
                            <span class="flex min-w-0 flex-wrap gap-1">
                                @forelse ($u->projects as $p)
                                    <span class="flex items-center gap-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700">
                                        <span aria-hidden="true" class="size-2 rounded-[2px]" style="background: {{ $p->color }}"></span>{{ $p->code }}
                                    </span>
                                @empty
                                    <span class="text-gray-400">{{ __('users.no_projects') }}</span>
                                @endforelse
                            </span>
                            <span class="flex flex-col items-start gap-1">
                                <span class="flex items-center gap-1.5 text-[13px]">
                                    <span aria-hidden="true" class="size-2 rounded-full {{ $statusDot[$u->status->value] }}"></span>{{ $u->status->label() }}
                                </span>
                                @if (in_array($u->id, $dirtyIds))
                                    <span class="rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[11px] font-semibold text-[#92400E]">{{ __('users.unsaved') }}</span>
                                @endif
                            </span>
                        </button>
                    @empty
                        <p class="px-2 py-6 text-center text-sm text-gray-600">{{ __('users.empty') }}</p>
                    @endforelse
                </div>
            </section>

            {{-- Chi tiết --}}
            <section aria-label="{{ __('users.detail') }}" class="flex min-w-0 flex-[2_1_360px] flex-col gap-5 rounded-[14px] border border-gray-200 bg-white p-5">
                @if (! $selected || ! $draft)
                    <p class="text-sm text-gray-600">{{ __('users.select_hint') }}</p>
                @else
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="flex size-12 shrink-0 items-center justify-center rounded-full bg-gray-900 text-base font-bold text-white">{{ $selected->initials() }}</span>
                        <div class="flex min-w-0 flex-col">
                            <h2 class="truncate text-lg font-bold">{{ $selected->full_name }}</h2>
                            @if ($selected->job_title)<span class="text-sm text-gray-600">{{ $selected->job_title }}</span>@endif
                            <span class="truncate text-sm text-gray-600">{{ $selected->email }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-[13px] text-gray-600">
                        <span class="flex items-center gap-1.5 font-semibold text-gray-900">
                            <span aria-hidden="true" class="size-2 rounded-full {{ $statusDot[$selected->status->value] }}"></span>{{ $selected->status->label() }}
                        </span>
                        <span>
                            {{ $selected->last_login_at
                                ? __('users.last_login', ['when' => $selected->last_login_at->timezone($tz)->format('d/m/Y H:i')])
                                : __('users.never_logged_in') }}
                        </span>
                    </div>

                    @if ($selected->status === UserStatus::Pending)
                        <p class="rounded-[10px] bg-[#FFFBEB] px-3 py-2 text-[13px] text-[#78350F]">{{ __('users.pending_hint') }}</p>
                    @endif

                    {{-- Vai trò --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="vai-tro-he-thong" class="{{ $label }}">{{ __('users.role') }}</label>
                        <select id="vai-tro-he-thong" wire:model.live="drafts.{{ $selected->id }}.role" @disabled($isSelf) class="{{ $input }} disabled:bg-gray-100 disabled:text-gray-500">
                            @foreach (RoleCode::cases() as $r)
                                <option value="{{ $r->value }}">{{ $r->label() }}</option>
                            @endforeach
                        </select>
                        @if ($isSelf)
                            <span class="text-[13px] text-gray-600">{{ __('users.self_role') }}</span>
                        @endif
                    </div>

                    {{-- Dự án tham gia: CHỈ HIỂN THỊ. Sửa thành viên ở Thiết lập dự án (F-PRJ-00). --}}
                    @php $isAdminRole = $selected->roleCode() === RoleCode::Admin; @endphp
                    <div class="flex flex-col gap-2">
                        <span class="{{ $label }}">{{ $isAdminRole ? __('users.projects_admin_title') : __('users.project_roles') }}</span>
                        <span class="text-[13px] text-gray-600">
                            {{ $isAdminRole ? __('users.projects_admin_hint') : __('users.project_roles_hint') }}
                        </span>
                        @if ($selected->status === UserStatus::Pending && $this->memberships->isNotEmpty())
                            <span class="text-[13px] font-semibold text-[#B45309]">{{ __('users.projects_pending') }}</span>
                        @endif
                        <ul class="flex flex-col gap-1">
                            @forelse ($this->memberships as $row)
                                <li wire:key="m-{{ $selected->id }}-{{ $row['project']->id }}"
                                    class="grid grid-cols-[minmax(0,3fr)_minmax(0,2fr)] items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-gray-50">
                                    <a href="{{ route('projects.show', $row['project']) }}" class="flex min-w-0 items-center gap-2 text-sm hover:underline">
                                        <span aria-hidden="true" class="size-2.5 shrink-0 rounded-[3px]" style="background: {{ $row['project']->color }}"></span>
                                        <span class="truncate">{{ $row['project']->name }}</span>
                                        @if ($row['project']->status === \App\Enums\ProjectStatus::Done)
                                            <span class="text-[11px] font-semibold text-gray-500">{{ __('users.project_done') }}</span>
                                        @endif
                                    </a>
                                    <span class="w-fit rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $row['role'] === ProjectRole::Member ? 'bg-[#DBEAFE] text-[#1E40AF]' : 'bg-gray-100 text-gray-700' }}">
                                        {{ $row['role']->label() }}
                                    </span>
                                </li>
                            @empty
                                <li class="text-sm text-gray-600">{{ __('users.no_memberships') }}</li>
                            @endforelse
                        </ul>
                    </div>

                    {{-- Khóa / mở khóa (vào nháp, có hiệu lực khi lưu) --}}
                    @unless ($isSelf)
                        <div class="flex flex-col gap-2">
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button" wire:click="toggleLock"
                                        class="{{ $button }} border {{ $draft['locked'] ? 'border-gray-300 bg-white text-gray-900 hover:bg-gray-50' : 'border-[#FCA5A5] bg-white text-[#B91C1C] hover:bg-[#FEF2F2]' }}">
                                    {{ $draft['locked'] ? __('users.unlock') : __('users.lock') }}
                                </button>
                                @if ($draft['locked'] && $selected->status !== UserStatus::Locked)
                                    <span class="text-[13px] font-semibold text-[#B45309]">{{ __('users.will_lock') }}</span>
                                @elseif (! $draft['locked'] && $selected->status === UserStatus::Locked)
                                    <span class="text-[13px] font-semibold text-[#B45309]">{{ __('users.will_unlock') }}</span>
                                @endif
                            </div>
                            @if ($draft['locked'])
                                <div class="flex flex-col gap-1.5">
                                    <label for="ly-do-khoa" class="{{ $label }}">{{ __('users.locked_reason') }}</label>
                                    <input id="ly-do-khoa" type="text" maxlength="255" wire:model.live.debounce.400ms="drafts.{{ $selected->id }}.locked_reason"
                                           placeholder="{{ __('users.locked_reason_placeholder') }}" class="{{ $input }}">
                                </div>
                            @endif
                        </div>
                    @endunless

                    {{-- Lưu / hủy --}}
                    <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-gray-200 pt-4">
                        <span class="mr-auto text-[13px] {{ $selectedDirty ? 'font-semibold text-[#B45309]' : 'text-gray-500' }}">
                            {{ $selectedDirty ? __('users.unsaved_changes') : __('users.no_changes') }}
                        </span>
                        @if ($selectedDirty)
                            <button type="button" wire:click="discard" class="{{ $buttonSecondary }}">{{ __('users.discard') }}</button>
                        @endif
                        <button type="button" wire:click="save" @disabled(! $selectedDirty) aria-disabled="{{ $selectedDirty ? 'false' : 'true' }}"
                                class="{{ $buttonPrimary }} disabled:cursor-not-allowed disabled:opacity-50">{{ __('users.save') }}</button>
                    </div>

                    {{-- Người này có thể (theo vai trò trong nháp) --}}
                    @if ($draftRole)
                        <div class="flex flex-col gap-2">
                            <span class="{{ $label }}">{{ __('users.can_do') }}</span>
                            <ul class="flex flex-col gap-1 text-[13px]">
                                @foreach (PermissionCode::cases() as $code)
                                    @php $allowed = in_array($draftRole->value, $this->matrix[$code->value], true); @endphp
                                    <li class="flex gap-2 {{ $allowed ? 'text-gray-800' : 'text-gray-400' }}">
                                        <span aria-hidden="true" class="w-3 shrink-0 font-bold {{ $allowed ? 'text-[#15803D]' : '' }}">{{ $allowed ? '✓' : '–' }}</span>
                                        <span>
                                            <span class="sr-only">{{ $allowed ? __('users.allowed') : __('users.not_allowed') }}:</span>
                                            {{ $code->label() }}
                                            @if ($allowed && $code->scopeNote($draftRole))
                                                <span class="text-gray-500">({{ __('users.only', ['scope' => $code->scopeNote($draftRole)]) }})</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            <button type="button" wire:click="showTab('roles')" class="w-fit cursor-pointer text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('users.see_matrix') }}</button>
                        </div>
                    @endif

                    {{-- Hoạt động gần đây --}}
                    <div class="flex flex-col gap-2">
                        <span class="{{ $label }}">{{ __('users.activity') }}</span>
                        @forelse ($this->activity as $log)
                            @php
                                $params = $log->action === 'user.role_change'
                                    ? ['before' => RoleCode::tryFrom($log->data['before'] ?? '')?->label(), 'after' => RoleCode::tryFrom($log->data['after'] ?? '')?->label()]
                                    : [];
                                $text = \Illuminate\Support\Facades\Lang::has('activity.'.$log->action) ? __('activity.'.$log->action, $params) : $log->action;
                            @endphp
                            <div class="flex flex-col text-[13px]">
                                <span class="text-gray-500">{{ $log->created_at->timezone($tz)->format('d/m/Y H:i') }}</span>
                                <span>
                                    {{ $text }}
                                    @if ($log->actor && $log->actor_id !== $selected->id)
                                        <span class="text-gray-500">{{ __('activity.by', ['name' => $log->actor->full_name]) }}</span>
                                    @endif
                                </span>
                            </div>
                        @empty
                            <span class="text-[13px] text-gray-500">{{ __('users.no_activity') }}</span>
                        @endforelse
                    </div>

                    {{-- Thao tác khác --}}
                    <div class="flex flex-wrap gap-2 border-t border-gray-200 pt-4">
                        @if ($selected->status === UserStatus::Pending)
                            <button type="button" wire:click="resendInvite" class="{{ $buttonSecondary }}">{{ __('users.resend_invite') }}</button>
                        @endif
                        @if ($selected->status === UserStatus::Active && ! $isSelf)
                            <button type="button" wire:click="sendPasswordReset" class="{{ $buttonSecondary }}">{{ __('users.send_reset') }}</button>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    @endif

    {{-- ================================================================ Thẻ Bảng quyền --}}
    @if ($tab === 'roles')
        <section aria-label="{{ __('users.matrix_title') }}" class="flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">{{ __('users.matrix_title') }}</h2>
                <p class="max-w-[760px] text-sm text-gray-600">{{ __('users.matrix_intro') }}</p>
            </div>

            <div role="table" class="flex flex-col text-sm">
                <div role="row" class="grid grid-cols-[minmax(0,6fr)_repeat(4,minmax(0,2fr))] gap-3 border-b border-gray-200 pb-2 text-xs font-semibold text-gray-500">
                    <span role="columnheader" class="tracking-[0.04em] uppercase">{{ __('users.matrix_permission') }}</span>
                    @foreach (RoleCode::cases() as $r)
                        <span role="columnheader" class="flex flex-col items-center text-center">
                            <span class="text-[13px] text-gray-900">{{ $r->label() }}</span>
                            <span class="font-normal">{{ __('users.count', ['count' => $this->counts['roles'][$r->value] ?? 0]) }}</span>
                        </span>
                    @endforeach
                </div>

                @foreach (collect(PermissionCode::cases())->groupBy(fn ($c) => $c->group()) as $group => $codes)
                    <div class="bg-gray-50 px-2 py-1.5 text-xs font-bold tracking-[0.04em] text-gray-600 uppercase">{{ __('permission.groups.'.$group) }}</div>
                    @foreach ($codes as $code)
                        <div role="row" class="grid grid-cols-[minmax(0,6fr)_repeat(4,minmax(0,2fr))] items-center gap-3 border-b border-gray-100 py-2">
                            <span role="rowheader" class="flex min-w-0 flex-col px-2">
                                <span class="font-semibold">{{ $code->label() }}</span>
                                @if (__($code->nameKey().'.hint'))
                                    <span class="text-xs text-gray-500">{{ __($code->nameKey().'.hint') }}</span>
                                @endif
                            </span>
                            @foreach (RoleCode::cases() as $r)
                                @php $allowed = in_array($r->value, $this->matrix[$code->value], true); @endphp
                                <span role="cell" class="flex flex-col items-center text-center">
                                    <span aria-hidden="true" class="text-base font-bold {{ $allowed ? 'text-[#15803D]' : 'text-gray-300' }}">{{ $allowed ? '✓' : '–' }}</span>
                                    <span class="sr-only">{{ $allowed ? __('users.allowed') : __('users.not_allowed') }}</span>
                                    @if ($allowed && $code->scopeNote($r))
                                        <span class="text-[11px] leading-tight text-gray-500">{{ __('users.only', ['scope' => $code->scopeNote($r)]) }}</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endforeach
                @endforeach
            </div>
        </section>
    @endif
</div>

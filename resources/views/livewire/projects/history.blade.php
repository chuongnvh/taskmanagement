{{--
    F-PRJ-02 Lịch sử dự án (component App\Livewire\Projects\History).
    Theo bản thiết kế: đầu trang (tên, trạng thái, Thiết lập dự án, chuyển dự án), danh sách quá trình
    mới nhất ở trên, chi tiết quá trình đang chọn với hai thẻ "Kết quả thay đổi" và "Hỏi & đáp".
    Phân loại là nhãn VIỀN, Trạng thái là nhãn TÔ NỀN (đặc tả: để không nhầm).
    Để bước sau: Mở quá trình mới, Đổi trưởng nhóm (2d); Tài liệu (n), Hỏi đáp, khối tổng hợp hỏi đáp (giai đoạn 3).
--}}
@use('App\Enums\ProcessStatus')
@use('App\Enums\RequirementKind')
@php
    $project = $this->project;
    $selected = $this->selected;
    $fmt = fn ($date) => $date?->localDate() ?? '—';
    $statusBadge = fn (ProcessStatus $s) => match ($s) {
        ProcessStatus::Doing => 'bg-[#DBEAFE] text-[#1E40AF]',
        ProcessStatus::Done => 'bg-[#DCFCE7] text-[#166534]',
        ProcessStatus::Draft => 'bg-gray-200 text-gray-700',
    };
    $statusDot = fn (ProcessStatus $s) => match ($s) {
        ProcessStatus::Doing => 'bg-[#2563EB]',
        ProcessStatus::Done => 'bg-[#16A34A]',
        ProcessStatus::Draft => 'bg-gray-400',
    };
    $kindBadge = fn (RequirementKind $k) => match ($k) {
        RequirementKind::Add => 'bg-[#DCFCE7] text-[#166534]',
        RequirementKind::Edit => 'bg-[#FEF3C7] text-[#92400E]',
        RequirementKind::Remove => 'bg-[#FEE2E2] text-[#991B1B]',
    };
    $button = 'inline-flex h-10 items-center justify-center rounded-[10px] px-4 text-sm font-semibold';
@endphp

<div class="flex flex-col gap-6">
    {{-- Đầu trang --}}
    <header class="flex flex-col gap-3">
        <nav aria-label="{{ __('history.breadcrumb') }}" class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
            @can('overview.view')
                <a href="{{ route('overview') }}" class="hover:underline">{{ __('nav.overview') }}</a>
            @else
                <a href="{{ route('my-projects') }}" class="hover:underline">{{ __('project.mine.title') }}</a>
            @endcan
            <span aria-hidden="true">/</span>
            <span>{{ $project->name }}</span>
        </nav>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex min-w-0 flex-col gap-1">
                <div class="flex flex-wrap items-center gap-3">
                    <span aria-hidden="true" class="size-3.5 shrink-0 rounded-[4px]" style="background: {{ $project->color }}"></span>
                    <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ $project->name }}</h1>
                    <span class="rounded-full bg-gray-200 px-2.5 py-0.5 text-xs font-semibold text-gray-700">{{ $project->status->label() }}</span>
                </div>
                <p class="text-sm text-gray-600">
                    {{ __('history.subtitle') }} <span class="text-gray-500">· {{ __('history.subtitle_note') }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-end gap-3">
                @can('admin.manage')
                    <a href="{{ route('projects.settings', $project) }}" class="{{ $button }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">
                        {{ __('project.form.settings') }}
                    </a>
                @endcan
                @if ($this->switchable->count() > 1)
                    <div class="flex flex-col gap-1">
                        <label for="chuyen-du-an" class="text-xs font-semibold text-gray-600">{{ __('history.switch_project') }}</label>
                        <select id="chuyen-du-an" x-data x-on:change="window.location = $event.target.value"
                                class="h-10 rounded-[10px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:outline-none">
                            @foreach ($this->switchable as $p)
                                <option value="{{ route('projects.show', $p) }}" @selected($p->is($project))>
                                    {{ $p->name }}{{ $p->status === \App\Enums\ProjectStatus::Done ? ' ('.__('history.project_done').')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm text-[#14532D]">{{ session('status') }}</p>
    @endif

    {{-- Danh sách quá trình --}}
    <section aria-label="{{ __('history.processes') }}" class="flex flex-col gap-3 rounded-[14px] border border-gray-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold">
                {{ __('history.processes') }}
                <span class="text-sm font-normal text-gray-500">· {{ __('history.process_count', ['count' => $this->processes->count()]) }}</span>
            </h2>
            @if ($this->processes->isNotEmpty())
                @can('create', [\App\Models\Process::class, $project])
                    <a href="{{ route('processes.create', $project) }}" class="{{ $button }} h-9 border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">
                        + {{ __('process.open.button') }}
                    </a>
                @endcan
            @endif
        </div>

        @if ($this->processes->isEmpty())
            <p class="text-sm text-gray-600">{{ __('history.empty') }}</p>
            @can('create', [\App\Models\Process::class, $project])
                <p class="text-sm text-gray-600">{{ __('history.empty_admin') }}</p>
                <a href="{{ route('processes.create', $project) }}" class="{{ $button }} w-fit bg-primary text-white hover:bg-[#1D4ED8]">
                    {{ __('process.open.first_button') }}
                </a>
            @endcan
        @else
            <ol class="flex flex-col gap-2">
                @foreach ($this->processes as $process)
                    @php
                        $pressed = $selected && $selected->id === $process->id;
                        $progress = $process->progress();
                    @endphp
                    <li wire:key="pr-{{ $process->id }}" class="flex flex-wrap items-center gap-3 rounded-[12px] border px-3 py-2.5 {{ $pressed ? 'border-primary bg-[#EFF6FF]' : 'border-gray-200 hover:bg-gray-50' }}">
                        <button type="button" wire:click="select('{{ $process->code }}')" aria-pressed="{{ $pressed ? 'true' : 'false' }}"
                                aria-label="{{ __('history.select_process', ['code' => $process->code, 'name' => $process->name]) }}"
                                class="grid min-w-0 flex-[1_1_520px] cursor-pointer grid-cols-[auto_minmax(0,5fr)_minmax(0,2fr)_minmax(0,2fr)] items-center gap-3 text-left">
                            <span class="rounded-md bg-gray-900 px-2 py-1 text-xs font-bold text-white">{{ $process->code }}</span>
                            <span class="flex min-w-0 flex-col">
                                <span class="truncate font-semibold">{{ $process->name }}</span>
                                <span class="truncate text-xs text-gray-500">
                                    {{ $process->typeLabel() }} · {{ $fmt($process->start_date) }} → {{ $fmt($process->actual_end_date ?? $process->planned_end_date) }}
                                    · {{ __('history.lead') }}: {{ $process->lead->full_name }}
                                </span>
                            </span>
                            <span class="flex flex-col gap-1">
                                <span aria-hidden="true" class="h-1.5 w-full overflow-hidden rounded-full bg-gray-200">
                                    <span class="block h-full rounded-full bg-primary" style="width: {{ $progress }}%"></span>
                                </span>
                                <span class="text-xs text-gray-600">{{ __('history.tasks_done', ['done' => $process->tasks_done, 'total' => $process->tasks_total]) }} · {{ $progress }}%</span>
                            </span>
                            <span class="flex items-center gap-1.5 text-[13px]">
                                <span aria-hidden="true" class="size-2 rounded-full {{ $statusDot($process->status) }}"></span>{{ $process->status->label() }}
                            </span>
                        </button>
                        @can('document.view')
                            <a href="{{ route('processes.documents', [$project, $process]) }}" class="{{ $button }} h-9 border border-gray-300 bg-white text-gray-900 hover:bg-gray-50"
                               aria-label="{{ __('history.open_documents', ['code' => $process->code, 'count' => $process->documents_total]) }}">
                                {{ __('document.button', ['count' => $process->documents_total]) }}
                            </a>
                        @endcan
                        @can('task.view')
                            <a href="{{ route('processes.board', [$project, $process]) }}" class="{{ $button }} h-9 border border-gray-300 bg-white text-gray-900 hover:bg-gray-50"
                               aria-label="{{ __('history.open_board', ['code' => $process->code]) }}">
                                {{ __('history.details') }} →
                            </a>
                        @endcan
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    {{-- Chi tiết quá trình đang chọn --}}
    @if ($selected)
        <section aria-label="{{ __('history.detail') }}" class="flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
            <div class="flex flex-col gap-2">
                <h2 class="text-lg font-bold">{{ $selected->code }} · {{ $selected->name }}</h2>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px] text-gray-600">
                    <span class="flex items-center gap-1.5">
                        {{ __('history.type') }}
                        <span class="rounded-full border border-gray-400 px-2.5 py-0.5 text-xs font-semibold text-gray-700">{{ $selected->typeLabel() }}</span>
                    </span>
                    <span class="flex items-center gap-1.5">
                        {{ __('history.status') }}
                        <span class="flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadge($selected->status) }}">
                            <span aria-hidden="true" class="size-1.5 rounded-full {{ $statusDot($selected->status) }}"></span>{{ $selected->status->label() }}
                        </span>
                    </span>
                    <span>
                        {{ $fmt($selected->start_date) }} → {{ $fmt($selected->actual_end_date ?? $selected->planned_end_date) }}
                        · {{ __('history.in_charge') }}: <b class="text-gray-900">{{ $selected->lead->full_name }}</b>
                    </span>
                    @can('changeLead', $selected)
                        @unless ($changingLead)
                            <button type="button" wire:click="startChangeLead" class="cursor-pointer text-[13px] font-semibold text-[#1D4ED8] hover:underline">
                                {{ __('process.lead_change.button') }}
                            </button>
                        @endunless
                    @endcan
                    @if (! $selected->isLocked())
                        @can('close', $selected)
                            <a href="{{ route('processes.close', [$project, $selected]) }}" class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('acceptance.button') }}</a>
                        @endcan
                    @else
                        @can('reopen', $selected)
                            @unless ($reopening)
                                <button type="button" wire:click="startReopen" class="cursor-pointer text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('acceptance.reopen') }}</button>
                            @endunless
                        @endcan
                    @endif
                </div>
            </div>

            @if ($notice !== '')
                <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm text-[#14532D]">{{ $notice }}</p>
            @endif

            {{-- Nghiệm thu của quá trình đã đóng (F-PRJ-04) --}}
            @if ($selected->isLocked() && $selected->acceptance)
                @php $acc = $selected->acceptance; @endphp
                <div class="flex flex-col gap-1.5 rounded-[12px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-[13px] text-[#14532D]">
                    <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <b class="text-sm">{{ __('acceptance.info_title') }}: {{ $acc->result?->label() ?? __('acceptance.result_none') }}</b>
                        <span>{{ __('acceptance.info_closed', ['date' => $acc->closed_at?->timezone(\App\Models\CompanySetting::timezone())->localDate() ?? '—', 'name' => $acc->closer?->full_name ?? '—']) }}</span>
                        @if ($acc->approverName())
                            <span>· {{ __('acceptance.info_approver', ['name' => $acc->approverName()]) }}</span>
                        @endif
                    </span>
                    @if ($acc->minutes)
                        <span>{{ __('acceptance.info_minutes') }}
                            @can('view', $acc->minutes)
                                <a href="{{ route('documents.download', $acc->minutes) }}" class="font-semibold text-[#1D4ED8] hover:underline">{{ $acc->minutes->name }}</a>
                            @else
                                {{ $acc->minutes->name }}
                            @endcan
                        </span>
                    @endif
                    @if ($acc->note)
                        <p class="whitespace-pre-line text-gray-800">{{ $acc->note }}</p>
                    @endif
                </div>
            @endif

            {{-- Mở lại quá trình (chỉ Quản lý, bắt buộc lý do) --}}
            @if ($reopening)
                <form wire:submit="reopen" class="flex flex-col gap-3 rounded-[12px] border border-gray-200 bg-gray-50 p-4">
                    <h3 class="text-[15px] font-bold">{{ __('acceptance.reopen_title', ['code' => $selected->code]) }}</h3>
                    <p class="text-[13px] text-gray-600">{{ __('acceptance.reopen_intro', ['lead' => $selected->lead->full_name]) }}</p>
                    <div class="flex flex-col gap-1.5">
                        <label for="ly-do-mo-lai" class="text-[13px] font-semibold text-gray-700">{{ __('acceptance.reopen_reason') }} <span class="text-[#B91C1C]">*</span></label>
                        <textarea id="ly-do-mo-lai" rows="2" wire:model="reopenReason" maxlength="1000" placeholder="{{ __('acceptance.reopen_placeholder') }}"
                                  @error('reopenReason') aria-invalid="true" aria-describedby="ly-do-mo-lai-loi" @enderror
                                  class="w-full rounded-[10px] border bg-white px-3 py-2 text-sm focus:border-primary focus:outline-none {{ $errors->has('reopenReason') ? 'border-[#DC2626]' : 'border-gray-300' }}"></textarea>
                        @error('reopenReason') <span id="ly-do-mo-lai-loi" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] bg-primary px-4 text-sm font-bold text-white hover:bg-[#1D4ED8]">{{ __('acceptance.reopen_submit') }}</button>
                        <button type="button" wire:click="cancelEdits" class="inline-flex h-10 cursor-pointer items-center rounded-[10px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-900 hover:bg-gray-50">{{ __('acceptance.reopen_cancel') }}</button>
                    </div>
                </form>
            @endif

            {{-- Đổi trưởng nhóm (chỉ Quản lý, quá trình chưa đóng) --}}
            @if ($changingLead)
                <form wire:submit="changeLead" class="flex flex-col gap-3 rounded-[12px] border border-gray-200 bg-gray-50 p-4">
                    <h3 class="text-[15px] font-bold">{{ __('process.lead_change.title', ['code' => $selected->code]) }}</h3>
                    <p class="text-[13px] text-gray-600">{{ __('process.lead_change.intro', ['name' => $selected->lead->full_name]) }}</p>
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-1.5">
                            <label for="truong-nhom-moi" class="text-[13px] font-semibold text-gray-700">{{ __('process.lead_change.new_lead') }}</label>
                            <select id="truong-nhom-moi" wire:model="newLeadId" @error('newLeadId') aria-invalid="true" aria-describedby="truong-nhom-moi-loi" @enderror
                                    class="h-10 w-full rounded-[10px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:outline-none @error('newLeadId') border-[#DC2626] @enderror">
                                <option value="">— {{ __('process.open.choose_lead') }} —</option>
                                @foreach ($this->leadCandidates as $user)
                                    @if ($user->id !== $selected->lead_id)
                                        <option value="{{ $user->id }}">{{ $user->full_name }} · {{ $user->roleCode()->label() }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="{{ $button }} cursor-pointer bg-primary text-white hover:bg-[#1D4ED8]">{{ __('process.lead_change.save') }}</button>
                        <button type="button" wire:click="cancelEdits" class="{{ $button }} cursor-pointer border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('process.open.cancel') }}</button>
                    </div>
                    @error('newLeadId') <span id="truong-nhom-moi-loi" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                </form>
            @endif

            @if ($selected->reason)
                <p class="text-sm"><b>{{ __('history.reason') }}:</b> {{ $selected->reason }}</p>
            @endif
            @if ($this->parallelOpen)
                <p class="rounded-[10px] border border-[#FDE68A] bg-[#FFFBEB] px-3.5 py-2.5 text-sm text-[#78350F]">
                    <b>{{ __('history.parallel_reason', ['code' => $this->parallelOpen['previous']]) }}:</b> {{ $this->parallelOpen['reason'] }}
                </p>
            @endif

            <div role="group" aria-label="{{ __('history.tabs') }}" class="flex w-fit gap-1 rounded-[10px] border border-gray-200 bg-white p-1">
                @foreach (['changes' => __('history.tab_changes'), 'qa' => __('history.tab_qa')] as $key => $label)
                    <button type="button" wire:click="showTab('{{ $key }}')" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}"
                            class="min-h-9 cursor-pointer rounded-[7px] px-3.5 text-[13px] {{ $tab === $key ? 'bg-gray-900 font-bold text-white' : 'font-semibold text-gray-700 hover:bg-gray-100' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @if ($tab === 'changes')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[13px] text-gray-600">
                        {{ $selected->previous ? __('history.compared_to', ['code' => $selected->previous->code]) : __('history.first_process') }}
                    </p>
                    @if ($reqDraft === null && ! $selected->isLocked())
                        @can('manage', $selected)
                            <button type="button" wire:click="startEditRequirements" class="{{ $button }} h-9 cursor-pointer border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">
                                {{ __('history.edit_requirements') }}
                            </button>
                        @endcan
                    @endif
                </div>
                @if ($reqDraft !== null)
                    {{-- Sửa yêu cầu: thứ tự trong danh sách là Y1, Y2… sau khi lưu --}}
                    <form wire:submit="saveRequirements" class="flex flex-col gap-3">
                        @forelse ($reqDraft as $i => $row)
                            <div wire:key="draft-{{ $i }}-{{ $row['id'] ?? 'moi' }}" class="flex flex-col gap-2 rounded-[10px] border border-gray-200 p-3">
                                <div class="grid grid-cols-[auto_minmax(0,1.2fr)_minmax(0,5fr)_auto] items-start gap-2.5">
                                    <span class="mt-2.5 text-xs font-bold text-gray-500">Y{{ $i + 1 }}</span>
                                    <select wire:model="reqDraft.{{ $i }}.kind" aria-label="{{ __('process.open.requirement_kind', ['code' => 'Y'.($i + 1)]) }}"
                                            class="h-10 rounded-[8px] border border-gray-300 bg-white px-2.5 text-sm focus:border-primary focus:outline-none">
                                        @foreach (RequirementKind::cases() as $case)
                                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                        @endforeach
                                    </select>
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <input type="text" maxlength="255" wire:model="reqDraft.{{ $i }}.title" aria-label="{{ __('process.open.requirement_title_of', ['code' => 'Y'.($i + 1)]) }}"
                                               placeholder="{{ __('process.open.requirement_placeholder') }}"
                                               class="h-10 w-full rounded-[8px] border border-gray-300 bg-white px-2.5 text-sm focus:border-primary focus:outline-none @error('reqDraft.'.$i.'.title') border-[#DC2626] @enderror">
                                        @error('reqDraft.'.$i.'.title') <span class="text-[13px] font-semibold text-[#B91C1C]">{{ __('process.open.errors.requirement_title', ['code' => 'Y'.($i + 1)]) }}</span> @enderror
                                    </div>
                                    <button type="button" wire:click="removeDraftRequirement({{ $i }})" aria-label="{{ __('process.open.remove_requirement', ['code' => 'Y'.($i + 1)]) }}"
                                            class="flex size-10 cursor-pointer items-center justify-center rounded-[8px] text-gray-500 hover:bg-gray-100 hover:text-[#B91C1C]">✕</button>
                                </div>
                                <input type="text" maxlength="2000" wire:model="reqDraft.{{ $i }}.note" aria-label="{{ __('process.open.requirement_note_of', ['code' => 'Y'.($i + 1)]) }}"
                                       placeholder="{{ __('process.open.requirement_note_placeholder') }}"
                                       class="h-10 w-full rounded-[8px] border border-gray-300 bg-white px-2.5 text-sm focus:border-primary focus:outline-none">
                            </div>
                        @empty
                            <p class="text-sm text-gray-600">{{ __('history.no_requirements') }}</p>
                        @endforelse
                        <p class="text-[13px] text-gray-600">{{ __('history.requirements_delete_hint') }}</p>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" wire:click="addDraftRequirement" class="{{ $button }} cursor-pointer border border-dashed border-gray-400 bg-white text-gray-900 hover:bg-gray-50">
                                + {{ __('process.open.add_requirement') }}
                            </button>
                            <span class="flex-1"></span>
                            <button type="button" wire:click="cancelEdits" class="{{ $button }} cursor-pointer border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('process.open.cancel') }}</button>
                            <button type="submit" class="{{ $button }} cursor-pointer bg-primary text-white hover:bg-[#1D4ED8]">{{ __('history.save_requirements') }}</button>
                        </div>
                    </form>
                @elseif ($selected->requirements->isEmpty())
                    <p class="text-sm text-gray-600">{{ __('history.no_requirements') }}</p>
                @else
                    <ul class="flex flex-col gap-2">
                        @foreach ($selected->requirements as $req)
                            <li wire:key="req-{{ $req->id }}" class="grid grid-cols-[auto_auto_minmax(0,1fr)] items-start gap-3 rounded-[10px] border border-gray-100 px-3 py-2.5">
                                <span class="text-xs font-bold text-gray-500">{{ $req->label() }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $kindBadge($req->kind) }}">{{ $req->kind->label() }}</span>
                                <span class="flex min-w-0 flex-col">
                                    <span class="text-sm font-semibold">{{ $req->title }}</span>
                                    @if ($req->note)
                                        <span class="text-[13px] text-gray-600">{{ $req->note }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @else
                {{-- Hỏi & đáp của quá trình đang chọn (F-QA-01); trả lời, hỏi tiếp ở trang Hỏi & đáp. --}}
                @php
                    $qaTz = \App\Models\CompanySetting::timezone();
                    $canAskHere = ! $selected->isLocked() && auth()->user()->can('ask', [\App\Models\Question::class, $selected]);
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('projects.qa', ['project' => $project, 'v' => $selected->code]) }}" wire:navigate class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('qa.open_page') }} →</a>
                    @if ($canAskHere)
                        <a href="{{ route('projects.qa', ['project' => $project, 'v' => $selected->code, 'moi' => 1]) }}" wire:navigate
                           class="inline-flex h-9 items-center rounded-[10px] bg-primary px-3.5 text-[13px] font-bold text-white hover:bg-[#1D4ED8]">+ {{ __('qa.ask_for', ['code' => $selected->code]) }}</a>
                    @endif
                </div>
                @forelse ($this->questions as $q)
                    <a wire:key="hq-{{ $q->id }}" href="{{ route('projects.qa', ['project' => $project, 'v' => $selected->code, 'cau-hoi' => $q->id]) }}" wire:navigate
                       class="flex flex-col gap-1.5 rounded-[12px] border border-gray-200 bg-white p-3 hover:border-gray-400">
                        <span class="flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="rounded-full px-2 py-0.5 font-semibold {{ $q->status === \App\Enums\QuestionStatus::Open ? 'bg-[#FEF3C7] text-[#92400E]' : 'bg-[#DCFCE7] text-[#14532D]' }}">{{ $q->status->label() }}</span>
                            @if ($q->urgent)
                                <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 font-semibold text-[#991B1B]">{{ __('qa.urgent') }}</span>
                            @endif
                            @if ($q->replies_count)
                                <span class="text-gray-600">{{ __('qa.answers_count', ['count' => $q->replies_count]) }}</span>
                            @endif
                        </span>
                        <span class="text-sm font-semibold break-words text-gray-900">{{ $q->title }}</span>
                        <span class="text-xs text-gray-600">{{ __('qa.asker_to', ['asker' => $q->askerName(), 'to' => $q->recipient?->full_name ?? '—', 'date' => $q->created_at->timezone($qaTz)->localDate()]) }}@if ($q->task) · {{ __('qa.about_task', ['title' => $q->task->title]) }}@endif</span>
                    </a>
                @empty
                    <p class="rounded-[10px] bg-gray-50 px-3.5 py-3 text-sm text-gray-600">{{ __('qa.history_empty') }}</p>
                @endforelse
            @endif
        </section>
    @endif
</div>

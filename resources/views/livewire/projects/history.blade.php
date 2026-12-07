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
    $fmt = fn ($date) => $date?->format('d/m/Y') ?? '—';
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
                        <a href="{{ route('processes.board', [$project, $process]) }}" class="{{ $button }} h-9 border border-gray-300 bg-white text-gray-900 hover:bg-gray-50"
                           aria-label="{{ __('history.open_board', ['code' => $process->code]) }}">
                            {{ __('history.details') }} →
                        </a>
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
                </div>
            </div>

            @if ($selected->reason)
                <p class="text-sm"><b>{{ __('history.reason') }}:</b> {{ $selected->reason }}</p>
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
                <p class="text-[13px] text-gray-600">
                    {{ $selected->previous ? __('history.compared_to', ['code' => $selected->previous->code]) : __('history.first_process') }}
                </p>
                @if ($selected->requirements->isEmpty())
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
                <p class="rounded-[10px] bg-gray-50 px-3.5 py-3 text-sm text-gray-600">{{ __('history.qa_later') }}</p>
            @endif
        </section>
    @endif
</div>

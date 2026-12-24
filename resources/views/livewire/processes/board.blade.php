{{--
    F-TSK-01 Bảng phân công việc (component App\Livewire\Processes\Board).
    Theo bản thiết kế "3. Bảng phân công việc": đầu trang + tìm kiếm, thanh tóm tắt, Gantt theo ngày, bảng cột.
    Khác bản thiết kế (theo đặc tả): đủ 6 trạng thái (thiết kế có 4, trong đó "Quá hạn" là trạng thái riêng);
    trễ hạn chỉ là dấu đỏ trên thẻ; việc Hủy gom ở nhóm "Đã hủy (n)". Nút "Đóng quá trình" (F-PRJ-04) ở đầu trang cho trưởng nhóm của quá trình hoặc Quản lý;
    hỏi đáp của việc ở khối riêng. Tài liệu đính kèm: khối Documents\Attachments dưới biểu mẫu sửa việc.
--}}
@use('App\Enums\TaskPriority')
@use('App\Enums\TaskStatus')
@php
    $project = $this->project;
    $process = $this->process;
    $summary = $this->summary;
    $timeline = $this->timeline;
    $visible = $this->visibleTasks;
    $locked = $process->isLocked();
    // Thêm/sửa/xóa, chuyển trạng thái: trưởng nhóm của quá trình hoặc Quản lý, khi quá trình chưa đóng (máy chủ kiểm tra lại).
    $canManage = ! $locked && auth()->user()->can('manage', $process);
    $label = 'text-[13px] font-semibold text-gray-700';
    $input = 'h-10 w-full rounded-[10px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';
    $button = 'inline-flex h-10 cursor-pointer items-center justify-center rounded-[10px] px-4 text-sm font-bold';
    $fmt = fn ($d) => $d?->localDate() ?? '—';
    $short = fn ($d) => $d?->localDayMonth() ?? '—';
    $section = 'flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5';

    // Màu theo trạng thái: nền thẻ, nhãn, thanh Gantt (nền thanh, phần đã làm), chấm chú thích.
    $tone = [
        'todo' => ['card' => 'bg-[#FFFBEB] border-[#FDE68A]', 'badge' => 'bg-[#FEF3C7] text-[#78350F]', 'track' => 'bg-[#FDE68A]', 'fill' => 'bg-[#B45309]', 'dot' => 'bg-[#F59E0B]'],
        'doing' => ['card' => 'bg-[#EFF6FF] border-[#BFDBFE]', 'badge' => 'bg-[#DBEAFE] text-[#1E3A8A]', 'track' => 'bg-[#BFDBFE]', 'fill' => 'bg-[#2563EB]', 'dot' => 'bg-[#2563EB]'],
        'review' => ['card' => 'bg-[#F5F3FF] border-[#DDD6FE]', 'badge' => 'bg-[#EDE9FE] text-[#4C1D95]', 'track' => 'bg-[#DDD6FE]', 'fill' => 'bg-[#7C3AED]', 'dot' => 'bg-[#7C3AED]'],
        'rework' => ['card' => 'bg-[#FFF7ED] border-[#FED7AA]', 'badge' => 'bg-[#FFEDD5] text-[#9A3412]', 'track' => 'bg-[#FED7AA]', 'fill' => 'bg-[#EA580C]', 'dot' => 'bg-[#EA580C]'],
        'done' => ['card' => 'bg-[#F0FDF4] border-[#BBF7D0]', 'badge' => 'bg-[#DCFCE7] text-[#14532D]', 'track' => 'bg-[#BBF7D0]', 'fill' => 'bg-[#15803D]', 'dot' => 'bg-[#15803D]'],
        'cancelled' => ['card' => 'bg-gray-50 border-gray-200', 'badge' => 'bg-gray-100 text-gray-700', 'track' => 'bg-gray-200', 'fill' => 'bg-gray-400', 'dot' => 'bg-gray-400'],
    ];
    $priorityBadge = [
        'urgent' => 'bg-[#DC2626] text-white',
        'high' => 'bg-[#FFEDD5] text-[#9A3412]',
        'normal' => 'bg-[#E0E7FF] text-[#3730A3]',
        'low' => 'bg-gray-100 text-gray-700',
    ];
    $dueTone = [
        'late' => 'font-bold text-[#B91C1C]',
        'review_late' => 'font-semibold text-[#92400E]',
        'soon' => 'font-semibold text-[#9A3412]',
        'normal' => 'text-gray-600',
        'done' => 'text-[#15803D]',
        'cancelled' => 'text-gray-500',
    ];
    $dayCols = 'grid-template-columns: repeat('.$timeline['count'].', minmax(0, 1fr))';
@endphp

<div class="flex flex-col gap-5">
    {{-- Đầu trang --}}
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex min-w-0 flex-col gap-1.5">
            <nav aria-label="{{ __('history.breadcrumb') }}" class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                @can('overview.view')
                    <a href="{{ route('overview') }}" class="hover:underline">{{ __('nav.overview') }}</a>
                @else
                    <a href="{{ route('my-projects') }}" class="hover:underline">{{ __('project.mine.title') }}</a>
                @endcan
                <span aria-hidden="true">/</span>
                <a href="{{ route('projects.show', ['project' => $project, 'v' => $process->code]) }}" class="hover:underline">{{ $project->name }}</a>
                <span aria-hidden="true">/</span>
                <span>{{ $process->code }} · {{ $process->name }}</span>
            </nav>
            <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('board.title') }}</h1>
            <p class="text-sm text-gray-600">
                {{ __('board.subtitle', [
                    'code' => $process->code,
                    'from' => $fmt($process->start_date),
                    'to' => $fmt($process->actual_end_date ?? $process->planned_end_date),
                    'lead' => $process->lead->full_name,
                    'today' => $fmt($this->today),
                ]) }}
                · {{ __('board.progress_note') }}
                @can('task.update_own')
                    <a href="{{ route('my-tasks') }}" class="font-semibold text-[#1D4ED8] hover:underline">{{ __('nav.my_tasks') }}</a>
                @else
                    {{ __('nav.my_tasks') }}
                @endcan
            </p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
        @if (! $locked)
            @can('close', $process)
                <a href="{{ route('processes.close', [$project, $process]) }}" class="inline-flex h-10 items-center gap-2 rounded-[10px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                    <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                    {{ __('acceptance.button') }}
                </a>
            @endcan
        @endif
        <div class="flex w-[280px] max-w-full flex-col gap-1">
            <label for="tim-viec" class="text-xs font-semibold text-gray-600">{{ __('board.search') }}</label>
            <input id="tim-viec" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('board.search_placeholder') }}"
                   class="h-10 rounded-[10px] border border-gray-300 bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
        </div>
        </div>
    </header>

    @if ($locked)
        <p role="status" class="rounded-[10px] border border-gray-300 bg-gray-50 px-3.5 py-3 text-sm text-gray-700">{{ __('board.locked', ['code' => $process->code]) }}</p>
    @endif

    {{-- Thanh tóm tắt --}}
    <section aria-label="{{ __('board.summary') }}" class="flex flex-wrap items-center gap-x-5 gap-y-3 rounded-[14px] border border-gray-200 bg-white px-5 py-4">
        <b class="text-[15px]">{{ __('board.task_count', ['count' => $summary['total']]) }}</b>
        @foreach (TaskStatus::cases() as $status)
            <span class="flex items-center gap-1.5 text-[13px] text-gray-700">
                <span aria-hidden="true" class="size-2.5 rounded-full {{ $tone[$status->value]['dot'] }}"></span>{{ $status->label() }} <b class="text-gray-900">{{ $summary['counts'][$status->value] }}</b>
            </span>
        @endforeach
        <span class="flex items-center gap-1.5 text-[13px] {{ $summary['overdue'] > 0 ? 'font-semibold text-[#B91C1C]' : 'text-gray-700' }}">
            {{ __('board.overdue') }} <b>{{ $summary['overdue'] }}</b>
        </span>
        <span class="ml-auto flex min-w-[200px] items-center gap-2.5 text-[13px] text-gray-700">
            {{ __('board.progress') }} <b class="text-gray-900">{{ $summary['progress'] }}%</b>
            <span role="img" aria-label="{{ __('board.progress_aria', ['pct' => $summary['progress']]) }}" class="h-2 flex-1 overflow-hidden rounded-full bg-gray-200">
                <span class="block h-full rounded-full bg-primary" style="width: {{ $summary['progress'] }}%"></span>
            </span>
        </span>
    </section>

    {{-- Biểu đồ Gantt --}}
    <section aria-label="{{ __('board.gantt') }}" class="{{ $section }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold">{{ __('board.gantt') }} <span class="text-sm font-normal text-gray-500">· {{ __('board.gantt_note') }}</span></h2>
            <div class="flex flex-wrap gap-3 text-xs text-gray-600">
                @foreach (TaskStatus::cases() as $status)
                    <span class="flex items-center gap-1.5"><span aria-hidden="true" class="size-2.5 rounded-sm {{ $tone[$status->value]['dot'] }}"></span>{{ $status->label() }}</span>
                @endforeach
            </div>
        </div>

        @if ($visible->isEmpty())
            <p class="text-sm text-gray-600">{{ $this->tasks->isEmpty() ? __('board.empty') : __('board.no_match') }}</p>
        @else
            <div class="flex flex-col">
                <div class="grid grid-cols-[minmax(0,3fr)_minmax(0,8fr)_minmax(0,1.5fr)] items-end gap-3 border-b border-gray-200 pb-1.5 text-xs font-semibold text-gray-500">
                    <span>{{ __('board.col_task') }}</span>
                    <div aria-hidden="true" class="grid" style="{{ $dayCols }}">
                        @foreach ($timeline['days'] as $day)
                            <span class="text-center text-[11px] {{ $day['today'] ? 'rounded bg-[#DC2626] font-bold text-white' : ($day['off'] ? 'text-gray-400' : 'text-gray-600') }}">{{ $day['today'] ? $day['date']->day : $day['label'] }}</span>
                        @endforeach
                    </div>
                    <span>{{ __('board.col_due') }}</span>
                </div>

                @foreach ($visible as $task)
                    @php
                        $pos = $this->barPosition($task);
                        $due = $this->dueInfo($task);
                        $t = $tone[$task->status->value];
                    @endphp
                    <div wire:key="g-{{ $task->id }}" class="grid grid-cols-[minmax(0,3fr)_minmax(0,8fr)_minmax(0,1.5fr)] items-center gap-3 border-b border-gray-100 py-1.5">
                        <div class="flex min-w-0 flex-col">
                            <span class="truncate text-[13px] font-semibold {{ $task->status === TaskStatus::Cancelled ? 'text-gray-500 line-through' : '' }}">{{ $task->title }}</span>
                            <span class="truncate text-xs text-gray-500">{{ $task->assignee?->full_name }} · {{ $short($task->start_date) }} → {{ $short($task->due_date) }}</span>
                        </div>
                        <div class="relative h-7">
                            <div aria-hidden="true" class="absolute inset-0 grid" style="{{ $dayCols }}">
                                @foreach ($timeline['days'] as $day)
                                    <span class="{{ $day['off'] ? 'bg-gray-100' : '' }}"></span>
                                @endforeach
                            </div>
                            @if ($timeline['today_pct'] !== null)
                                <div aria-hidden="true" class="absolute inset-y-0 w-0.5 bg-[#DC2626]" style="left: {{ $timeline['today_pct'] }}%"></div>
                            @endif
                            <div role="img" aria-label="{{ __('board.bar_aria', ['title' => $task->title, 'from' => $fmt($task->start_date), 'to' => $fmt($task->due_date), 'pct' => $task->progress_pct, 'status' => $task->status->label()]) }}"
                                 class="absolute top-1 bottom-1 overflow-hidden rounded-[6px] {{ $t['track'] }}" style="left: {{ $pos['left'] }}%; width: {{ $pos['width'] }}%">
                                <div class="h-full {{ $t['fill'] }}" style="width: {{ $task->progress_pct }}%"></div>
                                <span class="absolute inset-y-0 left-1.5 flex items-center text-[11px] font-bold {{ $task->progress_pct >= 25 ? 'text-white' : 'text-gray-800' }}">{{ $task->progress_pct }}%</span>
                            </div>
                        </div>
                        <span class="text-xs {{ $dueTone[$due['tone']] }}">{{ $due['text'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Bảng cột theo trạng thái --}}
    <section aria-label="{{ __('board.list') }}" class="{{ $section }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold">{{ __('board.list') }}</h2>
            <div role="group" aria-label="{{ __('board.filter_priority') }}" class="flex flex-wrap gap-1.5">
                @foreach (['' => __('board.all')] + collect(TaskPriority::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])->all() as $value => $label)
                    <button type="button" wire:click="filterPriority('{{ $value }}')" aria-pressed="{{ $priority === $value ? 'true' : 'false' }}"
                            class="h-8 cursor-pointer rounded-full border px-3 text-[13px] font-semibold {{ $priority === $value ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        @if ($notice !== '')
            <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-sm text-[#14532D]">{{ $notice }}</p>
        @endif

        <div class="grid grid-cols-[repeat(5,minmax(0,1fr))] items-start gap-3">
            @foreach (\App\Livewire\Processes\Board::COLUMNS as $status)
                @php $items = $visible->where('status', $status); @endphp
                <section aria-label="{{ $status->label() }}" class="flex min-w-0 flex-col gap-2 rounded-[12px] bg-gray-50 p-2.5">
                    <div class="flex items-start gap-1.5 px-0.5">
                        <span aria-hidden="true" class="mt-1 size-2.5 shrink-0 rounded-full {{ $tone[$status->value]['dot'] }}"></span>
                        <h3 class="min-w-0 text-[13px] leading-snug font-bold">{{ $status->label() }}</h3>
                        <span class="ml-auto rounded-full bg-white px-2 text-xs font-semibold text-gray-600">{{ $items->count() }}</span>
                    </div>
                    @forelse ($items as $task)
                        @include('livewire.processes.partials.task-card', ['task' => $task, 'due' => $this->dueInfo($task)])
                    @empty
                        <p class="px-0.5 py-2 text-xs text-gray-500">{{ __('board.column_empty') }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>

        @php $cancelled = $visible->where('status', TaskStatus::Cancelled); @endphp
        @if ($cancelled->isNotEmpty())
            <details class="rounded-[12px] border border-gray-200 bg-gray-50 p-3">
                <summary class="cursor-pointer text-sm font-semibold text-gray-700">{{ __('board.cancelled_group', ['count' => $cancelled->count()]) }}</summary>
                <div class="mt-3 grid grid-cols-[repeat(4,minmax(0,1fr))] gap-3">
                    @foreach ($cancelled as $task)
                        @include('livewire.processes.partials.task-card', ['task' => $task, 'due' => $this->dueInfo($task)])
                    @endforeach
                </div>
            </details>
        @endif

        @if ($canManage && $formMode === null)
            <button type="button" wire:click="openAdd" class="{{ $button }} w-fit bg-primary text-white hover:bg-[#1D4ED8]">+ {{ __('board.form.add') }}</button>
        @endif

        {{-- Biểu mẫu thêm / sửa việc: nằm dưới danh sách; hiện ra (hoặc đổi việc đang sửa) thì tự cuộn tới --}}
        @if ($canManage && $formMode !== null)
            @php $editing = $formMode === 'edit' ? $this->tasks->firstWhere('id', $editingId) : null; @endphp
            <div wire:key="form-viec-{{ $formMode }}-{{ $editingId ?? 'moi' }}" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })" class="flex scroll-mt-4 flex-col gap-4">
            <form wire:submit="saveTask" class="flex flex-col gap-4 rounded-[12px] border border-primary/40 bg-[#F8FAFF] p-4" novalidate>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="text-base font-bold">{{ $editing ? __('board.form.edit_title') : __('board.form.add_title') }}</h3>
                    @if ($editing)
                        <span class="text-[13px] text-gray-600">
                            {{ __('board.form.current_progress') }} <b class="text-gray-900">{{ $editing->progress_pct }}%</b> · {{ $editing->status->label() }}
                            <span class="text-gray-500">({{ __('board.form.progress_by_assignee') }})</span>
                        </span>
                    @endif
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="f-ten" class="{{ $label }}">{{ __('board.form.title_field') }} <span class="text-[#B91C1C]">*</span></label>
                    <input id="f-ten" type="text" maxlength="255" wire:model="fTitle" placeholder="{{ __('board.form.title_placeholder') }}"
                           @error('fTitle') aria-invalid="true" aria-describedby="f-ten-loi" @enderror class="{{ $input }} @error('fTitle') border-[#DC2626] @enderror">
                    @error('fTitle') <span id="f-ten-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,1.3fr)_minmax(0,1.3fr)_minmax(0,1.4fr)] gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="f-giao" class="{{ $label }}">{{ __('board.form.assignee') }} <span class="text-[#B91C1C]">*</span></label>
                        <select id="f-giao" wire:model="fAssignee" @error('fAssignee') aria-invalid="true" aria-describedby="f-giao-loi" @enderror class="{{ $input }} @error('fAssignee') border-[#DC2626] @enderror">
                            <option value="">{{ __('board.form.choose_assignee') }}</option>
                            @foreach ($this->assignees as $user)
                                <option value="{{ $user->id }}">{{ $user->full_name }}</option>
                            @endforeach
                        </select>
                        @error('fAssignee') <span id="f-giao-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="f-bd" class="{{ $label }}">{{ __('board.form.start') }} <span class="text-[#B91C1C]">*</span></label>
                        <x-date-input id="f-bd" wire:model.live="fStart" :aria-invalid="$errors->has('fStart') ? 'true' : null" :class="$input.($errors->has('fStart') ? ' border-[#DC2626]' : '')" />
                        @error('fStart') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="f-han" class="{{ $label }}">{{ __('board.form.due') }} <span class="text-[#B91C1C]">*</span></label>
                        <x-date-input id="f-han" wire:model.live="fDue" :aria-invalid="$errors->has('fDue') ? 'true' : null" :class="$input.($errors->has('fDue') ? ' border-[#DC2626]' : '')" />
                        @error('fDue') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="f-uu-tien" class="{{ $label }}">{{ __('board.form.priority') }}</label>
                        <select id="f-uu-tien" wire:model="fPriority" class="{{ $input }}">
                            @foreach (TaskPriority::cases() as $case)
                                <option value="{{ $case->value }}">{{ $case->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if ($fDue !== '' && $fDue > $process->planned_end_date->toDateString())
                    <span class="text-[13px] font-semibold text-[#B91C1C]">{{ __('board.form.due_after_end', ['date' => $fmt($process->planned_end_date), 'code' => $process->code]) }}</span>
                @endif

                <div class="grid grid-cols-[minmax(0,3fr)_minmax(0,2fr)] gap-3">
                    <div class="flex flex-col gap-1.5">
                        <label for="f-yeu-cau" class="{{ $label }}">{{ __('board.form.requirement') }}</label>
                        <select id="f-yeu-cau" wire:model="fRequirement" class="{{ $input }}">
                            <option value="">{{ __('board.form.no_requirement') }}</option>
                            @foreach ($process->requirements as $req)
                                <option value="{{ $req->id }}">{{ $req->label() }} · {{ $req->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="f-trong-so" class="{{ $label }}">{{ __('board.form.weight') }}</label>
                        <input id="f-trong-so" type="text" inputmode="decimal" maxlength="7" wire:model="fWeight"
                               placeholder="{{ $this->autoWeight ? __('board.form.weight_auto', ['days' => $this->autoWeight]) : '' }}"
                               @error('fWeight') aria-invalid="true" @enderror class="{{ $input }} @error('fWeight') border-[#DC2626] @enderror">
                        <span class="text-xs text-gray-600">{{ __('board.form.weight_hint', ['days' => $this->autoWeight ?? '—']) }}</span>
                        @error('fWeight') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="f-mo-ta" class="{{ $label }}">{{ __('board.form.description') }}</label>
                    <textarea id="f-mo-ta" rows="3" wire:model="fDescription" placeholder="{{ __('board.form.description_placeholder') }}"
                              class="w-full rounded-[10px] border border-gray-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none"></textarea>
                </div>
                @unless ($editing)
                    <p class="text-xs text-gray-500">{{ __('document.attach_after_save') }}</p>
                @endunless

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($editing)
                        <button type="button" wire:click="deleteTask"
                                class="{{ $button }} border {{ $confirmDelete ? 'border-[#DC2626] bg-[#DC2626] text-white' : 'border-[#FCA5A5] bg-white text-[#B91C1C] hover:bg-[#FEF2F2]' }}">
                            {{ $confirmDelete ? __('board.form.delete_confirm') : __('board.form.delete') }}
                        </button>
                    @endif
                    <span class="flex-1"></span>
                    <button type="button" wire:click="closeForm" class="{{ $button }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('process.open.cancel') }}</button>
                    <button type="submit" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8]">{{ $editing ? __('board.form.save') : __('board.form.add') }}</button>
                </div>
            </form>
            @if ($editing)
                {{-- Tài liệu đính kèm của việc (F-DOC-01): khối riêng, không lồng trong biểu mẫu sửa việc --}}
                <div class="rounded-[12px] border border-primary/40 bg-white p-4">
                    <livewire:documents.attachments :process-id="$process->id" :task-id="$editing->id" :key="'att-board-'.$editing->id" />
                </div>
                <div class="rounded-[12px] border border-gray-200 bg-white p-4">
                    @include('livewire.questions.task-block', ['task' => $editing])
                </div>
            @endif
            </div>
        @endif
    </section>
</div>

{{--
    F-TSK-02 Việc của tôi (component App\Livewire\Tasks\MyTasks).
    Theo bản thiết kế "5. Việc của tôi": dải tóm tắt, danh sách việc chia nhóm bên trái, khung cập nhật bên phải.
    Ô Ngày làm / Số giờ (F-TSK-03) theo thiết kế: dưới ô ghi chú, kèm dòng giải thích cách tính; danh sách "Giờ đã nhập".
    Trong thiết kế 100% là "Hoàn thành"; theo đặc tả, 100% là "Đã làm, chờ kiểm tra" để trưởng nhóm xác nhận.
--}}
@use('App\Actions\Tasks\UpdateTaskProgress')
@use('App\Models\CompanySetting')
@php
    $groups = $this->groups;
    $total = $this->tasks->count();
    $current = $this->current;
    $tz = CompanySetting::timezone();
    $fmt = fn ($d) => $d?->format('d/m/Y') ?? '—';
    $section = 'flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5';
    $button = 'inline-flex h-10 cursor-pointer items-center justify-center rounded-[10px] px-4 text-sm font-bold';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';

    $badge = [
        'todo' => 'bg-[#FEF3C7] text-[#78350F]',
        'doing' => 'bg-[#DBEAFE] text-[#1E3A8A]',
        'review' => 'bg-[#EDE9FE] text-[#4C1D95]',
        'rework' => 'bg-[#FFEDD5] text-[#9A3412]',
        'done' => 'bg-[#DCFCE7] text-[#14532D]',
        'cancelled' => 'bg-gray-100 text-gray-700',
    ];
    $fill = [
        'todo' => 'bg-[#B45309]', 'doing' => 'bg-[#2563EB]', 'review' => 'bg-[#7C3AED]',
        'rework' => 'bg-[#EA580C]', 'done' => 'bg-[#15803D]', 'cancelled' => 'bg-gray-400',
    ];
    $groupTone = [
        'rework' => 'text-[#9A3412]', 'overdue' => 'text-[#B91C1C]', 'soon' => 'text-[#92400E]',
        'doing' => 'text-[#1E3A8A]', 'todo' => 'text-gray-800', 'review' => 'text-[#4C1D95]', 'done' => 'text-[#14532D]',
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
@endphp

<div class="flex flex-col gap-5">
    <header class="flex flex-col gap-1.5">
        <p class="text-sm text-gray-600">{{ __('my_tasks.today', ['date' => $fmt($this->today)]) }}</p>
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('nav.my_tasks') }}</h1>
        <p class="text-sm text-gray-600">{{ __('my_tasks.subtitle', ['name' => auth()->user()->full_name]) }}</p>
    </header>

    {{-- Dải tóm tắt --}}
    <section aria-label="{{ __('board.summary') }}" class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-[14px] border border-gray-200 bg-white px-5 py-3">
        <b class="text-sm">{{ __('my_tasks.count', ['count' => $total]) }}</b>
        @foreach ($groups as $key => $items)
            @if ($items->isNotEmpty())
                <span class="text-[13px] text-gray-600">{{ __('my_tasks.groups.'.$key) }} <b class="{{ $groupTone[$key] }}">{{ $items->count() }}</b></span>
            @endif
        @endforeach
    </section>

    <div class="grid grid-cols-[minmax(0,5fr)_minmax(0,7fr)] items-start gap-5">
        {{-- Cột trái: danh sách việc chia nhóm --}}
        <nav aria-label="{{ __('my_tasks.list_label') }}" class="flex min-w-0 flex-col gap-5">
            @if ($total === 0)
                <p class="rounded-[14px] border border-dashed border-gray-300 bg-white px-5 py-10 text-center text-sm text-gray-600">{{ __('my_tasks.empty') }}</p>
            @endif
            @foreach ($groups as $key => $items)
                @continue($items->isEmpty())
                <section wire:key="group-{{ $key }}" class="flex flex-col gap-2">
                    <h2 class="text-sm font-bold {{ $groupTone[$key] }}">{{ __('my_tasks.groups.'.$key) }} ({{ $items->count() }})</h2>
                    <ul class="flex flex-col gap-2">
                        @foreach ($items as $task)
                            @php
                                $due = $this->dueInfo($task);
                                $active = $current?->id === $task->id;
                            @endphp
                            <li wire:key="task-{{ $task->id }}">
                                <button type="button" wire:click="select({{ $task->id }})" aria-label="{{ __('my_tasks.select_aria', ['title' => $task->title]) }}"
                                        @if ($active) aria-current="true" @endif
                                        class="flex w-full cursor-pointer flex-col gap-2 rounded-[12px] border bg-white p-3 text-left hover:border-gray-400 {{ $active ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-200' }} {{ $due['tone'] === 'late' ? 'border-l-4 border-l-[#DC2626]' : '' }}">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px]">
                                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $priorityBadge[$task->priority->value] }}">{{ $task->priority->label() }}</span>
                                        <span class="min-w-0 flex-1 truncate text-gray-600">{{ $task->process->project->name }} · {{ $task->process->code }}</span>
                                        <span class="{{ $dueTone[$due['tone']] }}">{{ $due['text'] }}</span>
                                    </span>
                                    <span class="text-sm leading-snug font-semibold break-words text-gray-900">{{ $task->title }}</span>
                                    <span class="flex items-center gap-2">
                                        <span aria-hidden="true" class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-gray-100">
                                            <span class="block h-full {{ $fill[$task->status->value] }}" style="width: {{ $task->progress_pct }}%"></span>
                                        </span>
                                        <b class="text-xs">{{ $task->progress_pct }}%</b>
                                        @if ($task->needs_help)
                                            <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 text-[11px] font-semibold text-[#991B1B]">{{ __('my_tasks.needs_help') }}</span>
                                        @endif
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </nav>

        {{-- Cột phải: khung cập nhật của việc đang chọn --}}
        <div class="min-w-0">
            @if (! $current)
                <p class="rounded-[14px] border border-gray-200 bg-white px-5 py-10 text-center text-sm text-gray-600">{{ __('my_tasks.pick') }}</p>
            @else
                @php
                    $process = $current->process;
                    $status = $current->status->value;
                    $due = $this->dueInfo($current);
                    $locked = $process->isLocked();
                    $editable = ! $locked && UpdateTaskProgress::canUpdate($current);
                    $lead = $process->lead->full_name;
                @endphp
                <article wire:key="panel-{{ $current->id }}" class="{{ $section }}">
                    <div class="flex flex-col gap-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $badge[$status] }}">{{ $current->status->label() }}</span>
                            <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $priorityBadge[$current->priority->value] }}">{{ $current->priority->label() }}</span>
                        </div>
                        <h2 class="text-xl font-bold break-words">{{ $current->title }}</h2>
                        <p class="text-[13px] text-gray-600">
                            {{ __('my_tasks.meta', ['project' => $process->project->name, 'process' => $process->code, 'lead' => $lead]) }}
                            · {{ __('my_tasks.due_full', ['date' => $fmt($current->due_date)]) }}
                            <span class="{{ $dueTone[$due['tone']] }}">({{ $due['text'] }})</span>
                        </p>
                        @if ($current->requirement)
                            <p class="text-[13px] text-gray-600">{{ __('my_tasks.requirement') }}: {{ $current->requirement->label() }} · {{ $current->requirement->title }}</p>
                        @endif
                        @can('task.view')
                            <a href="{{ route('processes.board', ['project' => $process->project, 'process' => $process->code]) }}" class="text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('my_tasks.open_board') }} →</a>
                        @endcan
                    </div>

                    @if (filled($current->description))
                        <div class="rounded-[10px] bg-gray-50 px-4 py-3 text-sm whitespace-pre-line text-gray-800">{{ $current->description }}</div>
                    @endif

                    @if ($this->reworkReason)
                        <div class="rounded-[10px] border border-[#FED7AA] bg-[#FFF7ED] px-4 py-3 text-sm text-[#7C2D12]">
                            <b>{{ __('my_tasks.rework_reason') }}:</b> <span class="whitespace-pre-line">{{ $this->reworkReason }}</span>
                        </div>
                    @endif

                    @if ($notice)
                        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-semibold text-[#14532D]">{{ $notice }}</p>
                    @endif

                    @if ($locked)
                        <p class="rounded-[10px] border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">{{ __('my_tasks.locked', ['code' => $process->code]) }}</p>
                    @elseif (! $editable)
                        <p class="rounded-[10px] border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">{{ __('my_tasks.readonly.'.$status, ['lead' => $lead]) }}</p>
                        @if ($this->canLogTime())
                            {{-- Việc chờ kiểm tra / hoàn thành: vẫn nhập giờ được, không sửa % (F-TSK-03) --}}
                            <form wire:submit="save" class="flex flex-col gap-4 rounded-[12px] bg-[#F8FAFC] p-4">
                                <div class="flex flex-col gap-1">
                                    <h3 class="text-base font-bold">{{ __('time.hours_only_title') }}</h3>
                                    <p class="text-[13px] text-gray-600">{{ __('time.hours_only_hint') }}</p>
                                </div>
                                @include('livewire.tasks.partials.hours-input', ['optional' => false])
                                <div class="flex flex-col gap-1.5">
                                    <label for="ghi-chu-gio" class="text-[13px] font-semibold text-gray-700">{{ __('time.hours_note') }}</label>
                                    <textarea id="ghi-chu-gio" rows="2" wire:model="note" placeholder="{{ __('time.hours_note_placeholder') }}"
                                              class="w-full rounded-[10px] border border-gray-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none"></textarea>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8]">{{ __('time.save_hours') }}</button>
                                </div>
                            </form>
                        @endif
                    @else
                        {{-- Khung cập nhật tiến độ: % là bản nháp phía trình duyệt, chỉ gửi khi bấm Lưu --}}
                        <form wire:submit="save" x-data="{ pct: $wire.entangle('pct'), before: {{ (int) $current->progress_pct }} }"
                              class="flex flex-col gap-4 rounded-[12px] bg-[#F8FAFC] p-4">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <h3 class="text-base font-bold">{{ __('my_tasks.update') }}</h3>
                                <span class="text-[13px] text-gray-600">{{ __('my_tasks.current_to_new', ['from' => $current->progress_pct]) }}
                                    <b class="text-2xl text-gray-900" x-text="pct + '%'">{{ $pct }}%</b></span>
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="tien-do" class="sr-only">{{ __('my_tasks.pct_label') }}</label>
                                <input id="tien-do" type="range" min="0" max="100" step="{{ UpdateTaskProgress::STEP }}" x-model.number="pct"
                                       class="w-full cursor-pointer accent-primary" @error('pct') aria-invalid="true" aria-describedby="tien-do-loi" @enderror>
                                <div role="group" aria-label="{{ __('my_tasks.quick') }}" class="flex flex-wrap gap-2">
                                    @foreach ([0, 25, 50, 75, 100] as $q)
                                        <button type="button" x-on:click="pct = {{ $q }}"
                                                class="h-8 min-w-12 cursor-pointer rounded-[8px] border px-2 text-xs font-semibold"
                                                x-bind:class="pct === {{ $q }} ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-800 hover:bg-gray-50'">{{ $q }}%</button>
                                    @endforeach
                                </div>
                                @error('pct') <span id="tien-do-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="ghi-chu" class="text-[13px] font-semibold text-gray-700">{{ __('my_tasks.note') }} <span class="font-normal text-gray-500">{{ __('my_tasks.note_hint') }}</span></label>
                                <textarea id="ghi-chu" rows="3" wire:model="note" placeholder="{{ __('my_tasks.note_placeholder') }}"
                                          @error('note') aria-invalid="true" aria-describedby="ghi-chu-loi" @enderror
                                          class="w-full rounded-[10px] border border-gray-300 bg-white px-3 py-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none @error('note') border-[#DC2626] @enderror"></textarea>
                                <span x-show="pct < before" x-cloak class="text-[13px] font-semibold text-[#92400E]">{{ __('my_tasks.note_required_hint') }}</span>
                                @error('note') <span id="ghi-chu-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>

                            {{-- F-TSK-03 Số giờ đã làm: không bắt buộc, gửi cùng nút Lưu --}}
                            @if ($this->canLogTime())
                                @include('livewire.tasks.partials.hours-input', ['optional' => true])
                            @endif

                            @if ($status === 'rework')
                                <p class="text-[13px] text-[#7C2D12]">{{ __('my_tasks.rework_hint') }}</p>
                            @endif
                            <p class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3 py-2 text-[13px] text-[#14532D]">{{ __('my_tasks.submit_hint', ['lead' => $lead]) }}</p>

                            {{-- Báo hoàn thành thì cờ vướng mắc tự tắt, nên ẩn ô này ở 100% --}}
                            <label x-show="pct < 100" class="flex cursor-pointer items-center gap-2.5 text-sm text-gray-800">
                                <input type="checkbox" wire:model="needsHelp" class="size-4 cursor-pointer accent-primary">
                                {{ __('my_tasks.needs_help_label') }}
                            </label>

                            <div class="flex justify-end">
                                <button type="submit" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8]"
                                        x-text="pct === 100 ? @js(__('my_tasks.submit')) : @js(__('my_tasks.save'))">{{ __('my_tasks.save') }}</button>
                            </div>
                        </form>
                    @endif

                    {{-- Giờ đã nhập (F-TSK-03) --}}
                    @include('livewire.tasks.partials.time-entries')

                    {{-- Tài liệu của việc (F-DOC-01) --}}
                    <livewire:documents.attachments :process-id="$process->id" :task-id="$current->id" :key="'att-task-'.$current->id" />

                    {{-- Hỏi & đáp của việc (F-QA-01) --}}
                    @include('livewire.questions.task-block', ['task' => $current])

                    {{-- Nhật ký cập nhật (chỉ thêm) --}}
                    <section class="flex flex-col gap-2">
                        <h3 class="text-base font-bold">{{ __('my_tasks.logs') }}</h3>
                        @forelse ($this->logs as $log)
                            <div wire:key="log-{{ $log->id }}" class="flex flex-col gap-1 border-b border-gray-100 pb-2 text-[13px] last:border-0">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="text-gray-500">{{ $log->created_at->timezone($tz)->format('d/m/Y H:i') }}</span>
                                    <b>{{ $log->user?->full_name }}</b>
                                    <span class="text-gray-700">{{ $log->action->label() }}</span>
                                    <b>{{ $log->pct_before }}% → {{ $log->pct_after }}%</b>
                                    @if ($log->status_before !== $log->status_after)
                                        <span class="text-gray-600">· {{ $log->status_before?->label() }} → {{ $log->status_after?->label() }}</span>
                                    @endif
                                    @if ($log->needs_help)
                                        <span class="rounded-full bg-[#FEE2E2] px-2 py-0.5 text-[11px] font-semibold text-[#991B1B]">{{ __('my_tasks.log_help') }}</span>
                                    @endif
                                </div>
                                @if ($log->note)
                                    <p class="whitespace-pre-line text-gray-800">{{ $log->note }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-[13px] text-gray-600">{{ __('my_tasks.logs_empty') }}</p>
                        @endforelse
                    </section>
                </article>
            @endif
        </div>
    </div>
</div>

{{--
    F-PRJ-04 Đóng quá trình và nghiệm thu (component App\Livewire\Processes\Close).
    Theo bản thiết kế "Đóng quá trình và nghiệm thu"; khác bản thiết kế (theo đặc tả, database.md mục 4):
    không có "Danh sách thay đổi", không chọn tài liệu gom, không có lựa chọn xử lý việc / câu hỏi chưa xong (chỉ là ghi chú);
    điều kiện duy nhất để đóng là không còn giờ chờ duyệt.
--}}
@use('App\Enums\AcceptanceResult')
@php
    $project = $this->project;
    $process = $this->process;
    $acceptance = $process->acceptance;
    $locked = $process->isLocked();
    $pending = $this->pendingHours;
    $counts = $this->taskCounts;
    $label = 'text-[13px] font-semibold text-gray-700';
    $input = 'h-11 w-full rounded-[10px] border border-gray-300 bg-white px-3.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $section = 'flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-[22px]';
    $button = 'inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-[10px] px-[18px] text-sm font-bold';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';
    $choice = fn (bool $on) => 'flex min-h-11 cursor-pointer items-center gap-2 rounded-[10px] border px-3.5 text-sm font-semibold '
        .($on ? 'border-primary bg-[#EFF6FF] text-[#1E3A8A]' : 'border-gray-300 bg-white text-gray-900 hover:bg-gray-50');
    $existingMinutes = ! $removeMinutes && $minutes === null ? $acceptance?->minutes : null;
@endphp

<div class="flex flex-col gap-5">
    <nav aria-label="{{ __('history.breadcrumb') }}" class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
        <a href="{{ route('projects.show', ['project' => $project, 'v' => $process->code]) }}" class="hover:underline">{{ $project->name }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('processes.board', [$project, $process]) }}" class="hover:underline">{{ $process->code }} · {{ $process->name }}</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-gray-900">{{ __('acceptance.breadcrumb_current') }}</span>
    </nav>

    <header class="flex flex-col gap-1.5">
        <h1 class="text-[28px] font-bold tracking-[-0.02em]">{{ __('acceptance.heading', ['code' => $process->code, 'name' => $process->name]) }}</h1>
        <p class="text-sm text-gray-600">{{ __('acceptance.subtitle', [
            'project' => $project->name,
            'from' => $process->start_date->localDate(),
            'to' => ($process->actual_end_date ?? $process->planned_end_date)->localDate(),
            'lead' => $process->lead->full_name,
        ]) }}</p>
    </header>

    @if ($locked)
        {{-- Đã đóng (vừa đóng ở đây, hoặc mở lại trang của quá trình đã đóng) --}}
        <section aria-live="polite" class="flex flex-col items-start gap-3.5 rounded-[16px] border border-[#BBF7D0] bg-white p-8">
            <span aria-hidden="true" class="flex size-12 items-center justify-center rounded-full bg-[#DCFCE7]">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
            </span>
            <h2 class="text-[22px] font-bold">{{ $justClosed ? __('acceptance.closed_title', ['code' => $process->code]) : __('acceptance.already_closed', ['code' => $process->code, 'date' => $acceptance?->closed_at?->timezone(\App\Models\CompanySetting::timezone())->localDate() ?? '—']) }}</h2>
            <p class="text-sm leading-relaxed text-gray-700">
                {{ $acceptance?->result ? __('acceptance.closed_result', ['result' => $acceptance->result->label()]) : __('acceptance.closed_no_result') }}
            </p>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('projects.show', ['project' => $project, 'v' => $process->code]) }}" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8]">{{ __('acceptance.view_history') }}</a>
                @can('create', [\App\Models\Process::class, $project])
                    <a href="{{ route('processes.create', $project) }}" class="{{ $button }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('acceptance.open_next') }}</a>
                @endcan
            </div>
        </section>
    @else
        <form wire:submit="save" class="flex flex-col gap-4" novalidate>
            {{-- 1. Kiểm tra --}}
            <section class="{{ $section }}">
                <h2 class="text-[17px] font-bold">1. {{ __('acceptance.section_check') }}</h2>

                @if ($pending > 0)
                    <div role="alert" class="flex flex-wrap items-center gap-3 rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-3 text-sm text-[#7F1D1D]">
                        <span class="flex-[1_1_320px] font-semibold">{{ __('acceptance.pending_hours', ['count' => $pending]) }}</span>
                        @can('budget.view')
                            <a href="{{ route('costs') }}" class="font-semibold text-[#1D4ED8] hover:underline">{{ __('acceptance.review_hours') }}</a>
                        @endcan
                    </div>
                @else
                    <p class="flex items-center gap-3 rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm text-[#14532D]">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
                        {{ __('acceptance.hours_ok') }}
                    </p>
                @endif

                <p class="flex items-center gap-3 rounded-[10px] border border-gray-200 bg-gray-50 px-3.5 py-3 text-sm text-gray-800">
                    @if ($counts['total'] > 0)
                        <span><b>{{ __('acceptance.tasks_done', $counts) }}</b> {{ __('acceptance.tasks_done_suffix') }}</span>
                    @else
                        {{ __('acceptance.no_tasks') }}
                    @endif
                </p>

                @if ($this->openTasks->isNotEmpty() || $this->openQuestions->isNotEmpty())
                    <div class="flex flex-col gap-2.5 rounded-[10px] border border-[#FDE68A] bg-[#FFFBEB] p-3.5 text-sm text-[#78350F]">
                        @if ($this->openTasks->isNotEmpty())
                            <div class="flex flex-col gap-1">
                                <b>{{ __('acceptance.open_tasks', ['count' => $this->openTasks->count()]) }}:</b>
                                <ul class="list-disc pl-5">
                                    @foreach ($this->openTasks as $task)
                                        <li>{{ __('acceptance.task_line', ['title' => $task->title, 'assignee' => $task->assignee?->full_name ?? __('acceptance.unassigned'), 'pct' => $task->progress_pct]) }} · {{ $task->status->label() }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if ($this->openQuestions->isNotEmpty())
                            <div class="flex flex-col gap-1">
                                <span class="flex flex-wrap items-center gap-x-3">
                                    <b>{{ __('acceptance.open_questions', ['count' => $this->openQuestions->count()]) }}:</b>
                                    <a href="{{ route('projects.qa', $project) }}" class="font-semibold text-[#1D4ED8] hover:underline">{{ __('acceptance.answer_now') }}</a>
                                </span>
                                <ul class="list-disc pl-5">
                                    @foreach ($this->openQuestions as $q)
                                        <li>"{{ $q->title }}"</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <p class="text-[13px] text-[#92400E]">{{ __('acceptance.notes_only') }}</p>
                    </div>
                @endif
            </section>

            {{-- 2. Nghiệm thu (mọi ô không bắt buộc) --}}
            <section class="{{ $section }}">
                <div class="flex flex-col gap-1">
                    <h2 class="text-[17px] font-bold">2. {{ __('acceptance.section_acceptance') }}</h2>
                    <p class="text-[13px] text-gray-600">{{ __('acceptance.optional') }}</p>
                </div>

                <div class="flex flex-col gap-2">
                    <span class="{{ $label }}">{{ __('acceptance.minutes') }}</span>
                    @if ($minutes || $existingMinutes)
                        <div class="flex items-center gap-3 rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3 py-2.5">
                            <span aria-hidden="true" class="flex h-10 w-[34px] shrink-0 items-end justify-center rounded-[6px] border border-gray-200 bg-white pb-1.5 text-[10px] font-bold text-gray-700">
                                {{ strtoupper(pathinfo($minutes ? $minutes->getClientOriginalName() : $existingMinutes->original_name, PATHINFO_EXTENSION)) ?: '—' }}
                            </span>
                            <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $minutes ? $minutes->getClientOriginalName() : $existingMinutes->name }}</span>
                            <button type="button" wire:click="clearMinutes" aria-label="{{ __('acceptance.minutes_remove') }}" class="flex size-11 cursor-pointer items-center justify-center rounded-[8px] text-gray-600 hover:bg-white">
                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                            </button>
                        </div>
                    @else
                        <div class="flex flex-wrap items-center gap-3 rounded-[12px] border-2 border-dashed border-gray-300 bg-gray-50 p-4">
                            <span class="flex-[1_1_260px] text-sm text-gray-700">{{ __('acceptance.minutes_hint') }}</span>
                            <label class="inline-flex min-h-11 cursor-pointer items-center rounded-[8px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-900 hover:bg-gray-50">
                                {{ __('acceptance.minutes_choose') }}
                                <input id="bien-ban" type="file" wire:model="minutes" class="sr-only">
                            </label>
                            <span wire:loading wire:target="minutes" class="text-[13px] text-gray-600">{{ __('acceptance.minutes_uploading') }}</span>
                        </div>
                    @endif
                    @error('minutes') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-wrap gap-4">
                    <fieldset class="flex flex-[2_1_360px] flex-col gap-2">
                        <legend class="{{ $label }} mb-2">{{ __('acceptance.result_label') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (AcceptanceResult::cases() as $case)
                                <label class="{{ $choice($result === $case->value) }}">
                                    <input type="radio" name="ket-qua" value="{{ $case->value }}" wire:model.live="result" class="size-4 accent-primary">{{ $case->label() }}
                                </label>
                            @endforeach
                            <label class="{{ $choice($result === '') }}">
                                <input type="radio" name="ket-qua" value="" wire:model.live="result" class="size-4 accent-primary">{{ __('acceptance.result_none') }}
                            </label>
                        </div>
                        @error('result') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </fieldset>

                    <div class="flex flex-[1_1_260px] flex-col gap-2">
                        <span class="{{ $label }}">{{ __('acceptance.approver') }}</span>
                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('acceptance.approver') }}">
                            <label class="{{ $choice($approverMode === 'internal') }} min-h-9 text-[13px]">
                                <input type="radio" name="kieu-nguoi-duyet" value="internal" wire:model.live="approverMode" class="size-4 accent-primary">{{ __('acceptance.approver_internal') }}
                            </label>
                            <label class="{{ $choice($approverMode === 'external') }} min-h-9 text-[13px]">
                                <input type="radio" name="kieu-nguoi-duyet" value="external" wire:model.live="approverMode" class="size-4 accent-primary">{{ __('acceptance.approver_external') }}
                            </label>
                        </div>
                        @if ($approverMode === 'internal')
                            <select id="nguoi-duyet" wire:model="approverId" aria-label="{{ __('acceptance.approver_internal') }}" class="{{ $input }}">
                                <option value="">{{ __('acceptance.approver_choose') }}</option>
                                @foreach ($this->approvers as $user)
                                    <option value="{{ $user->id }}">{{ $user->full_name }}</option>
                                @endforeach
                            </select>
                            @error('approverId') <span class="{{ $error }}">{{ $message }}</span> @enderror
                        @else
                            <input id="nguoi-duyet-ngoai" type="text" wire:model="approverLabel" maxlength="100" aria-label="{{ __('acceptance.approver_external') }}"
                                   placeholder="{{ __('acceptance.approver_label_placeholder') }}" class="{{ $input }}">
                            @error('approverLabel') <span class="{{ $error }}">{{ $message }}</span> @enderror
                        @endif
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="ghi-chu-nt" class="{{ $label }}">{{ __('acceptance.note') }}</label>
                    <textarea id="ghi-chu-nt" rows="3" wire:model="note" maxlength="5000" placeholder="{{ __('acceptance.note_placeholder') }}"
                              class="w-full rounded-[10px] border border-gray-300 bg-white px-3.5 py-2.5 text-sm leading-normal focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none"></textarea>
                    @error('note') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
            </section>

            {{-- 3. Xác nhận và khóa --}}
            <section class="{{ $section }}">
                <h2 class="text-[17px] font-bold">3. {{ __('acceptance.section_confirm') }}</h2>
                <p class="rounded-[10px] bg-gray-100 px-3.5 py-3 text-[13px] leading-normal text-gray-700">{{ __('acceptance.lock_note', ['code' => $process->code]) }}</p>
                <label class="flex cursor-pointer items-start gap-2.5 text-sm">
                    <input type="checkbox" wire:model.live="confirmed" class="mt-0.5 size-[18px] accent-primary">
                    <span>{{ __('acceptance.confirm', ['code' => $process->code]) }}</span>
                </label>
                @error('confirmed') <span class="{{ $error }}">{{ $message }}</span> @enderror
                @error('close') <p role="alert" class="{{ $error }}">{{ $message }}</p> @enderror
                <div class="flex flex-wrap items-center justify-end gap-2.5">
                    @if ($pending > 0)
                        <span role="status" class="mr-auto text-[13px] font-semibold text-[#B91C1C]">{{ __('acceptance.blocked', ['count' => $pending]) }}</span>
                    @endif
                    <a href="{{ route('processes.board', [$project, $process]) }}" class="{{ $button }} font-semibold text-gray-700 hover:bg-gray-100">{{ __('acceptance.later') }}</a>
                    <button type="submit" @disabled($pending > 0 || ! $confirmed) wire:loading.attr="disabled"
                            class="{{ $button }} bg-primary px-[22px] text-white hover:bg-[#1D4ED8] disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-500">
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                        {{ __('acceptance.submit') }}
                    </button>
                </div>
            </section>
        </form>
    @endif
</div>

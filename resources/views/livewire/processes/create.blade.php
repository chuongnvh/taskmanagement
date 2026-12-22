{{--
    F-PRJ-03 Mở quá trình mới (component App\Livewire\Processes\Create). Chỉ Quản lý.
    Theo bản thiết kế "Form: Mở quá trình mới": biểu mẫu nhiều phần bên trái, cột xem trước bên phải.
    Khác bản thiết kế (theo đặc tả): yêu cầu có loại Thêm/Sửa/Bỏ và ghi chú; không bắt buộc có yêu cầu, việc;
    không có Lưu nháp, "Claude gợi ý chia việc", khung "Phân công"; tài liệu đầu vào và mang theo câu hỏi để giai đoạn 3.
--}}
@use('App\Enums\ChangeLevel')
@use('App\Enums\ProcessSource')
@use('App\Enums\ProcessType')
@use('App\Enums\RequirementKind')
@use('App\Enums\TaskPriority')
@use('Carbon\Carbon')
@php
    $project = $this->project;
    $previous = $this->previous;
    $label = 'text-[13px] font-semibold text-gray-700';
    $input = 'h-11 w-full rounded-[10px] border border-gray-300 bg-white px-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $small = 'h-10 w-full min-w-0 rounded-[8px] border border-gray-300 bg-white px-2.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $textarea = 'w-full rounded-[10px] border border-gray-300 bg-white px-3.5 py-2.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';
    $hint = 'text-[13px] text-gray-600';
    $section = 'flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5';
    $button = 'inline-flex h-11 cursor-pointer items-center justify-center rounded-[10px] px-[18px] text-sm font-bold';
    $fmt = fn ($d) => $d ? Carbon::parse($d)->localDate() : '—';

    $taskTotal = collect($requirements)->sum(fn ($r) => count($r['tasks'] ?? []));
    $carryCount = collect($carry)->filter(fn ($r) => ! empty($r['on']))->count();
    $lead = $leadId !== '' ? $this->leadCandidates->firstWhere('id', (int) $leadId) : null;
    $leadIsMember = $lead && \App\Actions\Processes\OpenProcess::assignableIds($project)->contains($lead->id);
    $typeShown = $type === 'other' && trim($typeOther) !== '' ? trim($typeOther) : (ProcessType::tryFrom($type)?->label() ?? '');
    $codeShown = $code !== '' ? $code : '—';
    $needsParallelReason = $previous && ! $previous->isLocked();
@endphp

<div class="flex flex-col gap-5">
    <nav aria-label="{{ __('history.breadcrumb') }}" class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
        <a href="{{ route('projects.show', $project) }}" class="hover:underline">{{ $project->name }}</a>
        <span aria-hidden="true">/</span>
        <span>{{ $title }}</span>
    </nav>

    <header class="flex flex-col gap-1">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('process.open.heading', ['project' => $project->name]) }}</h1>
        <p class="max-w-[720px] text-sm text-gray-600">{{ __('process.open.intro') }}</p>
    </header>

    <form wire:submit="save" class="flex flex-wrap items-start gap-5" novalidate>
        <div class="flex min-w-0 flex-[2_1_640px] flex-col gap-5">
            {{-- 1. Thông tin chung --}}
            <section class="{{ $section }}">
                <h2 class="text-lg font-bold">1. {{ __('process.open.section_info') }}</h2>

                <div class="flex flex-col gap-1.5">
                    <span class="{{ $label }}">{{ __('process.open.project') }}</span>
                    <p class="flex items-center gap-2 text-[15px] font-semibold">
                        <span aria-hidden="true" class="size-3 shrink-0 rounded-[3px]" style="background: {{ $project->color }}"></span>{{ $project->name }}
                    </p>
                    @if ($previous)
                        <span class="{{ $hint }}">
                            {{ __('process.open.previous') }}: <b class="text-gray-900">{{ $previous->code }} · {{ $previous->name }}</b>
                            — {{ $previous->status->label() }} ({{ __('process.open.task_count', ['count' => $previous->tasks_count]) }})
                        </span>
                    @else
                        <span class="{{ $hint }}">{{ __('process.open.first') }}</span>
                    @endif
                </div>

                @if ($needsParallelReason)
                    <div class="flex flex-col gap-2 rounded-[10px] border border-[#FDE68A] bg-[#FFFBEB] px-3.5 py-3">
                        <p class="text-[13px] text-[#78350F]">{{ __('process.open.parallel_warning', ['code' => $previous->code]) }}</p>
                        <label for="qt-song-song" class="{{ $label }}">{{ __('process.open.parallel_reason') }} <span class="text-[#B91C1C]">*</span></label>
                        <textarea id="qt-song-song" rows="2" wire:model="parallelReason" placeholder="{{ __('process.open.parallel_placeholder') }}"
                                  @error('parallelReason') aria-invalid="true" aria-describedby="qt-song-song-loi" @enderror class="{{ $textarea }} @error('parallelReason') border-[#DC2626] @enderror"></textarea>
                        @error('parallelReason') <span id="qt-song-song-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="qt-loai" class="{{ $label }}">{{ __('process.open.type') }}</label>
                        <select id="qt-loai" wire:model.live="type" class="{{ $input }}">
                            @foreach (ProcessType::cases() as $case)
                                <option value="{{ $case->value }}">{{ $case === ProcessType::Other ? __('process.open.other_option') : $case->label() }}</option>
                            @endforeach
                        </select>
                        @if ($type === 'other')
                            <input type="text" maxlength="100" wire:model.live.debounce.400ms="typeOther" aria-label="{{ __('process.open.type_other') }}"
                                   placeholder="{{ __('process.open.type_other_placeholder') }}" class="{{ $input }} @error('typeOther') border-[#DC2626] @enderror">
                            @error('typeOther') <span class="{{ $error }}">{{ $message }}</span> @enderror
                        @endif
                        <span class="{{ $hint }}">{{ __('process.open.type_desc.'.$type) }}</span>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="qt-muc" class="{{ $label }}">{{ __('process.open.change_level') }}</label>
                        <select id="qt-muc" wire:model.live="changeLevel" class="{{ $input }}">
                            @foreach (ChangeLevel::cases() as $case)
                                <option value="{{ $case->value }}">{{ __('process.open.level_option.'.$case->value) }}</option>
                            @endforeach
                        </select>
                        @if ($changeLevel === 'other')
                            <input type="text" maxlength="100" wire:model="changeLevelOther" aria-label="{{ __('process.open.change_level_other') }}"
                                   placeholder="{{ __('process.open.change_level_other_placeholder') }}" class="{{ $input }} @error('changeLevelOther') border-[#DC2626] @enderror">
                            @error('changeLevelOther') <span class="{{ $error }}">{{ $message }}</span> @enderror
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,3fr)] gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="qt-ma" class="{{ $label }}">{{ __('process.open.code') }} <span class="text-[#B91C1C]">*</span></label>
                        <input id="qt-ma" type="text" maxlength="20" wire:model.live.debounce.400ms="code" placeholder="v1.0"
                               @error('code') aria-invalid="true" aria-describedby="qt-ma-loi" @enderror class="{{ $input }} @error('code') border-[#DC2626] @enderror">
                        @error('code') <span id="qt-ma-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="qt-ten" class="{{ $label }}">{{ __('process.open.name') }} <span class="text-[#B91C1C]">*</span></label>
                        <input id="qt-ten" type="text" maxlength="150" wire:model.live.debounce.400ms="name" placeholder="{{ __('process.open.name_placeholder') }}"
                               @error('name') aria-invalid="true" aria-describedby="qt-ten-loi" @enderror class="{{ $input }} @error('name') border-[#DC2626] @enderror">
                        @error('name') <span id="qt-ten-loi" class="{{ $error }}">{{ __('process.open.errors.name_required') }}</span> @enderror
                    </div>
                </div>
                <span class="{{ $hint }}">{{ __('process.open.code_hint') }}</span>
            </section>

            {{-- 2. Lý do và nguồn yêu cầu --}}
            <section class="{{ $section }}">
                <h2 class="text-lg font-bold">2. {{ __('process.open.section_reason') }}</h2>
                <div class="flex flex-col gap-1.5">
                    <label for="qt-nguon" class="{{ $label }}">{{ __('process.open.source') }}</label>
                    <select id="qt-nguon" wire:model.live="source" class="{{ $input }}">
                        @foreach (ProcessSource::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case === ProcessSource::Other ? __('process.open.other_option') : $case->label() }}</option>
                        @endforeach
                    </select>
                    @if ($source === 'other')
                        <input type="text" maxlength="100" wire:model="sourceOther" aria-label="{{ __('process.open.source_other') }}"
                               placeholder="{{ __('process.open.source_other_placeholder') }}" class="{{ $input }} @error('sourceOther') border-[#DC2626] @enderror">
                        @error('sourceOther') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    @endif
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="qt-lydo" class="{{ $label }}">{{ __('process.open.reason') }}</label>
                    <textarea id="qt-lydo" rows="3" wire:model="reason" placeholder="{{ __('process.open.reason_placeholder') }}" class="{{ $textarea }}"></textarea>
                    <span class="{{ $hint }}">{{ __('process.open.reason_hint') }}</span>
                </div>
            </section>

            {{-- 3. Thời gian và trưởng nhóm --}}
            <section class="{{ $section }}">
                <h2 class="text-lg font-bold">3. {{ __('process.open.section_time') }}</h2>
                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.4fr)] gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="qt-bd" class="{{ $label }}">{{ __('process.open.start_date') }} <span class="text-[#B91C1C]">*</span></label>
                        <x-date-input id="qt-bd" wire:model.live="startDate" :aria-invalid="$errors->has('startDate') ? 'true' : null" :class="$input.($errors->has('startDate') ? ' border-[#DC2626]' : '')" />
                        @error('startDate') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="qt-kt" class="{{ $label }}">{{ __('process.open.end_date') }} <span class="text-[#B91C1C]">*</span></label>
                        <x-date-input id="qt-kt" wire:model.live="endDate" :aria-invalid="$errors->has('endDate') ? 'true' : null" :class="$input.($errors->has('endDate') ? ' border-[#DC2626]' : '')" />
                        @error('endDate') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="qt-truong-nhom" class="{{ $label }}">{{ __('process.open.lead') }} <span class="text-[#B91C1C]">*</span></label>
                        <select id="qt-truong-nhom" wire:model.live="leadId" @error('leadId') aria-invalid="true" aria-describedby="qt-truong-nhom-loi" @enderror
                                class="{{ $input }} @error('leadId') border-[#DC2626] @enderror">
                            <option value="">— {{ __('process.open.choose_lead') }} —</option>
                            @foreach ($this->leadCandidates as $user)
                                <option value="{{ $user->id }}">{{ $user->full_name }} · {{ $user->roleCode()->label() }}</option>
                            @endforeach
                        </select>
                        @error('leadId') <span id="qt-truong-nhom-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                </div>
                <span class="{{ $hint }}">{{ __('process.open.lead_hint') }}</span>
            </section>

            {{-- 4. Yêu cầu và giao việc --}}
            <section class="{{ $section }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex min-w-0 flex-col gap-1">
                        <h2 class="text-lg font-bold">4. {{ __('process.open.section_requirements') }}</h2>
                        <p class="{{ $hint }}">{{ __('process.open.requirements_intro') }}</p>
                    </div>
                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">
                        {{ __('process.open.requirement_count', ['count' => count($requirements)]) }} · {{ __('process.open.task_count', ['count' => $taskTotal]) }}
                    </span>
                </div>

                @foreach ($requirements as $i => $req)
                    <div wire:key="req-{{ $i }}" class="flex flex-col gap-3 rounded-[12px] border border-gray-200 p-3.5">
                        <div class="grid grid-cols-[auto_minmax(0,1.2fr)_minmax(0,5fr)_auto] items-start gap-2.5">
                            <span class="mt-2.5 rounded-md bg-gray-900 px-2 py-0.5 text-xs font-bold text-white">Y{{ $i + 1 }}</span>
                            <select wire:model="requirements.{{ $i }}.kind" aria-label="{{ __('process.open.requirement_kind', ['code' => 'Y'.($i + 1)]) }}" class="{{ $small }}">
                                @foreach (RequirementKind::cases() as $case)
                                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                @endforeach
                            </select>
                            <div class="flex min-w-0 flex-col gap-1">
                                <input type="text" maxlength="255" wire:model="requirements.{{ $i }}.title" aria-label="{{ __('process.open.requirement_title_of', ['code' => 'Y'.($i + 1)]) }}"
                                       placeholder="{{ __('process.open.requirement_placeholder') }}" class="{{ $small }} @error('requirements.'.$i.'.title') border-[#DC2626] @enderror">
                                @error('requirements.'.$i.'.title') <span class="{{ $error }}">{{ __('process.open.errors.requirement_title', ['code' => 'Y'.($i + 1)]) }}</span> @enderror
                            </div>
                            <button type="button" wire:click="removeRequirement({{ $i }})" aria-label="{{ __('process.open.remove_requirement', ['code' => 'Y'.($i + 1)]) }}"
                                    class="flex size-10 cursor-pointer items-center justify-center rounded-[8px] text-gray-500 hover:bg-gray-100 hover:text-[#B91C1C]">✕</button>
                        </div>
                        <input type="text" maxlength="2000" wire:model="requirements.{{ $i }}.note" aria-label="{{ __('process.open.requirement_note_of', ['code' => 'Y'.($i + 1)]) }}"
                               placeholder="{{ __('process.open.requirement_note_placeholder') }}" class="{{ $small }}">

                        @if (! empty($req['tasks']))
                            <div class="flex flex-col gap-2">
                                <div aria-hidden="true" class="grid grid-cols-[minmax(0,4fr)_minmax(0,2fr)_minmax(0,1.6fr)_minmax(0,1.6fr)_40px] gap-2 text-xs font-semibold text-gray-500">
                                    <span>{{ __('process.open.task_title') }}</span><span>{{ __('process.open.task_assignee') }}</span>
                                    <span>{{ __('process.open.task_due') }}</span><span>{{ __('process.open.task_priority') }}</span><span></span>
                                </div>
                                @foreach ($req['tasks'] as $j => $task)
                                    @php
                                        $p = 'requirements.'.$i.'.tasks.'.$j;
                                        $late = $endDate && ($task['due'] ?? '') && $task['due'] > $endDate;
                                    @endphp
                                    <div wire:key="task-{{ $i }}-{{ $j }}" class="flex flex-col gap-1">
                                        <div class="grid grid-cols-[minmax(0,4fr)_minmax(0,2fr)_minmax(0,1.6fr)_minmax(0,1.6fr)_40px] items-center gap-2">
                                            <input type="text" maxlength="255" wire:model="{{ $p }}.title" aria-label="{{ __('process.open.task_title') }}"
                                                   placeholder="{{ __('process.open.task_title') }}" class="{{ $small }} @error($p.'.title') border-[#DC2626] @enderror">
                                            <select wire:model="{{ $p }}.assignee" aria-label="{{ __('process.open.task_assignee') }}" class="{{ $small }} @error($p.'.assignee') border-[#DC2626] @enderror">
                                                <option value="">{{ __('process.open.unassigned') }}</option>
                                                @foreach ($this->assignees as $user)
                                                    <option value="{{ $user->id }}">{{ $user->full_name }}</option>
                                                @endforeach
                                            </select>
                                            <x-date-input wire:model.live="{{ $p }}.due" :aria-label="__('process.open.task_due')" :class="$small.($errors->has($p.'.due') ? ' border-[#DC2626]' : '')" />
                                            <select wire:model="{{ $p }}.priority" aria-label="{{ __('process.open.task_priority') }}" class="{{ $small }}">
                                                @foreach (TaskPriority::cases() as $case)
                                                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" wire:click="removeTask({{ $i }}, {{ $j }})" aria-label="{{ __('process.open.remove_task') }}"
                                                    class="flex size-10 cursor-pointer items-center justify-center rounded-[8px] text-gray-500 hover:bg-gray-100 hover:text-[#B91C1C]">✕</button>
                                        </div>
                                        @foreach (['title', 'assignee', 'due'] as $f)
                                            @error($p.'.'.$f) <span class="{{ $error }}">{{ $message }}</span> @enderror
                                        @endforeach
                                        @if ($late)
                                            <span class="text-[13px] text-[#92400E]">{{ __('process.open.due_after_end') }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="{{ $hint }}">{{ __('process.open.no_tasks') }}</p>
                        @endif

                        <button type="button" wire:click="addTask({{ $i }})" class="w-fit cursor-pointer text-sm font-semibold text-[#1D4ED8] hover:underline">
                            + {{ __('process.open.add_task', ['code' => 'Y'.($i + 1)]) }}
                        </button>
                    </div>
                @endforeach

                <button type="button" wire:click="addRequirement"
                        class="{{ $button }} w-fit border border-dashed border-gray-400 bg-white text-gray-900 hover:bg-gray-50">
                    + {{ __('process.open.add_requirement') }}
                </button>
            </section>

            {{-- 5. Chuyển việc chưa xong từ quá trình trước --}}
            @if ($previous)
                <section class="{{ $section }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 flex-col gap-1">
                            <h2 class="text-lg font-bold">5. {{ __('process.open.section_carry', ['code' => $previous->code]) }}</h2>
                            <p class="{{ $hint }}">{{ __('process.open.carry_intro', ['code' => $previous->code]) }}</p>
                        </div>
                        @if ($this->unfinished->isNotEmpty())
                            <div class="flex gap-2">
                                <button type="button" wire:click="toggleCarryAll(true)" class="cursor-pointer text-sm font-semibold text-[#1D4ED8] hover:underline">{{ __('process.open.carry_all') }}</button>
                                <span aria-hidden="true" class="text-gray-300">|</span>
                                <button type="button" wire:click="toggleCarryAll(false)" class="cursor-pointer text-sm font-semibold text-[#1D4ED8] hover:underline">{{ __('process.open.carry_none') }}</button>
                            </div>
                        @endif
                    </div>

                    @if ($this->unfinished->isEmpty())
                        <p class="{{ $hint }}">{{ __('process.open.carry_empty', ['code' => $previous->code]) }}</p>
                    @else
                        <ul class="flex flex-col gap-2">
                            @foreach ($this->unfinished as $task)
                                @php $on = ! empty($carry[$task->id]['on']); @endphp
                                <li wire:key="carry-{{ $task->id }}" class="flex flex-col gap-1 rounded-[10px] border px-3 py-2.5 {{ $on ? 'border-primary bg-[#EFF6FF]' : 'border-gray-200' }}">
                                    <div class="grid grid-cols-[auto_minmax(0,5fr)_minmax(0,2fr)] items-center gap-3">
                                        <input id="carry-{{ $task->id }}" type="checkbox" wire:model.live="carry.{{ $task->id }}.on" class="size-[18px] accent-primary">
                                        <label for="carry-{{ $task->id }}" class="flex min-w-0 cursor-pointer flex-col">
                                            <span class="truncate text-sm font-semibold">{{ $task->title }}</span>
                                            <span class="truncate text-xs text-gray-500">
                                                {{ $task->assignee?->full_name }} · {{ $task->status->label() }} · {{ $task->progress_pct }}% · {{ __('process.open.old_due') }} {{ $fmt($task->due_date) }}
                                            </span>
                                        </label>
                                        <x-date-input wire:model="carry.{{ $task->id }}.due" :disabled="! $on"
                                               :aria-label="__('process.open.new_due_of', ['title' => $task->title])" :class="$small.' disabled:bg-gray-50 disabled:text-gray-400'.($errors->has('carry.'.$task->id.'.due') ? ' border-[#DC2626]' : '')" />
                                    </div>
                                    @error('carry.'.$task->id.'.due') <span class="{{ $error }}">{{ $message }}</span> @enderror
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @error('carry') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </section>
            @endif

            {{-- 6. Tài liệu đầu vào (không bắt buộc, F-DOC-01) --}}
            <section class="{{ $section }}">
                <div class="flex flex-col gap-1">
                    <h2 class="text-lg font-bold">{{ $previous ? 6 : 5 }}. {{ __('process.open.section_documents') }}</h2>
                    <p class="{{ $hint }}">{{ __('process.open.documents_intro') }}</p>
                </div>
                <div class="grid grid-cols-[minmax(0,3fr)_minmax(0,2fr)] items-start gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="tai-lieu-dau-vao" class="{{ $label }}">{{ __('process.open.documents_files') }}</label>
                        <input id="tai-lieu-dau-vao" type="file" multiple wire:model="inputFiles"
                               class="text-sm file:mr-3 file:h-10 file:cursor-pointer file:rounded-[8px] file:border file:border-gray-300 file:bg-white file:px-3 file:text-sm file:font-semibold">
                        <span class="{{ $hint }}">{{ __('document.file_hint') }}</span>
                        <span wire:loading wire:target="inputFiles" class="text-xs font-semibold text-primary">{{ __('document.uploading') }}</span>
                        @error('inputFiles') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="loai-tai-lieu-dau-vao" class="{{ $label }}">{{ __('document.kind_label') }}</label>
                        <select id="loai-tai-lieu-dau-vao" wire:model="inputKind" class="{{ $input }}">
                            @foreach (\App\Enums\DocumentKind::cases() as $k)
                                <option value="{{ $k->value }}">{{ $k->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if ($inputFiles)
                    <ul class="flex flex-col gap-1.5">
                        @foreach ($inputFiles as $i => $file)
                            <li wire:key="input-file-{{ $i }}-{{ $file->getFilename() }}" class="flex flex-col gap-0.5 rounded-[10px] border border-gray-200 px-3 py-2">
                                <div class="flex items-center gap-3">
                                    <span class="min-w-0 flex-1 truncate text-sm">{{ $file->getClientOriginalName() }}</span>
                                    <span class="text-xs text-gray-500">{{ number_format(max(1, $file->getSize() / 1024), 0, ',', '.') }} KB</span>
                                    <button type="button" wire:click="removeInputFile({{ $i }})" aria-label="{{ __('process.open.documents_remove', ['name' => $file->getClientOriginalName()]) }}"
                                            class="cursor-pointer text-sm font-semibold text-[#B91C1C] hover:underline">{{ __('process.open.remove') }}</button>
                                </div>
                                @error('inputFiles.'.$i) <span class="{{ $error }}">{{ $message }}</span> @enderror
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($errors->any())
                <div role="alert" class="flex flex-col gap-2 rounded-[12px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3">
                    <span class="text-sm font-bold text-[#7F1D1D]">{{ __('process.open.errors.title') }}</span>
                    <ul class="list-disc pl-5 text-[13px] text-[#7F1D1D]">
                        @foreach (array_unique($errors->all()) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-end gap-2.5">
                <a href="{{ route('projects.show', $project) }}" class="{{ $button }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('process.open.cancel') }}</a>
                <button type="submit" wire:loading.attr="disabled" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8] disabled:opacity-60">
                    {{ $taskTotal + $carryCount > 0 ? __('process.open.submit_with_tasks', ['code' => $codeShown]) : __('process.open.submit', ['code' => $codeShown]) }}
                </button>
            </div>
        </div>

        {{-- Cột xem trước --}}
        <aside aria-label="{{ __('process.open.preview') }}" class="flex min-w-0 flex-[1_1_300px] flex-col gap-4">
            <section class="{{ $section }}">
                <h2 class="text-[15px] font-bold">{{ __('process.open.timeline') }}</h2>
                <ol class="flex flex-col gap-3 border-l-2 border-gray-200 pl-4">
                    @if ($previous)
                        <li class="flex flex-col text-sm text-gray-600">
                            <span class="font-semibold">{{ $previous->code }}</span>
                            <span class="truncate">{{ $previous->name }}</span>
                        </li>
                    @endif
                    <li class="flex flex-col gap-0.5 text-sm">
                        <span class="flex flex-wrap items-center gap-1.5">
                            <b>{{ $codeShown }}</b>
                            @if ($typeShown !== '')
                                <span class="rounded-full border border-gray-400 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ $typeShown }}</span>
                            @endif
                            <span class="rounded-full bg-[#DBEAFE] px-2 py-0.5 text-xs font-semibold text-[#1E40AF]">{{ __('process.open.new_badge') }}</span>
                        </span>
                        <span class="truncate font-semibold">{{ trim($name) !== '' ? trim($name) : __('process.open.no_name') }}</span>
                        <span class="text-xs text-gray-500">
                            {{ $fmt($startDate) }} → {{ $fmt($endDate) }} · {{ $lead?->full_name ?? '—' }} · 0/{{ $taskTotal + $carryCount }} {{ __('process.open.tasks_word') }}
                        </span>
                    </li>
                </ol>
            </section>

            <section class="{{ $section }}">
                <h2 class="text-[15px] font-bold">{{ __('process.open.auto_title') }}</h2>
                <ul class="flex list-disc flex-col gap-1.5 pl-5 text-[13px] text-gray-700">
                    <li>{{ __('process.open.auto_start', ['code' => $codeShown]) }}</li>
                    @if ($taskTotal > 0)
                        <li>{{ __('process.open.auto_tasks', ['count' => $taskTotal, 'code' => $codeShown, 'reqs' => count($requirements)]) }}</li>
                    @endif
                    @if ($carryCount > 0)
                        <li>{{ __('process.open.auto_carry', ['count' => $carryCount, 'code' => $previous->code]) }}</li>
                    @endif
                    @if ($lead && ! $leadIsMember)
                        <li>{{ __('process.open.auto_lead_member', ['name' => $lead->full_name]) }}</li>
                    @endif
                    <li>{{ __('process.open.auto_log', ['name' => auth()->user()->full_name, 'code' => $codeShown]) }}</li>
                </ul>
            </section>
        </aside>
    </form>
</div>

{{--
    F-PRJ-00 Tạo dự án / Thiết lập dự án (component App\Livewire\Projects\Form).
    Theo bản thiết kế: biểu mẫu nhiều phần bên trái, khung Tóm tắt bên phải.
    Khác bản thiết kế (theo đặc tả): không có phần "Trưởng nhóm" (chọn theo từng quá trình),
    ô ngân sách theo loại tiền của công ty (không viết cứng "đồng"), khách mời có thêm tên.
--}}
@use('App\Enums\ProjectRole')
@use('App\Enums\ProjectStatus')
@use('App\Support\Money')
@php
    $isEdit = $projectId !== null;
    $label = 'text-[13px] font-semibold text-gray-700';
    $input = 'h-11 w-full rounded-[10px] border border-gray-300 bg-white px-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';
    $section = 'flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5';
    $button = 'inline-flex h-11 cursor-pointer items-center justify-center rounded-[10px] px-[18px] text-sm font-bold';
    $memberCount = count($members);
    $budgetValue = (int) preg_replace('/\D/', '', $budget);
@endphp

<div class="flex flex-col gap-5">
    <nav aria-label="{{ __('project.form.breadcrumb') }}" class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
        @if ($isEdit)
            <a href="{{ route('projects.show', $this->project) }}" class="hover:underline">{{ $this->project->name }}</a>
        @else
            <a href="{{ route('overview') }}" class="hover:underline">{{ __('nav.overview') }}</a>
        @endif
        <span aria-hidden="true">/</span>
        <span>{{ $title }}</span>
    </nav>

    <header class="flex flex-col gap-1">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ $title }}</h1>
        <p class="max-w-[720px] text-sm text-gray-600">{{ $isEdit ? __('project.form.edit_intro') : __('project.form.create_intro') }}</p>
    </header>

    @if (session('status'))
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm text-[#14532D]">{{ session('status') }}</p>
    @endif

    @if ($createdCode)
        {{-- Đã tạo dự án --}}
        <section aria-live="polite" class="flex flex-col items-start gap-3 rounded-[14px] border border-[#BBF7D0] bg-[#F0FDF4] p-6">
            <h2 class="text-lg font-bold text-[#14532D]">{{ __('project.form.done_title') }}</h2>
            <p class="text-sm text-[#14532D]">{{ __('project.form.done_text', ['name' => $name, 'code' => $createdCode]) }}</p>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('processes.create', $createdCode) }}" class="{{ $button }} bg-primary text-white hover:bg-[#1D4ED8]">{{ __('process.open.first_button') }}</a>
                <a href="{{ route('projects.show', $createdCode) }}" class="{{ $button }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('project.form.view_history') }}</a>
                <a href="{{ route('projects.create') }}" class="{{ $button }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('project.form.create_another') }}</a>
            </div>
        </section>
    @else
        <form wire:submit="save" class="flex flex-wrap items-start gap-5" novalidate>
            <div class="flex min-w-0 flex-[3_1_560px] flex-col gap-5">
                {{-- 1. Thông tin dự án --}}
                <section class="{{ $section }}">
                    <h2 class="text-lg font-bold">1. {{ __('project.form.section_info') }}</h2>
                    <div class="grid grid-cols-[minmax(0,3fr)_minmax(0,1fr)] gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label for="da-ten" class="{{ $label }}">{{ __('project.form.name') }} <span class="text-[#B91C1C]">*</span></label>
                            <input id="da-ten" type="text" maxlength="150" wire:model.live.debounce.400ms="name" placeholder="{{ __('project.form.name_placeholder') }}"
                                   @error('name') aria-invalid="true" aria-describedby="da-ten-loi" @enderror class="{{ $input }} @error('name') border-[#DC2626] @enderror">
                            @error('name') <span id="da-ten-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="da-ma" class="{{ $label }}">{{ __('project.form.code') }} <span class="text-[#B91C1C]">*</span></label>
                            <input id="da-ma" type="text" maxlength="10" wire:model.live.debounce.400ms="code" placeholder="WEB"
                                   @error('code') aria-invalid="true" aria-describedby="da-ma-loi" @enderror class="{{ $input }} uppercase @error('code') border-[#DC2626] @enderror">
                            @error('code') <span id="da-ma-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <span class="-mt-2 text-[13px] text-gray-600">{{ __('project.form.code_hint') }}</span>

                    <div class="flex flex-col gap-1.5">
                        <span class="{{ $label }}">{{ __('project.form.color') }}</span>
                        <div role="group" aria-label="{{ __('project.form.color') }}" class="flex flex-wrap gap-2">
                            @foreach (config('gonviec.project_colors') as $hex => $key)
                                <button type="button" wire:click="$set('color', '{{ $hex }}')" aria-pressed="{{ $color === $hex ? 'true' : 'false' }}"
                                        aria-label="{{ __('project.colors.'.$key) }}" title="{{ __('project.colors.'.$key) }}"
                                        class="size-9 cursor-pointer rounded-lg {{ $color === $hex ? 'ring-2 ring-gray-900 ring-offset-2' : '' }}" style="background: {{ $hex }}"></button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="da-mota" class="{{ $label }}">{{ __('project.form.description') }}</label>
                        <textarea id="da-mota" rows="3" wire:model="description" placeholder="{{ __('project.form.description_placeholder') }}"
                                  class="w-full rounded-[10px] border border-gray-300 bg-white px-3.5 py-2.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none"></textarea>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="da-kh" class="{{ $label }}">{{ __('project.form.client') }}</label>
                        <input id="da-kh" type="text" maxlength="150" wire:model="clientName" placeholder="{{ __('project.form.client_placeholder') }}" class="{{ $input }}">
                    </div>
                </section>

                {{-- 2. Thời gian và ngân sách --}}
                <section class="{{ $section }}">
                    <h2 class="text-lg font-bold">2. {{ __('project.form.section_time') }}</h2>
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,200px),1fr))] gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label for="da-bd" class="{{ $label }}">{{ __('project.form.start_date') }} <span class="text-[#B91C1C]">*</span></label>
                            <x-date-input id="da-bd" wire:model.live="startDate" :aria-invalid="$errors->has('startDate') ? 'true' : null" :aria-describedby="$errors->has('startDate') ? 'da-bd-loi' : null" :class="$input.($errors->has('startDate') ? ' border-[#DC2626]' : '')" />
                            @error('startDate') <span id="da-bd-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="da-kt" class="{{ $label }}">{{ __('project.form.target_date') }} <span class="text-[#B91C1C]">*</span></label>
                            <x-date-input id="da-kt" wire:model.live="targetDate" :aria-invalid="$errors->has('targetDate') ? 'true' : null" :aria-describedby="$errors->has('targetDate') ? 'da-kt-loi' : null" :class="$input.($errors->has('targetDate') ? ' border-[#DC2626]' : '')" />
                            @error('targetDate') <span id="da-kt-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="da-ns" class="{{ $label }}">{{ __('project.form.budget') }} ({{ Money::symbol() }})</label>
                            <input id="da-ns" type="text" inputmode="numeric" wire:model.live.debounce.400ms="budget" placeholder="120000000"
                                   @error('budget') aria-invalid="true" aria-describedby="da-ns-loi" @enderror class="{{ $input }} @error('budget') border-[#DC2626] @enderror">
                            @error('budget') <span id="da-ns-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    @if ($isEdit)
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,200px),1fr))] gap-4 border-t border-gray-200 pt-4">
                            <div class="flex flex-col gap-1.5">
                                <label for="da-dk" class="{{ $label }}">{{ __('project.form.forecast_date') }}</label>
                                <x-date-input id="da-dk" wire:model="forecastDate" :class="$input" />
                                <span class="text-[13px] text-gray-600">{{ __('project.form.forecast_hint') }}</span>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="da-tt" class="{{ $label }}">{{ __('project.form.status') }}</label>
                                <select id="da-tt" wire:model="status" class="{{ $input }}">
                                    @foreach (ProjectStatus::cases() as $s)
                                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="da-gc" class="{{ $label }}">{{ __('project.form.status_note') }}</label>
                            <input id="da-gc" type="text" maxlength="255" wire:model="statusNote" placeholder="{{ __('project.form.status_note_placeholder') }}" class="{{ $input }}">
                        </div>
                    @endif
                </section>

                {{-- 3. Thành viên dự án --}}
                <section class="{{ $section }}">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-lg font-bold">3. {{ __('project.form.section_members') }}</h2>
                        <p class="text-sm text-gray-600">{{ __('project.form.members_intro') }}</p>
                    </div>

                    @error('members')
                        <p role="alert" class="rounded-[10px] border border-[#FCA5A5] bg-[#FEF2F2] px-3.5 py-3 text-sm text-[#7F1D1D]">{{ $message }}</p>
                    @enderror

                    <ul class="flex flex-col divide-y divide-gray-100">
                        @foreach ($this->candidates as $user)
                            @php $on = isset($members[$user->id]); @endphp
                            <li wire:key="cand-{{ $user->id }}" class="flex flex-wrap items-center gap-3 py-2">
                                <label class="flex min-w-0 flex-[1_1_240px] cursor-pointer items-center gap-3">
                                    <input type="checkbox" wire:click="toggleMember({{ $user->id }})" @checked($on) class="size-[18px] shrink-0 accent-primary">
                                    <span class="flex min-w-0 flex-col">
                                        <span class="truncate text-sm font-semibold">{{ $user->full_name }}</span>
                                        <span class="truncate text-xs text-gray-500">{{ $user->role->code->label() }}{{ $user->job_title ? ' · '.$user->job_title : '' }}</span>
                                    </span>
                                </label>
                                @if ($on)
                                    <div role="group" aria-label="{{ __('project.form.role_of', ['name' => $user->full_name]) }}" class="flex gap-1 rounded-lg border border-gray-200 p-0.5">
                                        @foreach ([ProjectRole::Member, ProjectRole::View] as $r)
                                            <button type="button" wire:click="setMemberRole({{ $user->id }}, '{{ $r->value }}')" aria-pressed="{{ $members[$user->id] === $r->value ? 'true' : 'false' }}"
                                                    class="min-h-8 cursor-pointer rounded-md px-3 text-[13px] {{ $members[$user->id] === $r->value ? 'bg-gray-900 font-semibold text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                                                {{ $r->label() }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    {{-- Khách / đối tác: chỉ xem và đặt câu hỏi --}}
                    <div class="flex flex-col gap-3 border-t border-gray-200 pt-4">
                        <span class="{{ $label }}">{{ __('project.form.guests') }}</span>
                        <div class="grid grid-cols-[minmax(0,3fr)_minmax(0,2fr)_auto] items-start gap-3">
                            <div class="flex flex-col gap-1.5">
                                <label for="da-khach" class="sr-only">{{ __('project.form.guest_email') }}</label>
                                <input id="da-khach" type="email" wire:model="guestEmail" placeholder="lienhe@doitac.vn"
                                       @error('guestEmail') aria-invalid="true" aria-describedby="da-khach-loi" @enderror class="{{ $input }} @error('guestEmail') border-[#DC2626] @enderror">
                                @error('guestEmail') <span id="da-khach-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="da-khach-ten" class="sr-only">{{ __('project.form.guest_name') }}</label>
                                <input id="da-khach-ten" type="text" maxlength="100" wire:model="guestName" placeholder="{{ __('project.form.guest_name') }}"
                                       @error('guestName') aria-invalid="true" aria-describedby="da-khach-ten-loi" @enderror class="{{ $input }} @error('guestName') border-[#DC2626] @enderror">
                                @error('guestName') <span id="da-khach-ten-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                            <button type="button" wire:click="addGuest" class="{{ $button }} border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('project.form.add_guest') }}</button>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach ($this->guests as $guest)
                                @if (in_array($guest->id, $keepGuests))
                                    <span wire:key="g-{{ $guest->id }}" class="inline-flex items-center gap-2 rounded-full bg-gray-100 py-1 pr-1 pl-3 text-[13px]">
                                        {{ $guest->full_name }} · {{ $guest->email }} · {{ __('project.form.guest_hint') }}
                                        <button type="button" wire:click="removeGuest({{ $guest->id }})" aria-label="{{ __('project.form.remove_guest', ['email' => $guest->email]) }}"
                                                class="flex size-6 cursor-pointer items-center justify-center rounded-full hover:bg-gray-200">×</button>
                                    </span>
                                @endif
                            @endforeach
                            @foreach ($newGuests as $i => $guest)
                                <span wire:key="ng-{{ $i }}" class="inline-flex items-center gap-2 rounded-full bg-[#EFF6FF] py-1 pr-1 pl-3 text-[13px] text-[#1E40AF]">
                                    {{ $guest['name'] }} · {{ $guest['email'] }} · {{ __('project.form.guest_new_hint') }}
                                    <button type="button" wire:click="removeNewGuest({{ $i }})" aria-label="{{ __('project.form.remove_guest', ['email' => $guest['email']]) }}"
                                            class="flex size-6 cursor-pointer items-center justify-center rounded-full hover:bg-[#DBEAFE]">×</button>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </section>
            </div>

            {{-- Tóm tắt --}}
            <aside class="flex min-w-0 flex-[1_1_280px] flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
                <h2 class="text-lg font-bold">{{ __('project.form.summary') }}</h2>
                <div class="flex items-center gap-2.5">
                    <span aria-hidden="true" class="size-3 shrink-0 rounded-[3px]" style="background: {{ $color }}"></span>
                    <b class="min-w-0 truncate">{{ $name !== '' ? $name : __('project.form.no_name') }}</b>
                    <span class="rounded bg-gray-100 px-1.5 py-0.5 text-xs font-semibold text-gray-700">{{ $code !== '' ? $code : '—' }}</span>
                </div>
                <dl class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-x-3 gap-y-2 text-sm">
                    <dt class="text-gray-500">{{ __('project.form.summary_time') }}</dt>
                    <dd>
                        @if ($startDate && $targetDate)
                            {{ \Carbon\Carbon::parse($startDate)->localDate() }} → {{ \Carbon\Carbon::parse($targetDate)->localDate() }}
                        @else
                            —
                        @endif
                    </dd>
                    <dt class="text-gray-500">{{ __('project.form.summary_budget') }}</dt>
                    <dd>{{ $budgetValue > 0 ? Money::format($budgetValue) : '—' }}</dd>
                    <dt class="text-gray-500">{{ __('project.form.summary_members') }}</dt>
                    <dd>{{ __('project.form.member_count', ['count' => $memberCount]) }}</dd>
                    <dt class="text-gray-500">{{ __('project.form.summary_guests') }}</dt>
                    <dd>{{ count($keepGuests) + count($newGuests) }}</dd>
                </dl>
                @unless ($isEdit)
                    <label class="flex cursor-pointer items-start gap-2.5 text-sm">
                        <input type="checkbox" wire:model="openFirst" class="mt-0.5 size-[18px] shrink-0 accent-primary">
                        <span>{{ __('project.form.open_first') }}</span>
                    </label>
                @endunless
                <button type="submit" class="{{ $button }} w-full bg-primary text-white hover:bg-[#1D4ED8]">
                    {{ $isEdit ? __('project.form.save') : __('project.form.create') }}
                </button>
                @if ($isEdit)
                    <a href="{{ route('projects.show', $this->project) }}" class="{{ $button }} w-full border border-gray-300 bg-white text-gray-900 hover:bg-gray-50">{{ __('project.form.cancel') }}</a>
                @endif
                <p class="text-[13px] text-gray-600">{{ __('project.form.admin_only') }}</p>
            </aside>
        </form>
    @endif
</div>

{{--
    F-COST-01 Quản lý chi phí (component App\Livewire\Costs\Index), theo bản thiết kế "Quản lý chi phí".
    4 thẻ: Duyệt giờ làm, Đơn giá nhân viên, Chi phí theo dự án, Hệ số và loại tiền.
    Không làm nút "Xem thử với tư cách" (chỉ để trình bày thiết kế). Phần Loại tiền thiết kế chưa vẽ: đặt dưới phần hệ số.
--}}
@use('App\Actions\Time\ManageEmployeeRates')
@use('App\Enums\TimeEntryStatus')
@use('App\Support\Hours')
@use('App\Support\Money')
@php
    $me = auth()->user();
    $counts = $this->counts;
    $summary = $this->summary;
    $section = 'flex flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5';
    $pill = 'inline-flex min-h-10 cursor-pointer items-center rounded-full border px-3.5 text-[13px] font-semibold';
    $btn = 'inline-flex min-h-9 cursor-pointer items-center justify-center rounded-[8px] px-3 text-[13px] font-semibold';
    $input = 'h-11 w-full rounded-[8px] border bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $error = 'text-[13px] font-semibold text-[#B91C1C]';
    $dayBadge = [
        'weekday' => 'bg-gray-100 text-gray-700',
        'weekend' => 'bg-[#EDE9FE] text-[#4C1D95]',
        'holiday' => 'bg-[#FEE2E2] text-[#7F1D1D]',
    ];
    $statusBadge = [
        'submitted' => 'bg-[#FEF3C7] text-[#78350F]',
        'approved' => 'bg-[#DCFCE7] text-[#14532D]',
        'rejected' => 'bg-[#FEE2E2] text-[#7F1D1D]',
    ];
    $tabs = [
        'duyet' => __('costs.tabs.approve', ['count' => $counts['submitted']]),
        'don-gia' => __('costs.tabs.rates'),
        'chi-phi' => __('costs.tabs.projects'),
        'he-so' => __('costs.tabs.settings'),
    ];
    $filters = ['cho-duyet' => 'submitted', 'da-duyet' => 'approved', 'tra-lai' => 'rejected', 'tat-ca' => 'all'];
    $grid = 'grid grid-cols-[28px_minmax(0,1.2fr)_minmax(0,0.9fr)_minmax(0,1.8fr)_minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1.4fr)] gap-2.5';
@endphp

<div class="flex flex-col gap-5">
    <header class="flex flex-col gap-1">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('nav.costs') }}</h1>
        <p class="text-sm text-gray-600">{{ __('costs.subtitle') }}</p>
    </header>

    {{-- Dải tóm tắt tháng hiện tại --}}
    <section aria-label="{{ __('costs.summary') }}" class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-[12px] border border-gray-200 bg-white px-4 py-2.5 text-[13px] text-gray-700">
        <b class="text-sm text-gray-900">{{ __('costs.month', ['month' => $summary['month']]) }}</b>
        <span>{{ __('costs.approved_total') }} <b class="text-gray-900">{{ Money::format($summary['approved']) }}</b></span>
        <span>{{ __('costs.pending_total') }} <b class="text-[#92400E]">{{ Money::format($summary['pending']) }}</b> {{ __('costs.pending_rows', ['count' => $summary['pending_count']]) }}</span>
        <span>{{ __('costs.ot_hours') }} <b class="text-gray-900">{{ __('costs.hours_unit', ['hours' => Hours::format($summary['ot_hours'])]) }}</b></span>
    </section>

    {{-- Thẻ --}}
    <div role="group" aria-label="{{ __('costs.tabs_label') }}" class="flex flex-wrap gap-1.5 border-b border-gray-300">
        @foreach ($this->tabKeys() as $key)
            <button type="button" wire:click="switchTab('{{ $key }}')" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}"
                    class="-mb-px min-h-[46px] cursor-pointer border-b-[3px] px-4 text-[15px] font-semibold {{ $tab === $key ? 'border-primary text-gray-900' : 'border-transparent text-gray-600 hover:text-gray-900' }}">{{ $tabs[$key] }}</button>
        @endforeach
    </div>

    @if ($notice)
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-[13px] font-semibold text-[#14532D]">{{ $notice }}</p>
    @endif

    @if ($tab === 'duyet')
        {{-- ============================== Duyệt giờ làm --}}
        @php
            $entries = $this->entries;
            $pageApprovable = collect($entries->items())->filter(fn ($e) => $this->approvable($e))->pluck('id')->all();
            $pickedCount = count(array_intersect(array_map('intval', $picked), $pageApprovable));
        @endphp
        <section aria-label="{{ __('costs.tabs.approve', ['count' => $counts['submitted']]) }}" class="{{ $section }}">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div role="group" aria-label="{{ __('costs.filters_label') }}" class="flex flex-wrap gap-1.5">
                    @foreach ($filters as $key => $countKey)
                        <button type="button" wire:click="filterBy('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                                class="{{ $pill }} {{ $filter === $key ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                            {{ __('costs.filters.'.$countKey, ['count' => $counts[$countKey]]) }}
                        </button>
                    @endforeach
                </div>
                <button type="button" wire:click="approvePicked" @disabled($pickedCount === 0)
                        class="inline-flex min-h-11 items-center rounded-[10px] px-4 text-sm font-bold {{ $pickedCount ? 'cursor-pointer bg-[#15803D] text-white hover:bg-[#166534]' : 'cursor-not-allowed bg-gray-200 text-gray-600' }}">
                    {{ __('costs.approve_selected', ['count' => $pickedCount]) }}
                </button>
            </div>
            <p class="text-[13px] text-gray-600">{{ $me->isAdmin() ? __('costs.note_admin') : __('costs.note_lead') }}</p>
            @error('review') <p class="{{ $error }}">{{ $message }}</p> @enderror

            <div role="table" class="flex flex-col">
                <div role="row" class="{{ $grid }} items-center border-b border-gray-200 px-1.5 py-2 text-xs font-semibold text-gray-600">
                    <span role="columnheader"></span>
                    <span role="columnheader">{{ __('costs.col_who') }}</span>
                    <span role="columnheader">{{ __('costs.col_date') }}</span>
                    <span role="columnheader">{{ __('costs.col_task') }}</span>
                    <span role="columnheader">{{ __('costs.col_hours') }}</span>
                    <span role="columnheader" class="text-right">{{ __('costs.col_cost') }}</span>
                    <span role="columnheader">{{ __('costs.col_status') }}</span>
                </div>
                @forelse ($entries as $entry)
                    @php
                        $own = (int) $entry->user_id === (int) $me->id;
                        $pending = $entry->status === TimeEntryStatus::Submitted;
                        $canApprove = $this->approvable($entry);
                        $date = $this->dayLabel($entry);
                    @endphp
                    <div role="row" wire:key="te-{{ $entry->id }}" class="flex flex-col border-b border-gray-100 {{ $own ? 'bg-gray-50' : '' }}">
                        <div class="{{ $grid }} items-center px-1.5 py-2.5">
                            <span role="cell" class="flex justify-center">
                                @if ($canApprove)
                                    <input type="checkbox" value="{{ $entry->id }}" wire:model.live="picked" class="size-[18px] cursor-pointer accent-primary"
                                           aria-label="{{ __('costs.select_row', ['name' => $entry->user->full_name, 'date' => $date]) }}">
                                @endif
                            </span>
                            <span role="cell" class="flex min-w-0 flex-col">
                                <span class="text-sm font-semibold break-words">{{ $entry->user->full_name }} @if ($own) <span class="font-normal text-gray-600">{{ __('costs.you') }}</span> @endif</span>
                                <span class="text-xs {{ $entry->hasNoRate() ? 'font-semibold text-[#B91C1C]' : 'text-gray-600' }}">
                                    {{ $entry->hasNoRate() ? __('time.no_rate') : __('costs.per_hour', ['amount' => Money::format($entry->hourly_rate)]) }}
                                </span>
                            </span>
                            <span role="cell" class="flex flex-col items-start gap-1">
                                <span class="text-sm">{{ $date }}</span>
                                <span class="rounded-full px-2 py-px text-[11px] font-bold {{ $dayBadge[$entry->day_type->value] }}">{{ __('costs.day_badge.'.$entry->day_type->value, ['m' => Hours::format($entry->multiplier)]) }}</span>
                            </span>
                            <span role="cell" class="flex min-w-0 flex-col">
                                <span class="truncate text-sm">{{ $entry->task?->title ?? '—' }}</span>
                                <span class="truncate text-xs text-gray-600">{{ $entry->process->project->name }} · {{ $entry->process->code }} · {{ $entry->note ?: __('costs.no_note') }}</span>
                            </span>
                            <span role="cell" class="flex flex-col text-[13px]">
                                <b class="text-sm">{{ __('costs.hours_unit', ['hours' => Hours::format($entry->hours)]) }}</b>
                                <span class="text-gray-600">{{ Hours::split($entry->day_type, $entry->regular_hours, $entry->overtime_hours, $entry->multiplier) }}</span>
                            </span>
                            <span role="cell" class="text-right text-sm font-bold">{{ $entry->hasNoRate() ? '—' : Money::format($entry->cost_amount) }}</span>
                            <span role="cell" class="flex flex-wrap items-center gap-1.5">
                                @if ($pending && $me->can('review', $entry) && ! $entry->process->isLocked())
                                    @if ($canApprove)
                                        <button type="button" wire:click="approveOne({{ $entry->id }})" class="{{ $btn }} bg-[#15803D] text-white hover:bg-[#166534]">{{ __('costs.approve') }}</button>
                                    @else
                                        <span class="rounded-full bg-[#FEE2E2] px-2.5 py-0.5 text-xs font-bold text-[#7F1D1D]" title="{{ __('costs.no_rate_hint') }}">{{ __('time.no_rate') }}</span>
                                    @endif
                                    <button type="button" wire:click="openReject({{ $entry->id }})" class="{{ $btn }} border border-gray-300 bg-white text-[#B91C1C] hover:bg-[#FEF2F2]">{{ __('costs.reject') }}</button>
                                @else
                                    <span class="flex flex-col items-start gap-0.5">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $statusBadge[$entry->status->value] }}">{{ $entry->status->label() }}</span>
                                        @if ($entry->reviewer)
                                            <span class="text-[11px] text-gray-500">{{ __('costs.reviewed_by', ['name' => $entry->reviewer->full_name, 'date' => $entry->reviewed_at?->timezone(\App\Models\CompanySetting::timezone())->localDate()]) }}</span>
                                        @endif
                                    </span>
                                @endif
                            </span>
                        </div>
                        @if ($rejecting === $entry->id)
                            <form wire:submit="confirmReject" class="flex flex-wrap items-center gap-2 pr-1.5 pb-3 pl-10">
                                <label for="ly-do-{{ $entry->id }}" class="text-[13px] font-semibold text-gray-700">{{ __('costs.reject_reason') }}</label>
                                <input id="ly-do-{{ $entry->id }}" type="text" wire:model="rejectReason" maxlength="255" placeholder="{{ __('costs.reject_placeholder') }}"
                                       @error('rejectReason') aria-invalid="true" aria-describedby="ly-do-loi-{{ $entry->id }}" @enderror
                                       class="h-10 min-w-0 flex-[1_1_280px] rounded-[8px] border px-2.5 text-sm @error('rejectReason') border-[#DC2626] @else border-gray-300 @enderror">
                                <button type="submit" class="{{ $btn }} min-h-10 bg-[#B91C1C] text-white hover:bg-[#991B1B]">{{ __('costs.reject_confirm') }}</button>
                                <button type="button" wire:click="cancelReject" class="{{ $btn }} min-h-10 border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">{{ __('costs.cancel') }}</button>
                                @error('rejectReason') <span id="ly-do-loi-{{ $entry->id }}" class="basis-full {{ $error }}">{{ $message }}</span> @enderror
                            </form>
                        @endif
                        @if ($entry->status === TimeEntryStatus::Rejected && $entry->reject_reason)
                            <span class="pr-1.5 pb-2.5 pl-10 text-xs text-[#991B1B]">{{ __('costs.reject_reason') }}: {{ $entry->reject_reason }}</span>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-gray-600">{{ __('costs.no_rows') }}</p>
                @endforelse
            </div>
            @if ($entries->hasPages())
                {{ $entries->links() }}
            @endif
        </section>
    @elseif ($tab === 'don-gia')
        {{-- ============================== Đơn giá nhân viên (chỉ Quản lý) --}}
        @php
            $person = $this->person;
            $rates = $this->personRates;
            [$previewText, $previewTone] = $this->ratePreview();
            $previewClass = ['info' => 'border border-[#BFDBFE] bg-[#EFF6FF] text-[#1E3A8A]', 'warn' => 'border border-[#FCA5A5] bg-[#FEF2F2] text-[#7F1D1D]', 'muted' => 'border border-gray-200 bg-white text-gray-600'][$previewTone];
            $today = \App\Support\TaskDue::today()->toDateString();
        @endphp
        <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] items-start gap-5">
            <nav aria-label="{{ __('costs.people_label') }}" class="flex flex-col gap-1.5 rounded-[14px] border border-gray-200 bg-white p-3.5">
                @foreach ($this->people as $p)
                    @php $on = $person?->id === $p->id; @endphp
                    <button type="button" wire:key="p-{{ $p->id }}" wire:click="pickPerson({{ $p->id }})" aria-pressed="{{ $on ? 'true' : 'false' }}"
                            class="flex w-full cursor-pointer items-center gap-2.5 rounded-[10px] border px-3 py-2.5 text-left {{ $on ? 'border-primary bg-[#F8FAFF] ring-1 ring-primary' : 'border-gray-100 bg-white hover:border-gray-300' }}">
                        <span aria-hidden="true" class="flex size-[34px] shrink-0 items-center justify-center rounded-full bg-gray-100 text-[13px] font-bold text-gray-700">{{ mb_substr($p->full_name, mb_strrpos($p->full_name, ' ') === false ? 0 : mb_strrpos($p->full_name, ' ') + 1, 1) }}</span>
                        <span class="flex min-w-0 flex-auto flex-col">
                            <span class="truncate text-sm font-semibold text-gray-900">{{ $p->full_name }}</span>
                            <span class="truncate text-xs text-gray-600">{{ $p->job_title ?: $p->roleCode()->label() }}</span>
                        </span>
                        <span class="flex shrink-0 flex-col items-end">
                            @if ($p->current_rate)
                                <span class="text-sm font-bold text-gray-900">{{ __('costs.per_hour', ['amount' => Money::format($p->current_rate->hourly_rate)]) }}</span>
                                <span class="text-[11px] text-gray-600">{{ __('costs.since', ['date' => $p->current_rate->effective_from->localDate()]) }}</span>
                            @else
                                <span class="text-xs font-semibold text-[#B91C1C]">{{ __('time.no_rate') }}</span>
                            @endif
                        </span>
                    </button>
                @endforeach
            </nav>

            @if ($person)
                <section aria-label="{{ __('costs.rate_title', ['name' => $person->full_name]) }}" class="flex min-w-0 flex-col gap-4 rounded-[14px] border border-gray-200 bg-white p-5">
                    <h2 class="text-lg font-bold">{{ __('costs.rate_title', ['name' => $person->full_name]) }}</h2>
                    <div role="table" class="flex flex-col">
                        @php $rateGrid = 'grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1.3fr)] gap-2.5'; @endphp
                        <div role="row" class="{{ $rateGrid }} border-b border-gray-200 px-1 py-2 text-xs font-semibold text-gray-600">
                            <span role="columnheader">{{ __('costs.col_from') }}</span>
                            <span role="columnheader">{{ __('costs.col_to') }}</span>
                            <span role="columnheader">{{ __('costs.col_note') }}</span>
                            <span role="columnheader" class="text-right">{{ __('costs.col_rate') }}</span>
                            <span role="columnheader" class="sr-only">{{ __('costs.col_actions') }}</span>
                        </div>
                        @forelse ($rates as $r)
                            @php
                                $active = $r->effective_from->toDateString() <= $today && ($r->effective_to === null || $r->effective_to->toDateString() >= $today);
                                $isEditing = $editingRate === $r->id;
                            @endphp
                            <div role="row" wire:key="r-{{ $r->id }}" class="{{ $rateGrid }} items-center border-b border-gray-100 px-1 py-2.5 {{ $isEditing ? 'bg-[#EFF6FF]' : ($active ? 'bg-[#F0FDF4]' : 'text-gray-600') }}">
                                <span role="cell" class="text-sm">{{ $r->effective_from->localDate() }}</span>
                                <span role="cell" class="text-sm">{{ $r->effective_to?->localDate() ?? __('costs.forever') }}</span>
                                <span role="cell" class="text-[13px] break-words">{{ $r->note ?: '—' }}</span>
                                <span role="cell" class="text-right text-sm font-bold">{{ Money::format($r->hourly_rate) }}</span>
                                <span role="cell" class="flex flex-wrap justify-end gap-1.5">
                                    @if ($r->used)
                                        <span class="text-xs text-gray-500" title="{{ __('costs.rate_locked_hint') }}">{{ __('costs.rate_locked') }}</span>
                                    @else
                                        <button type="button" wire:click="editRate({{ $r->id }})" class="{{ $btn }} min-h-8 border border-gray-300 bg-white text-xs text-gray-800 hover:bg-gray-50">{{ __('costs.edit_rate') }}</button>
                                        <button type="button" wire:click="deleteRate({{ $r->id }})"
                                                class="{{ $btn }} min-h-8 text-xs {{ $confirmingRateDelete === $r->id ? 'bg-[#DC2626] text-white hover:bg-[#B91C1C]' : 'border border-[#FCA5A5] bg-white text-[#B91C1C] hover:bg-[#FEF2F2]' }}">
                                            {{ $confirmingRateDelete === $r->id ? __('costs.confirm_delete_rate') : __('costs.delete_rate') }}
                                        </button>
                                    @endif
                                </span>
                            </div>
                        @empty
                            <p class="py-4 text-sm text-gray-600">{{ __('costs.no_rates') }}</p>
                        @endforelse
                    </div>

                    @php $editingRow = $editingRate ? $rates->firstWhere('id', $editingRate) : null; @endphp
                    <form wire:submit="saveRate" class="flex flex-col gap-3 rounded-[12px] border p-4 {{ $editingRow ? 'border-primary bg-[#F8FAFF]' : 'border-gray-200 bg-gray-50' }}">
                        <h3 class="text-[15px] font-bold">{{ $editingRow ? __('costs.editing_rate', ['date' => $editingRow->effective_from->localDate()]) : __('costs.new_rate') }}</h3>
                        <div class="flex flex-wrap gap-3">
                            <div class="flex flex-[1_1_180px] flex-col gap-1.5">
                                <label for="dg-gia" class="text-[13px] font-semibold text-gray-700">{{ __('costs.rate_label', ['unit' => __('costs.unit.'.Money::currency())]) }}</label>
                                <input id="dg-gia" type="text" inputmode="numeric" wire:model.live.debounce.400ms="rRate"
                                       @error('rRate') aria-invalid="true" aria-describedby="dg-gia-loi" @enderror
                                       class="{{ $input }} @error('rRate') border-[#DC2626] @else border-gray-300 @enderror">
                                @error('rRate') <span id="dg-gia-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                            <div class="flex flex-[1_1_180px] flex-col gap-1.5">
                                <label for="dg-tu" class="text-[13px] font-semibold text-gray-700">{{ __('costs.from_label') }}</label>
                                <x-date-input id="dg-tu" wire:model.live="rFrom"
                                       :aria-invalid="$errors->has('rFrom') ? 'true' : null" :aria-describedby="$errors->has('rFrom') ? 'dg-tu-loi' : null"
                                       :class="$input.' '.($errors->has('rFrom') ? 'border-[#DC2626]' : 'border-gray-300')" />
                                @error('rFrom') <span id="dg-tu-loi" class="{{ $error }}">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <fieldset class="flex flex-wrap items-center gap-2.5">
                            <legend class="mb-1.5 text-[13px] font-semibold text-gray-700">{{ __('costs.mode_legend') }}</legend>
                            @foreach ([ManageEmployeeRates::OPEN, ManageEmployeeRates::RANGE] as $mode)
                                <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-[10px] border bg-white px-3.5 text-sm font-semibold {{ $rMode === $mode ? 'border-primary ring-1 ring-primary' : 'border-gray-300' }}">
                                    <input type="radio" name="kieu-ap-dung" value="{{ $mode }}" wire:model.live="rMode" class="size-4 accent-primary">{{ __('costs.modes.'.$mode) }}
                                </label>
                            @endforeach
                            @if ($rMode === ManageEmployeeRates::RANGE)
                                <label for="dg-den" class="text-[13px] font-semibold text-gray-700">{{ __('costs.to_label') }}</label>
                                <x-date-input id="dg-den" wire:model.live="rTo"
                                       :aria-invalid="$errors->has('rTo') ? 'true' : null" :aria-describedby="$errors->has('rTo') ? 'dg-den-loi' : null"
                                       :class="'h-11 rounded-[8px] border bg-white px-3 text-sm '.($errors->has('rTo') ? 'border-[#DC2626]' : 'border-gray-300')" />
                                @error('rTo') <span id="dg-den-loi" class="basis-full {{ $error }}">{{ $message }}</span> @enderror
                            @endif
                        </fieldset>
                        <input type="text" wire:model="rNote" maxlength="255" aria-label="{{ __('costs.note_label') }}" placeholder="{{ __('costs.note_placeholder') }}"
                               class="{{ $input }} border-gray-300">
                        <p aria-live="polite" class="rounded-[8px] px-3 py-2.5 text-[13px] leading-normal {{ $previewClass }}">{{ $previewText }}</p>
                        <div class="flex justify-end gap-2">
                            @if ($editingRow)
                                <button type="button" wire:click="cancelRateEdit" class="inline-flex min-h-11 cursor-pointer items-center rounded-[10px] border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50">{{ __('costs.cancel_edit') }}</button>
                            @endif
                            <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center rounded-[10px] bg-primary px-5 text-sm font-bold text-white hover:bg-[#1D4ED8]">{{ $editingRow ? __('costs.save_changes') : __('costs.save_rate') }}</button>
                        </div>
                    </form>
                </section>
            @endif
        </div>
    @endif

    @if ($tab === 'chi-phi')
        {{-- ============================== Chi phí theo dự án --}}
        @php
            $rows = $this->projectCosts;
            $pgrid = 'grid grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1.3fr)_minmax(0,1fr)] gap-3';
        @endphp
        <section aria-label="{{ __('costs.tabs.projects') }}" class="flex flex-col gap-3 rounded-[14px] border border-gray-200 bg-white px-5 py-[18px]">
            <div role="table" class="flex flex-col">
                <div role="row" class="{{ $pgrid }} border-b border-gray-200 px-1 py-2 text-xs font-semibold text-gray-600">
                    <span role="columnheader">{{ __('costs.col_project') }}</span>
                    <span role="columnheader" class="text-right">{{ __('costs.col_budget') }}</span>
                    <span role="columnheader" class="text-right">{{ __('costs.col_used') }}</span>
                    <span role="columnheader" class="text-right">{{ __('costs.col_pending') }}</span>
                    <span role="columnheader">{{ __('costs.col_used_pct') }}</span>
                    <span role="columnheader" class="text-right">{{ __('costs.col_hours_split') }}</span>
                </div>
                @forelse ($rows as $row)
                    @php $p = $row['project']; @endphp
                    <div role="row" wire:key="pc-{{ $p->id }}" class="{{ $pgrid }} items-center border-b border-gray-100 px-1 py-3">
                        <span role="cell" class="flex min-w-0 items-center gap-2 text-sm font-semibold">
                            <span aria-hidden="true" class="size-2.5 shrink-0 rounded-[3px]" style="background: {{ $p->color }}"></span>
                            <span class="break-words">{{ $p->name }}</span>
                        </span>
                        <span role="cell" class="text-right text-sm">{{ $row['budget'] > 0 ? Money::format($row['budget']) : '—' }}</span>
                        <span role="cell" class="text-right text-sm font-bold">{{ Money::format($row['used']) }}</span>
                        <span role="cell" class="text-right text-sm text-[#92400E]">{{ Money::format($row['pending']) }}</span>
                        <span role="cell" class="flex min-w-0 flex-col gap-0.5">
                            @if ($row['pct'] === null)
                                <span class="text-[13px] text-gray-500">{{ __('costs.no_budget') }}</span>
                            @else
                                <span class="flex items-center gap-2">
                                    <span role="img" aria-label="{{ __('costs.used_pct_label', ['pct' => $row['pct'], 'progress' => $row['progress']]) }}" class="block h-2 flex-1 overflow-hidden rounded-full bg-gray-200">
                                        <span class="block h-full rounded-full {{ $row['over'] ? 'bg-[#DC2626]' : 'bg-gray-700' }}" style="width: {{ min(100, $row['pct']) }}%"></span>
                                    </span>
                                    <b class="text-[13px] {{ $row['over'] ? 'text-[#B91C1C]' : '' }}">{{ $row['pct'] }}%</b>
                                </span>
                                <span class="text-xs text-gray-500">{{ __('costs.progress_hint', ['progress' => $row['progress']]) }}</span>
                            @endif
                        </span>
                        <span role="cell" class="text-right text-[13px] text-gray-700">{{ __('costs.hours_split', ['regular' => Hours::format($row['regular']), 'overtime' => Hours::format($row['overtime'])]) }}</span>
                    </div>
                @empty
                    <p class="px-1 py-6 text-center text-sm text-gray-600">{{ __('costs.no_projects') }}</p>
                @endforelse
            </div>
            <p class="text-xs text-gray-600">{{ __('costs.projects_note') }}</p>
        </section>
    @endif

    @if ($tab === 'he-so')
        {{-- ============================== Hệ số và loại tiền --}}
        <form wire:submit="saveOvertime" aria-label="{{ __('costs.ot_title') }}" class="flex max-w-[760px] flex-col gap-4 rounded-[14px] border border-gray-200 bg-white px-[22px] py-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">{{ __('costs.ot_title') }}</h2>
                <p class="text-[13px] text-gray-600">{{ __('costs.ot_subtitle') }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3.5">
                @foreach (\App\Actions\Time\UpdateOvertimeSettings::FIELDS as $key => $field)
                    <div class="flex flex-col gap-1.5">
                        <label for="hs-{{ $key }}" class="text-[13px] font-semibold text-gray-700">{{ __('costs.ot_fields.'.$key.'.label') }}</label>
                        <input id="hs-{{ $key }}" type="text" inputmode="decimal" wire:model.live.debounce.300ms="{{ $key }}"
                               class="{{ $input }} text-[15px] font-semibold {{ $errors->has($key) ? 'border-[#DC2626]' : 'border-gray-300' }}"
                               @error($key) aria-invalid="true" aria-describedby="hs-{{ $key }}-err" @enderror>
                        @error($key)
                            <span id="hs-{{ $key }}-err" class="{{ $error }}">{{ $message }}</span>
                        @else
                            <span class="text-xs text-gray-600">{{ __('costs.ot_fields.'.$key.'.hint') }}</span>
                        @enderror
                    </div>
                @endforeach
            </div>
            <p aria-live="polite" class="rounded-[10px] border border-gray-200 bg-gray-50 px-3.5 py-3 text-[13px] leading-relaxed text-gray-700">{{ $this->overtimeExample() }}</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center rounded-[10px] bg-primary px-5 text-sm font-bold text-white hover:bg-[#1D4ED8]">{{ __('costs.save_ot') }}</button>
            </div>
        </form>

        @php $locked = $this->currencyLocked; @endphp
        <section aria-label="{{ __('costs.currency_title') }}" class="flex max-w-[760px] flex-col gap-3 rounded-[14px] border border-gray-200 bg-white px-[22px] py-5">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">{{ __('costs.currency_title') }}</h2>
                <p class="text-[13px] text-gray-600">{{ __('costs.currency_subtitle') }}</p>
            </div>
            <div class="flex max-w-[360px] flex-col gap-1.5">
                <label for="hs-currency" class="text-[13px] font-semibold text-gray-700">{{ __('costs.currency_label') }}</label>
                <select id="hs-currency" wire:model.live="currency" @disabled($locked)
                        class="{{ $input }} border-gray-300 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500"
                        @if ($locked) aria-describedby="hs-currency-lock" @endif>
                    @foreach (\App\Actions\Time\ChangeCurrency::CURRENCIES as $code)
                        <option value="{{ $code }}">{{ __('costs.currency_options.'.$code) }}</option>
                    @endforeach
                </select>
            </div>
            @if ($locked)
                <p id="hs-currency-lock" class="rounded-[8px] bg-gray-50 px-3 py-2.5 text-[13px] text-gray-700">{{ __('costs.currency_locked') }}</p>
            @endif
            @error('currency')
                <p role="alert" class="{{ $error }}">{{ $message }}</p>
            @enderror
            @if ($confirmingCurrency && ! $locked)
                <div role="alert" class="flex flex-wrap items-center gap-3 rounded-[10px] border border-[#FCD34D] bg-[#FFFBEB] px-3.5 py-3 text-[13px] text-[#78350F]">
                    <span class="flex-1">{{ __('costs.currency_confirm', ['currency' => $currency]) }}</span>
                    <button type="button" wire:click="cancelCurrency" class="{{ $btn }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('costs.cancel_edit') }}</button>
                    <button type="button" wire:click="changeCurrency" class="{{ $btn }} bg-[#B45309] text-white hover:bg-[#92400E]">{{ __('costs.confirm_currency') }}</button>
                </div>
            @endif
        </section>
    @endif
</div>

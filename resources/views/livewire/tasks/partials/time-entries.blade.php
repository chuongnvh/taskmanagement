{{--
    F-TSK-03 "Giờ đã nhập" của chính mình cho việc đang chọn: ngày, số giờ, cách tính, trạng thái (kèm lý do trả lại).
    Dòng Chờ duyệt / Đã trả lại: sửa ngay trên dòng hoặc xóa (bấm hai lần). Dòng đã duyệt: khóa.
    Không hiện tiền (Nhân viên không xem chi phí).
--}}
@use('App\Enums\TimeEntryStatus')
@use('App\Livewire\Tasks\MyTasks')
@use('App\Support\Hours')
@php
    $entries = $this->entries;
    $canChange = $this->canLogTime();
    $statusBadge = [
        'submitted' => 'bg-[#FEF3C7] text-[#78350F]',
        'approved' => 'bg-[#DCFCE7] text-[#14532D]',
        'rejected' => 'bg-[#FEE2E2] text-[#991B1B]',
    ];
    $small = 'inline-flex h-8 cursor-pointer items-center rounded-[8px] px-3 text-xs font-semibold';
    $inputClass = 'h-9 w-full rounded-[8px] border bg-white px-2 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
@endphp
@if ($entries->isNotEmpty() || $canChange)
    <section class="flex flex-col gap-2" aria-labelledby="gio-da-nhap">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h3 id="gio-da-nhap" class="text-base font-bold">{{ __('time.entries') }}</h3>
            @if ($entries->isNotEmpty())
                <span class="text-[13px] text-gray-600">{{ __('time.entries_total', ['hours' => Hours::format($entries->sum(fn ($e) => (float) $e->hours))]) }}</span>
            @endif
        </div>

        @if ($entries->isEmpty())
            <p class="text-[13px] text-gray-600">{{ __('time.entries_empty') }}</p>
        @else
            <div role="table" class="flex flex-col rounded-[10px] border border-gray-200 text-[13px]">
                <div role="row" class="grid grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,4fr)_minmax(0,2fr)_minmax(0,2fr)] gap-2 border-b border-gray-200 bg-gray-50 px-3 py-2 font-semibold text-gray-700">
                    <span role="columnheader">{{ __('time.col_date') }}</span>
                    <span role="columnheader">{{ __('time.col_hours') }}</span>
                    <span role="columnheader">{{ __('time.col_calc') }}</span>
                    <span role="columnheader">{{ __('time.col_status') }}</span>
                    <span role="columnheader" class="sr-only">{{ __('time.edit') }}</span>
                </div>
                @foreach ($entries as $entry)
                    @php $locked = $entry->status === TimeEntryStatus::Approved || ! $canChange; @endphp
                    <div role="row" wire:key="entry-{{ $entry->id }}" class="flex flex-col gap-2 border-b border-gray-100 px-3 py-2 last:border-0">
                        @if ($editingEntry === $entry->id)
                            {{-- Sửa ngay trên dòng --}}
                            <form wire:submit="saveEntry" aria-label="{{ __('time.edit_label', ['date' => $entry->work_date->format('d/m/Y')]) }}" class="flex flex-col gap-2">
                                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,4fr)] gap-2">
                                    <div class="flex flex-col gap-1">
                                        <label for="sua-ngay-{{ $entry->id }}" class="text-xs font-semibold text-gray-700">{{ __('time.work_date') }}</label>
                                        <input id="sua-ngay-{{ $entry->id }}" type="date" max="{{ $this->today->toDateString() }}" wire:model.live="eDate"
                                               class="{{ $inputClass }} @error('eDate') border-[#DC2626] @else border-gray-300 @enderror">
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <label for="sua-gio-{{ $entry->id }}" class="text-xs font-semibold text-gray-700">{{ __('time.col_hours') }}</label>
                                        <input id="sua-gio-{{ $entry->id }}" type="text" inputmode="decimal" wire:model.live.debounce.400ms="eHours"
                                               class="{{ $inputClass }} @error('eHours') border-[#DC2626] @else border-gray-300 @enderror">
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <label for="sua-ghi-chu-{{ $entry->id }}" class="text-xs font-semibold text-gray-700">{{ __('time.hours_note') }}</label>
                                        <input id="sua-ghi-chu-{{ $entry->id }}" type="text" wire:model="eNote" maxlength="250"
                                               class="{{ $inputClass }} border-gray-300">
                                    </div>
                                </div>
                                <p aria-live="polite" class="rounded-[8px] bg-[#EFF6FF] px-2.5 py-1.5 text-[#1E3A8A]">{{ $this->hoursPreview($eDate, $eHours, $entry->id) }}</p>
                                @error('eDate') <span class="font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                                @error('eHours') <span class="font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                                @error('entry') <span class="font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="cancelEntryEdit" class="{{ $small }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('time.cancel') }}</button>
                                    <button type="submit" class="{{ $small }} bg-primary text-white hover:bg-[#1D4ED8]">{{ __('time.save') }}</button>
                                </div>
                            </form>
                        @else
                            <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,4fr)_minmax(0,2fr)_minmax(0,2fr)] items-center gap-2">
                                <span role="cell" class="flex flex-col">
                                    <span>{{ $entry->work_date->format('d/m/Y') }}</span>
                                    <span class="text-xs text-gray-500">{{ $entry->day_type->label() }}</span>
                                </span>
                                <b role="cell">{{ Hours::format($entry->hours) }}</b>
                                <span role="cell" class="text-gray-700">{{ MyTasks::describeSplit($entry->day_type, $entry->regular_hours, $entry->overtime_hours, $entry->multiplier) }}</span>
                                <span role="cell"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $statusBadge[$entry->status->value] }}">{{ $entry->status->label() }}</span></span>
                                <span role="cell" class="flex flex-wrap justify-end gap-1.5">
                                    @unless ($locked)
                                        <button type="button" wire:click="editEntry({{ $entry->id }})" class="{{ $small }} border border-gray-300 bg-white text-gray-800 hover:bg-gray-50">{{ __('time.edit') }}</button>
                                        <button type="button" wire:click="deleteEntry({{ $entry->id }})"
                                                class="{{ $small }} {{ $confirmingDelete === $entry->id ? 'bg-[#DC2626] text-white hover:bg-[#B91C1C]' : 'border border-[#FCA5A5] bg-white text-[#B91C1C] hover:bg-[#FEF2F2]' }}">
                                            {{ $confirmingDelete === $entry->id ? __('time.confirm_delete') : __('time.delete') }}
                                        </button>
                                    @endunless
                                </span>
                            </div>
                            @if ($entry->note)
                                <p class="text-gray-700">{{ $entry->note }}</p>
                            @endif
                            @if ($entry->status === TimeEntryStatus::Rejected && $entry->reject_reason)
                                <p class="rounded-[8px] bg-[#FEF2F2] px-2.5 py-1.5 text-[#991B1B]"><b>{{ __('time.reject_reason') }}:</b> {{ $entry->reject_reason }}</p>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endif

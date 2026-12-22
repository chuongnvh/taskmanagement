{{--
    F-HOL-01 Thiết lập ngày lễ (component App\Livewire\Holidays\Index), theo bản thiết kế "Thiết lập ngày lễ".
    Bỏ nhãn "Số liệu mẫu" của bản thiết kế (chỉ để trình bày).
--}}
@use('App\Enums\HolidayKind')
@use('App\Models\CompanySetting')
@use('App\Support\Hours')
@php
    $settings = CompanySetting::query()->first();
    $mHoliday = Hours::format($settings?->ot_holiday_multiplier ?? 3);
    $mWeekend = Hours::format($settings?->ot_weekend_multiplier ?? 2);
    $rows = $this->rows;
    $targets = $this->compensationTargets;
    $isComp = $fKind === HolidayKind::Compensatory->value;
    $workdays = $rows->filter(fn ($h) => ! $h->holiday_date->isWeekend())->count();
    $btnSm = 'inline-flex min-h-9 cursor-pointer items-center justify-center rounded-[8px] border bg-white px-2.5 text-xs font-semibold';
    $input = 'h-11 w-full rounded-[8px] border bg-white px-3 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $inputSm = 'h-10 w-full rounded-[8px] border bg-white px-2.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $error = 'text-xs font-semibold text-[#B91C1C]';
    $toggle = fn (bool $on) => $on ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
    $grid = 'grid grid-cols-[minmax(0,0.9fr)_minmax(0,2fr)_minmax(0,1fr)_auto] gap-3';
    [$hintText, $hintKind] = $this->dateHint();
@endphp

<div class="flex flex-col gap-[18px]">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('nav.holidays') }}</h1>
            <p class="text-sm text-gray-600">{{ __('holiday.subtitle', ['holiday' => $mHoliday, 'weekend' => $mWeekend]) }}</p>
        </div>
        <div role="group" aria-label="{{ __('holiday.year_label') }}" class="flex flex-wrap gap-1.5">
            @foreach ($this->years() as $y)
                <button type="button" wire:click="selectYear({{ $y }})" aria-pressed="{{ $year === $y ? 'true' : 'false' }}"
                        class="min-h-11 cursor-pointer rounded-[10px] border px-4 text-[15px] font-bold {{ $toggle($year === $y) }}">{{ $y }}</button>
            @endforeach
        </div>
    </header>

    @if ($notice)
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-[13px] font-semibold text-[#14532D]">{{ $notice }}</p>
    @endif
    @if ($targets->isNotEmpty())
        <p role="alert" class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-[13px] font-semibold text-[#B91C1C]">{{ __('holiday.missing_comp', ['year' => $year, 'count' => $targets->count()]) }}</p>
    @endif

    <div class="flex flex-wrap items-start gap-5">
        {{-- ============================== Danh sách --}}
        <section aria-label="{{ __('holiday.list_label') }}" class="flex min-w-0 flex-[2_1_520px] flex-col gap-3 rounded-[14px] border border-gray-200 bg-white px-5 py-[18px]">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <h2 class="text-[17px] font-bold">{{ __('holiday.list_title', ['year' => $year]) }}
                    <span class="text-[13px] font-medium text-gray-600">· {{ __('holiday.list_count', ['count' => $rows->count(), 'workdays' => $workdays]) }}</span>
                </h2>
                <button type="button" wire:click="copyToNextYear" class="min-h-10 cursor-pointer rounded-[8px] border border-gray-300 bg-white px-3.5 text-[13px] font-semibold text-gray-900 hover:bg-gray-50">{{ __('holiday.copy_next', ['year' => $year + 1]) }}</button>
            </div>

            <div role="table" class="flex flex-col">
                <div role="row" class="{{ $grid }} border-b border-gray-200 px-1 py-2 text-xs font-semibold text-gray-600">
                    <span role="columnheader">{{ __('holiday.col_date') }}</span>
                    <span role="columnheader">{{ __('holiday.col_name') }}</span>
                    <span role="columnheader">{{ __('holiday.col_type') }}</span>
                    <span role="columnheader" class="sr-only">{{ __('holiday.col_actions') }}</span>
                </div>
                @forelse ($rows as $h)
                    @php
                        $comp = $h->kind === HolidayKind::Compensatory;
                        $weekend = $h->holiday_date->isWeekend();
                        $needComp = ! $comp && $weekend && $h->compensatoryDay === null;
                    @endphp
                    @if ($editing === $h->id)
                        <div role="row" wire:key="h-{{ $h->id }}-edit" class="my-1.5 flex flex-col gap-2 rounded-[10px] border border-[#BFDBFE] bg-[#F8FAFF] p-3">
                            <div class="flex flex-wrap items-end gap-2.5">
                                <div class="flex flex-[1_1_150px] flex-col gap-1">
                                    <label for="sua-ngay-{{ $h->id }}" class="text-xs font-semibold text-gray-700">{{ __('holiday.col_date') }}</label>
                                    <input id="sua-ngay-{{ $h->id }}" type="date" wire:model="eDate" class="{{ $inputSm }} {{ $errors->has('eDate') ? 'border-[#DC2626]' : 'border-gray-300' }}">
                                </div>
                                <div class="flex flex-[3_1_220px] flex-col gap-1">
                                    <label for="sua-ten-{{ $h->id }}" class="text-xs font-semibold text-gray-700">{{ __('holiday.name_label') }}</label>
                                    <input id="sua-ten-{{ $h->id }}" type="text" wire:model="eName" maxlength="100" class="{{ $inputSm }} {{ $errors->has('eName') ? 'border-[#DC2626]' : 'border-gray-300' }}">
                                </div>
                                @unless ($comp)
                                    <label class="flex min-h-10 cursor-pointer items-center gap-2 text-[13px]">
                                        <input type="checkbox" wire:model="eRepeat" class="size-[18px]"> {{ __('holiday.repeat') }}
                                    </label>
                                @endunless
                                <div class="flex gap-1.5">
                                    <button type="button" wire:click="saveEdit" class="inline-flex min-h-10 cursor-pointer items-center rounded-[8px] bg-primary px-3.5 text-[13px] font-bold text-white hover:bg-[#1D4ED8]">{{ __('holiday.save') }}</button>
                                    <button type="button" wire:click="cancelEdit" class="{{ $btnSm }} min-h-10 border-gray-300 text-gray-800 hover:bg-gray-50">{{ __('holiday.cancel') }}</button>
                                </div>
                            </div>
                            @error('eDate') <span class="{{ $error }}">{{ $message }}</span> @enderror
                            @error('eName') <span class="{{ $error }}">{{ $message }}</span> @enderror
                            @if (! $comp && $h->compensatoryDay)
                                <span class="text-xs text-gray-600">{{ __('holiday.edit_keeps_comp') }}</span>
                            @endif
                        </div>
                    @else
                        <div role="row" wire:key="h-{{ $h->id }}" class="{{ $grid }} items-center border-b border-gray-100 px-1 py-2.5">
                            <span role="cell" class="flex flex-col gap-0.5">
                                <b class="text-sm">{{ $h->holiday_date->format('d/m/Y') }}</b>
                                <span class="text-xs {{ $weekend ? 'font-semibold text-[#92400E]' : 'text-gray-600' }}">{{ $this->weekday($h->holiday_date) }}</span>
                            </span>
                            <span role="cell" class="flex min-w-0 flex-col gap-[3px]">
                                <span class="text-sm font-semibold break-words">{{ $h->name }}</span>
                                @if ($comp && $h->compensates)
                                    <span class="text-xs leading-snug text-[#78350F]">{{ __('holiday.sub_comp', ['name' => $h->compensates->name, 'date' => $h->compensates->holiday_date->format('d/m/Y'), 'weekend' => $mWeekend]) }}</span>
                                @elseif (! $comp && $weekend && $h->compensatoryDay)
                                    <span class="text-xs leading-snug text-[#78350F]">{{ __('holiday.sub_has_comp', ['weekday' => $this->weekday($h->holiday_date), 'date' => $this->dayMonth($h->compensatoryDay->holiday_date)]) }}</span>
                                @elseif ($needComp)
                                    @php $suggest = \App\Actions\Holidays\ManageHolidays::suggestCompensatory($h); @endphp
                                    <span class="text-xs leading-snug font-semibold text-[#B91C1C]">{{ __('holiday.sub_need_comp', ['weekday' => $this->weekday($h->holiday_date)]) }}</span>
                                    <button type="button" wire:click="placeCompensatory({{ $h->id }})"
                                            class="inline-flex min-h-9 cursor-pointer items-center self-start rounded-[8px] bg-[#B45309] px-3 text-xs font-bold text-white hover:bg-[#92400E]">{{ __('holiday.place_comp', ['date' => $this->dayMonth(\Carbon\CarbonImmutable::parse($suggest))]) }}</button>
                                @endif
                            </span>
                            <span role="cell" class="justify-self-start rounded-full px-2.5 py-[3px] text-xs font-bold {{ $comp ? 'bg-[#FEF3C7] text-[#78350F]' : ($h->repeats_yearly ? 'bg-[#DBEAFE] text-[#1E3A8A]' : 'bg-gray-100 text-gray-700') }}">
                                {{ $comp ? __('holiday.type_comp') : ($h->repeats_yearly ? __('holiday.type_repeat') : __('holiday.type_once', ['year' => $year])) }}
                            </span>
                            <span role="cell" class="flex justify-end gap-1.5">
                                <button type="button" wire:click="editDay({{ $h->id }})" aria-label="{{ __('holiday.edit_label', ['name' => $h->name]) }}" class="{{ $btnSm }} border-gray-300 text-gray-900 hover:bg-gray-50">{{ __('holiday.edit') }}</button>
                                <button type="button" wire:click="removeDay({{ $h->id }})" aria-label="{{ __('holiday.delete_label', ['name' => $h->name]) }}"
                                        class="{{ $btnSm }} {{ $confirmingDelete === $h->id ? 'border-[#DC2626] bg-[#DC2626] text-white' : 'border-[#FCA5A5] text-[#B91C1C] hover:bg-[#FEF2F2]' }}">
                                    {{ $confirmingDelete === $h->id ? __('holiday.confirm_delete') : __('holiday.delete') }}
                                </button>
                            </span>
                        </div>
                    @endif
                @empty
                    <p class="px-1 py-6 text-center text-sm text-gray-600">{{ __('holiday.empty', ['year' => $year]) }}</p>
                @endforelse
            </div>
        </section>

        {{-- ============================== Thêm ngày lễ / nghỉ bù --}}
        <aside class="flex min-w-0 flex-[1_1_300px] flex-col gap-4">
            <form wire:submit="addDay" class="flex flex-col gap-3.5 rounded-[14px] border border-gray-200 bg-white px-5 py-[18px]">
                <h2 class="text-[17px] font-bold">{{ $isComp ? __('holiday.add_comp') : __('holiday.add_holiday') }}</h2>
                <div role="group" aria-label="{{ __('holiday.kind_label') }}" class="flex gap-1.5">
                    @foreach ([HolidayKind::Holiday->value => __('holiday.kind_holiday'), HolidayKind::Compensatory->value => __('holiday.kind_comp')] as $k => $label)
                        <button type="button" wire:click="selectKind('{{ $k }}')" aria-pressed="{{ $fKind === $k ? 'true' : 'false' }}"
                                class="min-h-10 flex-1 cursor-pointer rounded-[8px] border px-3 text-[13px] font-semibold {{ $toggle($fKind === $k) }}">{{ $label }}</button>
                    @endforeach
                </div>

                @if ($isComp)
                    <div class="flex flex-col gap-1.5">
                        <span class="text-[13px] font-semibold text-gray-700">{{ __('holiday.comp_for') }}</span>
                        @forelse ($targets as $t)
                            <button type="button" wire:click="selectTarget({{ $t->id }})" aria-pressed="{{ $fOf === $t->id ? 'true' : 'false' }}"
                                    class="flex min-h-11 cursor-pointer items-center justify-between gap-2 rounded-[8px] border bg-white px-3 text-left text-[13px] {{ $fOf === $t->id ? 'border-primary ring-1 ring-primary' : 'border-gray-300' }}">
                                <span class="font-semibold">{{ $t->name }}</span>
                                <span class="text-gray-600">{{ $this->dayMonth($t->holiday_date) }}</span>
                            </button>
                        @empty
                            <span class="text-[13px] text-gray-600">{{ __('holiday.no_targets', ['year' => $year]) }}</span>
                        @endforelse
                        @error('fOf') <span class="{{ $error }}">{{ $message }}</span> @enderror
                    </div>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="nl-ngay" class="text-[13px] font-semibold text-gray-700">{{ __('holiday.date_label') }}</label>
                    <input id="nl-ngay" type="date" wire:model.live="fDate" class="{{ $input }} {{ $errors->has('fDate') ? 'border-[#DC2626]' : 'border-gray-300' }}">
                    @error('fDate')
                        <span class="{{ $error }}">{{ $message }}</span>
                    @else
                        @if ($hintText)
                            <span class="text-xs {{ ['error' => 'font-semibold text-[#B91C1C]', 'warn' => 'text-[#92400E]', 'muted' => 'text-gray-600'][$hintKind] }}">{{ $hintText }}</span>
                        @endif
                    @enderror
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="nl-ten" class="text-[13px] font-semibold text-gray-700">{{ __('holiday.name_label') }}</label>
                    <input id="nl-ten" type="text" wire:model="fName" maxlength="100" placeholder="{{ $isComp ? __('holiday.name_placeholder_comp') : __('holiday.name_placeholder_holiday') }}"
                           class="{{ $input }} {{ $errors->has('fName') ? 'border-[#DC2626]' : 'border-gray-300' }}">
                    @error('fName') <span class="{{ $error }}">{{ $message }}</span> @enderror
                </div>
                @unless ($isComp)
                    <label class="flex cursor-pointer items-start gap-2.5">
                        <input type="checkbox" wire:model="fRepeat" class="mt-0.5 size-[18px] shrink-0">
                        <span class="flex flex-col gap-0.5">
                            <span class="text-sm font-semibold">{{ __('holiday.repeat') }}</span>
                            <span class="text-xs text-gray-600">{{ __('holiday.repeat_hint') }}</span>
                        </span>
                    </label>
                @endunless
                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-[10px] bg-primary px-5 text-sm font-bold text-white hover:bg-[#1D4ED8]">{{ $isComp ? __('holiday.add_comp') : __('holiday.add_holiday') }}</button>
            </form>

            <section class="flex flex-col gap-2 rounded-[14px] border border-gray-200 bg-white px-5 py-4">
                <h2 class="text-[15px] font-bold">{{ __('holiday.impact_title') }}</h2>
                <ul class="flex list-disc flex-col gap-1.5 pl-5 text-[13px] leading-normal text-gray-700">
                    @foreach (__('holiday.impact') as $line)
                        <li>{{ str_replace([':holiday', ':weekend'], [$mHoliday, $mWeekend], $line) }}</li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
</div>

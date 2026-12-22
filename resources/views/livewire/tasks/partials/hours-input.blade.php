{{--
    F-TSK-03 ô Ngày làm + Số giờ đã làm + dòng giải thích cách tính (theo thiết kế "5. Việc của tôi").
    Dùng trong khung cập nhật (không bắt buộc) và khung "chỉ nhập giờ" của việc đã báo hoàn thành.
    Không hiện tiền: Nhân viên không xem chi phí.
--}}
@php
    $inputClass = 'h-11 w-full rounded-[8px] border bg-white px-2.5 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
    $preview = $this->hoursPreview($workDate, $hours);
    $hasHours = trim($hours) !== '';
@endphp
<div class="flex flex-wrap items-end gap-3 rounded-[10px] border border-gray-200 bg-white p-3">
    <div class="flex min-w-[150px] flex-[1_1_150px] flex-col gap-1.5">
        <label for="ngay-lam" class="text-[13px] font-semibold text-gray-700">{{ __('time.work_date') }}</label>
        <x-date-input id="ngay-lam" :max="$this->today->toDateString()" wire:model.live="workDate"
               :aria-invalid="$errors->has('workDate') ? 'true' : null" :aria-describedby="$errors->has('workDate') ? 'ngay-lam-loi' : null"
               :class="$inputClass.' '.($errors->has('workDate') ? 'border-[#DC2626]' : 'border-gray-300')" />
    </div>
    <div class="flex min-w-[130px] flex-[1_1_130px] flex-col gap-1.5">
        <label for="so-gio" class="text-[13px] font-semibold text-gray-700">{{ __('time.hours') }}
            @if ($optional) <span class="font-normal text-gray-500">{{ __('time.hours_optional') }}</span> @endif
        </label>
        <input id="so-gio" type="text" inputmode="decimal" wire:model.live.debounce.400ms="hours" placeholder="{{ __('time.hours_placeholder') }}"
               @error('hours') aria-invalid="true" aria-describedby="so-gio-loi" @enderror
               class="{{ $inputClass }} @error('hours') border-[#DC2626] @else border-gray-300 @enderror">
    </div>
    <p aria-live="polite" class="m-0 min-w-0 flex-[3_1_260px] rounded-[8px] px-2.5 py-2 text-[13px] leading-normal {{ $hasHours ? 'bg-[#EFF6FF] text-[#1E3A8A]' : 'bg-gray-50 text-gray-600' }}">{{ $preview }}</p>
    @error('workDate') <span id="ngay-lam-loi" class="basis-full text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
    @error('hours') <span id="so-gio-loi" class="basis-full text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span> @enderror
</div>

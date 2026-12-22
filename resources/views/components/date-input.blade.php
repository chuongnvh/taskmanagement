{{--
    Ô nhập ngày dùng chung (KT-11): hiện và nhận ngày theo ngôn ngữ đang chọn
    (Tiếng Việt dd/mm/yyyy · English mm/dd/yyyy · 日本語 yyyy/mm/dd), không theo ngôn ngữ của trình duyệt
    như ô type="date". Lịch bật ra dùng thư viện flatpickr (resources/js/date-input.js).

    Giá trị gửi lên máy chủ vẫn là yyyy-mm-dd, nên quy tắc kiểm tra phía máy chủ giữ nguyên.

    Cách dùng: <x-date-input id="ngay" wire:model.live="workDate" :max="$today" :class="..." />
    - wire:model…  gắn vào khung bọc (x-modelable), các thuộc tính còn lại gắn vào ô chữ.
    - min, max     giới hạn ngày chọn được, dạng yyyy-mm-dd (không bắt buộc).
--}}
@props(['min' => null, 'max' => null])

@php
    $format = \App\Support\DateFormat::pattern('date');
    // Chữ mờ gợi ý cách gõ: d/m/Y → dd/mm/yyyy.
    $placeholder = strtr($format, ['d' => 'dd', 'm' => 'mm', 'Y' => 'yyyy']);
@endphp

<div class="contents"
     x-data="dateInput(@js(['format' => $format, 'locale' => app()->getLocale(), 'min' => $min, 'max' => $max]))"
     x-modelable="value"
     {{ $attributes->whereStartsWith('wire:model') }}>
    <input type="text" x-ref="input" inputmode="numeric" autocomplete="off" placeholder="{{ $placeholder }}"
           {{ $attributes->whereDoesntStartWith('wire:model') }}>
</div>

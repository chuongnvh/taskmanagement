{{--
    Trang tạm cho các mục chưa làm tới.
    Truyền $titleKey (mã chữ để dịch) hoặc $title (chữ có sẵn, ví dụ tên dự án), và $phase (giai đoạn sẽ làm).
    $actions (không bắt buộc): nút ở đầu trang, mỗi nút ['label', 'url', 'can' (Gate cần qua), 'primary'].
--}}
@php
    $pageTitle = isset($titleKey) ? __($titleKey) : $title;
    $actions = collect($actions ?? [])->filter(fn ($a) => ! isset($a['can']) || auth()->user()?->can($a['can']));
@endphp

<x-layouts::app :title="$pageTitle">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ $pageTitle }}</h1>
        @if ($actions->isNotEmpty())
            <div class="flex flex-wrap gap-2.5">
                @foreach ($actions as $action)
                    <a href="{{ $action['url'] }}"
                       class="inline-flex h-11 items-center rounded-[10px] px-[18px] text-sm font-bold {{ ($action['primary'] ?? false) ? 'bg-primary text-white hover:bg-[#1D4ED8]' : 'border border-gray-300 bg-white text-gray-900 hover:bg-gray-50' }}">
                        {{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </header>

    <section class="rounded-[14px] border border-gray-200 bg-white p-6">
        <p class="font-semibold">{{ __('common.placeholder_title') }}</p>
        <p class="mt-1 text-sm text-gray-600">{{ __('common.placeholder_body', ['phase' => $phase]) }}</p>
    </section>
</x-layouts::app>

{{-- Trang tạm cho các mục menu chưa làm tới (giai đoạn 0). --}}
<x-layouts::app :title="__($titleKey)">
    <header class="flex flex-col gap-1">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __($titleKey) }}</h1>
    </header>

    <section class="rounded-[14px] border border-gray-200 bg-white p-6">
        <p class="font-semibold">{{ __('common.placeholder_title') }}</p>
        <p class="mt-1 text-sm text-gray-600">{{ __('common.placeholder_body', ['phase' => $phase]) }}</p>
    </section>
</x-layouts::app>

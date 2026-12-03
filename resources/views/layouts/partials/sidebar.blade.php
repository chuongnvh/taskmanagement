{{--
    Menu trái theo bản thiết kế (Tổng quan, Việc của tôi…).

    Giai đoạn 0 chỉ là khung:
    - Chưa ẩn mục theo vai trò (giai đoạn 1 thêm kiểm tra quyền ở máy chủ và ẩn mục cho gọn).
    - Danh sách dự án để trống (giai đoạn 1–2 đọc từ bảng projects).
    - Phần người dùng và nút Đăng xuất chỉ hiện khi đã đăng nhập (giai đoạn 1).
    - Lịch và Báo cáo thuộc "Sau bản đầu": hiện mờ, kèm nhãn "Sắp có", không bấm được.
--}}
@php
    // Đường vẽ biểu tượng (SVG 24×24, nét 2px) lấy nguyên từ bản thiết kế.
    $items = [
        ['route' => 'overview', 'label' => 'nav.overview', 'icon' => '<path d="M3 12l9-8 9 8"/><path d="M5 10v10h14V10"/>'],
        ['route' => 'my-tasks', 'label' => 'nav.my_tasks', 'icon' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2h9"/>'],
        ['route' => null, 'label' => 'nav.calendar', 'icon' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>'],
        ['route' => null, 'label' => 'nav.reports', 'icon' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
        ['route' => 'users', 'label' => 'nav.users', 'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 010 7M18.5 14.8c1.6.8 2.7 2.6 3 5.2"/>'],
        ['route' => 'costs', 'label' => 'nav.costs', 'icon' => '<circle cx="12" cy="12" r="9"/><path d="M14.5 9a2.5 2 0 00-2.5-1.5c-1.7 0-2.8.9-2.8 2s1.1 1.7 2.8 2 2.8.9 2.8 2-1.1 2-2.8 2a2.6 2 0 01-2.6-1.5M12 6v1.5M12 16.5V18"/>'],
        ['route' => 'holidays', 'label' => 'nav.holidays', 'icon' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M12 13.5l.9 1.8 2 .3-1.4 1.4.3 2-1.8-.9-1.8.9.3-2-1.4-1.4 2-.3z"/>'],
    ];

    $itemClass = 'flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm';
@endphp

<nav aria-label="{{ __('nav.main') }}" class="flex flex-[1_1_220px] flex-col gap-7 bg-gray-900 px-4 py-6 text-gray-50">
    {{-- Logo: tên sản phẩm lấy từ APP_NAME, không viết cứng tên công ty. --}}
    <a href="{{ route('overview') }}" class="flex items-center gap-2.5 px-2">
        <span class="flex size-[34px] items-center justify-center rounded-[9px] bg-primary">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
        </span>
        <span class="text-lg font-bold tracking-[-0.01em]">{{ config('app.name') }}</span>
    </a>

    <div class="flex flex-col gap-1">
        @foreach ($items as $item)
            @php
                $icon = '<svg aria-hidden="true" class="shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$item['icon'].'</svg>';
            @endphp

            @if ($item['route'] === null)
                <span aria-disabled="true" class="{{ $itemClass }} cursor-not-allowed font-medium text-gray-300 opacity-50">
                    {!! $icon !!}
                    <span class="flex-1">{{ __($item['label']) }}</span>
                    <span class="rounded-full bg-gray-800 px-2 py-0.5 text-[11px] font-semibold text-gray-400">{{ __('nav.coming_soon') }}</span>
                </span>
            @else
                @php($active = request()->routeIs($item['route']))
                <a href="{{ route($item['route']) }}"
                   @if ($active) aria-current="page" @endif
                   class="{{ $itemClass }} {{ $active ? 'bg-gray-800 font-semibold text-white' : 'font-medium text-gray-300 hover:bg-gray-800/60 hover:text-white' }}">
                    {!! $icon !!}
                    {{ __($item['label']) }}
                </a>
            @endif
        @endforeach
    </div>

    <div class="flex flex-col gap-1">
        <p class="mb-1.5 px-3 text-xs font-semibold tracking-[0.06em] text-gray-400 uppercase">{{ __('nav.projects') }}</p>
        <p class="px-3 text-sm text-gray-400">{{ __('nav.projects_empty') }}</p>
    </div>

    {{-- Chuyển ngôn ngữ: mỗi nút là một form POST nhỏ (có mã CSRF), không cần JavaScript. --}}
    <div role="group" aria-label="{{ __('nav.language') }}" class="mt-auto flex gap-1 rounded-[10px] bg-gray-800 p-1">
        @foreach (config('gonviec.locales') as $code => $label)
            @php($current = app()->getLocale() === $code)
            <form method="POST" action="{{ route('locale.update', $code) }}" class="flex flex-1">
                @csrf
                <button type="submit" lang="{{ $code }}" aria-pressed="{{ $current ? 'true' : 'false' }}"
                        class="min-h-9 flex-1 cursor-pointer rounded-[7px] text-[13px] {{ $current ? 'bg-white font-bold text-gray-900' : 'font-semibold text-gray-300 hover:text-white' }}">
                    {{ $label }}
                </button>
            </form>
        @endforeach
    </div>
</nav>

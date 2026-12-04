{{--
    Khung chung của mọi trang sau khi đăng nhập: menu trái + phần nội dung.
    Dùng: <x-layouts::app :title="__('nav.overview')"> … </x-layouts::app>

    Co giãn theo bản thiết kế: menu (cơ sở 220px) và nội dung (cơ sở 560px) cùng nằm trong
    một hàng flex-wrap. Màn hình hẹp hơn khoảng 780px thì nội dung tự xuống dòng,
    menu nằm trên. Nội dung có min-w-0 để không đẩy ra thanh cuộn ngang.
--}}
@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-page font-sans text-gray-900 antialiased">
    <div class="flex min-h-screen flex-wrap">
        @include('layouts.partials.sidebar')

        <main class="flex min-w-0 flex-[999_1_560px] flex-col gap-6 px-8 pt-7 pb-10">
            {{-- Quản lý chưa bật xác minh 2 bước: thanh nhắc ở mọi trang, không có nút đóng (F-AUTH-01). --}}
            @if (auth()->user()?->isAdmin() && ! auth()->user()->hasTwoFactorEnabled() && ! request()->routeIs('security'))
                <div role="alert" class="flex flex-wrap items-center gap-3 rounded-[10px] border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3 text-sm text-[#78350F]">
                    <svg aria-hidden="true" class="shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3z"/><path d="M12 9v4M12 16h.01"/></svg>
                    <span class="flex-1">{{ __('security.banner') }}</span>
                    <a href="{{ route('security') }}" class="inline-flex min-h-9 items-center rounded-lg bg-[#78350F] px-3 text-[13px] font-semibold text-white hover:bg-[#92400E]">{{ __('security.banner_action') }}</a>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    {{-- Livewire kèm sẵn Alpine.js; không cài Alpine riêng để tránh chạy hai bản. --}}
    @livewireScripts
</body>
</html>

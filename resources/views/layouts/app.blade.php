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
            {{ $slot }}
        </main>
    </div>

    {{-- Livewire kèm sẵn Alpine.js; không cài Alpine riêng để tránh chạy hai bản. --}}
    @livewireScripts
</body>
</html>

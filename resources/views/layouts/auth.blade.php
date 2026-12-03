{{--
    Khung các trang chưa đăng nhập (Đăng nhập; sau này: xác minh 2 bước, quên mật khẩu, kích hoạt).
    Theo bản thiết kế: nửa trái nền tối giới thiệu, nửa phải là biểu mẫu và nút chuyển ngôn ngữ.
    Dùng: <x-layouts::auth :title="__('login.page_title')"> … </x-layouts::auth>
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
        <section aria-label="{{ __('login.intro') }}" class="flex flex-[1_1_420px] flex-col justify-between gap-10 bg-gray-900 p-12 text-gray-50">
            <div class="flex items-center gap-3">
                <span class="flex size-[42px] items-center justify-center rounded-[11px] bg-primary">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
                </span>
                <span class="text-[22px] font-bold tracking-[-0.01em]">{{ config('app.name') }}</span>
            </div>

            <div class="flex max-w-[460px] flex-col gap-[18px]">
                <h2 class="text-[34px] leading-tight font-bold tracking-[-0.02em]">{{ __('login.tagline') }}</h2>
                <ul class="flex flex-col gap-3 text-[15px] leading-normal text-gray-300">
                    @foreach (['point_admin', 'point_pm', 'point_member'] as $point)
                        <li class="flex gap-2.5">
                            <svg aria-hidden="true" class="mt-[3px] shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#60A5FA" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
                            {{ __('login.'.$point) }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <span class="text-[13px] text-gray-400">{{ __('login.help') }}</span>
        </section>

        <main class="flex flex-[1_1_480px] flex-col items-center gap-6 px-8 pt-6 pb-12">
            <div role="group" aria-label="{{ __('nav.language') }}" class="flex gap-1 self-end rounded-[10px] border border-gray-200 bg-white p-1">
                @foreach (config('gonviec.locale_names') as $code => $label)
                    @php($current = app()->getLocale() === $code)
                    <form method="POST" action="{{ route('locale.update', $code) }}">
                        @csrf
                        <button type="submit" lang="{{ $code }}" aria-pressed="{{ $current ? 'true' : 'false' }}"
                                class="min-h-9 cursor-pointer rounded-[7px] px-3 text-[13px] {{ $current ? 'bg-gray-900 font-bold text-white' : 'font-semibold text-gray-700 hover:bg-gray-100' }}">
                            {{ $label }}
                        </button>
                    </form>
                @endforeach
            </div>

            <div class="flex w-full max-w-[420px] flex-auto flex-col justify-center gap-[22px]">
                {{ $slot }}
            </div>
        </main>
    </div>

    @livewireScripts
</body>
</html>

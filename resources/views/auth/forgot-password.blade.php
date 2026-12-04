{{--
    F-AUTH-02 Quên mật khẩu: nhập email, gửi link đặt lại (Fortify "password.email").
    Sau khi gửi luôn báo cùng một câu, dù email có trong hệ thống hay không.
--}}
<x-layouts::auth :title="__('account.forgot.title')">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-[18px]">
        @csrf

        <div class="flex flex-col gap-1.5">
            <h1 class="text-[26px] font-bold">{{ __('account.forgot.title') }}</h1>
            <p class="text-sm leading-normal text-gray-600">{{ __('account.forgot.intro', ['minutes' => config('auth.passwords.users.expire')]) }}</p>
        </div>

        @if (session('status'))
            <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm leading-normal text-[#14532D]">
                {{ session('status') }} {{ __('account.forgot.sent_hint') }}
            </p>
        @endif

        <div class="flex flex-col gap-1.5">
            <label for="email" class="text-[13px] font-semibold text-gray-700">{{ __('login.email') }}</label>
            <input id="email" name="email" type="email" autocomplete="username" required autofocus
                   value="{{ old('email') }}" placeholder="{{ __('login.email_placeholder') }}"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   class="h-12 rounded-[10px] border bg-white px-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none @error('email') border-[#DC2626] @else border-gray-300 @enderror">
            @error('email')
                <span id="email-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="h-[50px] cursor-pointer rounded-[10px] bg-primary text-[15px] font-bold text-white hover:bg-[#1D4ED8]">
            {{ __('account.forgot.submit') }}
        </button>

        <a href="{{ route('login') }}" class="flex min-h-10 items-center text-[13px] font-semibold text-gray-700 hover:underline">{{ __('account.forgot.back') }}</a>
    </form>
</x-layouts::auth>

{{--
    F-AUTH-01 Đăng nhập. Biểu mẫu gửi tới route "login" của Fortify.
    Lỗi đăng nhập (sai email/mật khẩu, bị khóa, sai quá 5 lần) hiện trong hộp thông báo phía trên,
    theo bản thiết kế: vàng cho "tài khoản bị khóa", đỏ cho lỗi khác. Email đã nhập được giữ lại.
--}}
<x-layouts::auth :title="__('login.page_title')">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-[18px]" novalidate>
        @csrf

        <div class="flex flex-col gap-1.5">
            <h1 class="text-[28px] font-bold tracking-[-0.02em]">{{ __('login.heading') }}</h1>
            <p class="text-sm text-gray-600">{{ __('login.subheading') }}</p>
        </div>

        {{-- Ví dụ: "Mật khẩu của bạn đã được đặt lại." sau khi đặt mật khẩu mới (F-AUTH-02). --}}
        @if (session('status') && ! $errors->any())
            <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm leading-normal text-[#14532D]">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            @php($locked = $errors->first('email') === __('auth.locked'))
            <div role="alert" class="flex gap-2.5 rounded-[10px] border px-3.5 py-3 text-sm leading-normal {{ $locked ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#78350F]' : 'border-[#FCA5A5] bg-[#FEF2F2] text-[#7F1D1D]' }}">
                <svg aria-hidden="true" class="mt-0.5 shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                <span>{{ $errors->first('email') ?: $errors->first() }}</span>
            </div>
        @endif

        <div class="flex flex-col gap-1.5">
            <label for="email" class="text-[13px] font-semibold text-gray-700">{{ __('login.email') }}</label>
            <input id="email" name="email" type="email" autocomplete="username" required autofocus
                   value="{{ old('email') }}" placeholder="{{ __('login.email_placeholder') }}"
                   @if ($errors->any()) aria-invalid="true" @endif
                   class="h-12 rounded-[10px] border bg-white px-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none {{ $errors->any() ? 'border-[#DC2626]' : 'border-gray-300' }}">
        </div>

        <div class="flex flex-col gap-1.5" x-data="{ shown: false }">
            <div class="flex items-center justify-between">
                <label for="password" class="text-[13px] font-semibold text-gray-700">{{ __('login.password') }}</label>
                {{-- Quên mật khẩu (F-AUTH-02). --}}
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="min-h-8 text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('login.forgot') }}</a>
                @endif
            </div>
            <div class="relative flex items-center">
                <input id="password" name="password" type="password" x-bind:type="shown ? 'text' : 'password'"
                       autocomplete="current-password" required
                       class="h-12 w-full rounded-[10px] border border-gray-300 bg-white pr-[52px] pl-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
                <button type="button" x-on:click="shown = !shown"
                        x-bind:aria-pressed="shown.toString()"
                        x-bind:aria-label="shown ? @js(__('login.hide_password')) : @js(__('login.show_password'))"
                        aria-label="{{ __('login.show_password') }}" aria-pressed="false"
                        class="absolute right-1 flex h-10 w-11 cursor-pointer items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
                        <path x-show="shown" x-cloak d="M3 3l18 18"/>
                    </svg>
                </button>
            </div>
        </div>

        <label class="flex min-h-10 cursor-pointer items-center gap-2.5 text-sm text-gray-700">
            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-[18px] accent-primary">
            {{ __('login.remember') }}
        </label>

        <button type="submit" class="h-[50px] cursor-pointer rounded-[10px] bg-primary text-[15px] font-bold text-white hover:bg-[#1D4ED8]">
            {{ __('login.submit') }}
        </button>

        {{-- Kích hoạt cần link trong thư mời; liên kết này mở trang hướng dẫn (F-AUTH-02). --}}
        <p class="text-center text-[13px] text-gray-600">
            {{ __('login.first_time') }}
            <a href="{{ route('invitation.help') }}" class="font-semibold text-[#1D4ED8] hover:underline">{{ __('login.activate') }}</a>
        </p>
    </form>
</x-layouts::auth>

{{--
    Nhập lại mật khẩu trước khi vào trang cài đặt bảo mật (Fortify "password.confirm").
    Sau khi đúng mật khẩu, quay về trang định mở; không hỏi lại trong 3 giờ (auth.password_timeout).
--}}
<x-layouts::auth :title="__('security.confirm_password.title')">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-[18px]">
        @csrf

        <div class="flex flex-col gap-1.5">
            <h1 class="text-[26px] font-bold">{{ __('security.confirm_password.title') }}</h1>
            <p class="text-sm leading-normal text-gray-600">{{ __('security.confirm_password.intro') }}</p>
        </div>

        <div class="flex flex-col gap-1.5" x-data="{ shown: false }">
            <label for="password" class="text-[13px] font-semibold text-gray-700">{{ __('login.password') }}</label>
            <div class="relative flex items-center">
                <input id="password" name="password" type="password" x-bind:type="shown ? 'text' : 'password'"
                       autocomplete="current-password" required autofocus
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                       class="h-12 w-full rounded-[10px] border bg-white pr-[52px] pl-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none @error('password') border-[#DC2626] @else border-gray-300 @enderror">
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
            @error('password')
                <span id="password-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="h-[50px] cursor-pointer rounded-[10px] bg-primary text-[15px] font-bold text-white hover:bg-[#1D4ED8]">
            {{ __('security.confirm_password.submit') }}
        </button>

        <a href="{{ url()->previous() === url()->current() ? route('home') : url()->previous() }}"
           class="flex min-h-10 items-center text-[13px] font-semibold text-gray-700 hover:underline">{{ __('security.confirm_password.back') }}</a>
    </form>
</x-layouts::auth>

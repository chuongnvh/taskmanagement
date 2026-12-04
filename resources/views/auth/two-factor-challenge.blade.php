{{--
    F-AUTH-01 Xác minh 2 bước khi đăng nhập (Quản lý đã bật). Gửi tới route "two-factor.login" của Fortify.
    Mặc định nhập mã 6 số từ ứng dụng xác thực; bấm "Dùng mã dự phòng" để nhập mã dự phòng.
    Không có nút "Gửi lại mã" vì mã lấy từ ứng dụng trên điện thoại, không gửi qua email.
--}}
<x-layouts::auth :title="__('security.title')">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-[18px]"
          x-data="{ recovery: @js($errors->has('recovery_code')) }">
        @csrf

        <div class="flex flex-col gap-1.5">
            <h1 class="text-[26px] font-bold">{{ __('security.title') }}</h1>
            <p class="text-sm leading-normal text-gray-600" x-show="!recovery">{{ __('security.challenge.intro') }}</p>
            <p class="text-sm leading-normal text-gray-600" x-show="recovery" x-cloak>{{ __('security.challenge.recovery_intro') }}</p>
        </div>

        <div class="flex flex-col gap-1.5" x-show="!recovery">
            <label for="code" class="text-[13px] font-semibold text-gray-700">{{ __('security.code') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                   placeholder="••••••" autofocus x-bind:disabled="recovery"
                   @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                   class="h-[52px] rounded-[10px] border bg-white px-3.5 text-center text-[22px] tracking-[0.4em] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none @error('code') border-[#DC2626] @else border-gray-300 @enderror">
            @error('code')
                <span id="code-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5" x-show="recovery" x-cloak>
            <label for="recovery_code" class="text-[13px] font-semibold text-gray-700">{{ __('security.challenge.recovery_code') }}</label>
            <input id="recovery_code" name="recovery_code" type="text" autocomplete="one-time-code"
                   x-bind:disabled="!recovery"
                   @error('recovery_code') aria-invalid="true" aria-describedby="recovery-error" @enderror
                   class="h-12 rounded-[10px] border bg-white px-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none @error('recovery_code') border-[#DC2626] @else border-gray-300 @enderror">
            @error('recovery_code')
                <span id="recovery-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="h-[50px] cursor-pointer rounded-[10px] bg-primary text-[15px] font-bold text-white hover:bg-[#1D4ED8]">
            {{ __('security.challenge.submit') }}
        </button>

        <div class="flex justify-between gap-2.5">
            <a href="{{ route('login') }}" class="flex min-h-10 items-center text-[13px] font-semibold text-gray-700 hover:underline">{{ __('security.challenge.back') }}</a>
            <button type="button" x-on:click="recovery = !recovery" class="min-h-10 cursor-pointer text-[13px] font-semibold text-[#1D4ED8] hover:underline">
                <span x-show="!recovery">{{ __('security.challenge.use_recovery') }}</span>
                <span x-show="recovery" x-cloak>{{ __('security.challenge.use_app') }}</span>
            </button>
        </div>
    </form>
</x-layouts::auth>

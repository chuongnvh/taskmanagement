{{--
    F-AUTH-02 Đặt mật khẩu mới từ link trong thư (Fortify "password.update").
    Link hiệu lực 60 phút, dùng một lần; sai hoặc hết hạn thì Fortify báo lỗi ở ô email.
--}}
<x-layouts::auth :title="__('account.reset.title')">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-[18px]">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <input type="hidden" name="email" value="{{ old('email', $request->email) }}">

        <div class="flex flex-col gap-1.5">
            <h1 class="text-[26px] font-bold">{{ __('account.reset.title') }}</h1>
            <p class="text-sm leading-normal text-gray-600">{{ __('account.reset.intro', ['email' => old('email', $request->email)]) }}</p>
        </div>

        @error('email')
            <div role="alert" class="rounded-[10px] border border-[#FCA5A5] bg-[#FEF2F2] px-3.5 py-3 text-sm leading-normal text-[#7F1D1D]">
                {{ $message }}
                <a href="{{ route('password.request') }}" class="font-semibold underline">{{ __('account.forgot.title') }}</a>
            </div>
        @enderror

        <x-password-fields />

        <button type="submit" class="h-[50px] cursor-pointer rounded-[10px] bg-primary text-[15px] font-bold text-white hover:bg-[#1D4ED8]">
            {{ __('account.reset.submit') }}
        </button>

        <a href="{{ route('login') }}" class="flex min-h-10 items-center text-[13px] font-semibold text-gray-700 hover:underline">{{ __('account.forgot.back') }}</a>
    </form>
</x-layouts::auth>

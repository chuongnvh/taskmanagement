{{--
    F-AUTH-02 Kích hoạt tài khoản: mở link trong thư mời, đặt mật khẩu lần đầu, rồi vào hệ thống.
--}}
<x-layouts::auth :title="__('account.invite.title')">
    <form method="POST" action="{{ route('invitation.store', ['token' => $token]) }}" class="flex flex-col gap-[18px]">
        @csrf

        <div class="flex flex-col gap-1.5">
            <h1 class="text-[26px] font-bold">{{ __('account.invite.title') }}</h1>
            <p class="text-sm leading-normal text-gray-600">
                {{ __('account.invite.intro', ['app' => config('app.name')]) }}
                <strong class="font-semibold whitespace-nowrap text-gray-900">{{ $invitation->email }}</strong>{{ __('account.invite.intro_end') }}
            </p>
        </div>

        <x-password-fields />

        <button type="submit" class="h-[50px] cursor-pointer rounded-[10px] bg-primary text-[15px] font-bold text-white hover:bg-[#1D4ED8]">
            {{ __('account.invite.submit') }}
        </button>

        <a href="{{ route('login') }}" class="flex min-h-10 items-center justify-center text-[13px] font-semibold text-[#1D4ED8] hover:underline">{{ __('account.invite.other_account') }}</a>
    </form>
</x-layouts::auth>

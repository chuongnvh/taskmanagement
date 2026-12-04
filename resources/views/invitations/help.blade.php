{{--
    Bấm "Kích hoạt tài khoản" ở trang Đăng nhập: kích hoạt cần mã trong link của thư mời,
    nên trang này chỉ hướng dẫn mở thư mời (không có chức năng gửi lại thư).
--}}
<x-layouts::auth :title="__('account.invite.title')">
    <div class="flex flex-col gap-[18px]">
        <h1 class="text-[26px] font-bold">{{ __('account.invite.title') }}</h1>

        <div class="flex flex-col gap-3 text-sm leading-normal text-gray-700">
            <p>{{ __('account.invite.help_intro') }}</p>
            <p>{{ __('account.invite.help_valid', ['days' => \App\Actions\Auth\InviteUser::VALID_DAYS]) }}</p>
            <p>{{ __('account.invite.help_expired') }}</p>
        </div>

        <a href="{{ route('login') }}" class="flex min-h-10 items-center text-[13px] font-semibold text-gray-700 hover:underline">{{ __('account.forgot.back') }}</a>
    </div>
</x-layouts::auth>

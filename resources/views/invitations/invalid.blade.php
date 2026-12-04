{{-- Link kích hoạt không dùng được: $problem = invalid | used | expired. --}}
<x-layouts::auth :title="__('account.invite.invalid_title')">
    <div class="flex flex-col gap-[18px]">
        <h1 class="text-[26px] font-bold">{{ __('account.invite.invalid_title') }}</h1>

        <p role="alert" class="rounded-[10px] border px-3.5 py-3 text-sm leading-normal {{ $problem === 'used' ? 'border-[#BBF7D0] bg-[#F0FDF4] text-[#14532D]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#78350F]' }}">
            {{ __('account.invite.'.$problem) }}
        </p>

        <a href="{{ route('login') }}" class="flex h-[50px] items-center justify-center rounded-[10px] bg-primary text-[15px] font-bold text-white hover:bg-[#1D4ED8]">
            {{ __('login.submit') }}
        </a>
    </div>
</x-layouts::auth>

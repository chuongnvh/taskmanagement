{{--
    Trang cài xác minh 2 bước của Quản lý (F-AUTH-01). Vào trang phải nhập lại mật khẩu.
    Ba trạng thái:
    1. Chưa bật: nút "Bật xác minh 2 bước".
    2. Đang cài (đã có khóa, chưa xác nhận): mã QR + khóa dạng chữ + ô nhập mã 6 số để xác nhận; nút hủy.
    3. Đang bật: ngày bật, mã dự phòng (chỉ hiện ngay sau khi bật hoặc tạo mới), tạo mã mới, tắt.
    Các nút gửi tới route của Fortify (two-factor.*), Fortify quay lại trang này kèm session('status').
--}}
@php
    $user = auth()->user();
    $status = session('status');
    $enabled = $user->hasTwoFactorEnabled();
    $pending = ! $enabled && $user->two_factor_secret !== null;
    $showCodes = $enabled && in_array($status, ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true);
    $flash = match ($status) {
        'two-factor-authentication-confirmed' => __('security.flash.enabled'),
        'two-factor-authentication-disabled' => __('security.flash.disabled'),
        'recovery-codes-generated' => __('security.flash.regenerated'),
        default => null,
    };
    $buttonPrimary = 'inline-flex h-11 cursor-pointer items-center justify-center rounded-[10px] bg-primary px-[18px] text-sm font-bold text-white hover:bg-[#1D4ED8]';
    $buttonSecondary = 'inline-flex h-11 cursor-pointer items-center justify-center rounded-[10px] border border-gray-300 bg-white px-[18px] text-sm font-semibold text-gray-900 hover:bg-gray-50';
@endphp

<x-layouts::app :title="__('security.title')">
    <header class="flex flex-col gap-1">
        <h1 class="text-[30px] font-bold tracking-[-0.02em]">{{ __('security.title') }}</h1>
        <p class="max-w-[640px] text-sm text-gray-600">{{ __('security.intro') }}</p>
    </header>

    @if ($flash)
        <p role="status" class="rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-3 text-sm text-[#14532D]">{{ $flash }}</p>
    @endif

    <section class="flex max-w-[720px] flex-col gap-5 rounded-[14px] border border-gray-200 bg-white p-6">
        <div class="flex items-center gap-3">
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $enabled ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-gray-200 text-gray-700' }}">
                {{ $enabled ? __('security.status_on') : __('security.status_off') }}
            </span>
            @if ($enabled)
                <span class="text-sm text-gray-600">
                    {{ __('security.enabled_since', ['date' => $user->two_factor_confirmed_at->timezone(\App\Models\CompanySetting::timezone())->format('d/m/Y')]) }}
                </span>
            @endif
        </div>

        {{-- 1. Chưa bật --}}
        @if (! $enabled && ! $pending)
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button type="submit" class="{{ $buttonPrimary }}">{{ __('security.enable') }}</button>
            </form>
        @endif

        {{-- 2. Đang cài: quét mã QR rồi nhập mã để xác nhận --}}
        @if ($pending)
            <div class="flex flex-col gap-4">
                <h2 class="text-lg font-bold">{{ __('security.setup_title') }}</h2>
                <p class="text-sm text-gray-700">1. {{ __('security.setup_step1') }}</p>
                <div class="w-fit rounded-[10px] border border-gray-200 bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <p class="text-sm text-gray-700">
                    {{ __('security.setup_manual') }}
                    <code class="ml-1 rounded bg-gray-100 px-2 py-1 font-mono text-[13px] break-all">{{ decrypt($user->two_factor_secret) }}</code>
                </p>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-col gap-2">
                    @csrf
                    <label for="code" class="text-sm text-gray-700">2. {{ __('security.setup_step2') }}</label>
                    <div class="flex flex-wrap items-start gap-3">
                        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus
                               placeholder="••••••"
                               @error('code', 'confirmTwoFactorAuthentication') aria-invalid="true" aria-describedby="code-error" @enderror
                               class="h-11 w-40 rounded-[10px] border bg-white px-3.5 text-center text-lg tracking-[0.3em] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none @error('code', 'confirmTwoFactorAuthentication') border-[#DC2626] @else border-gray-300 @enderror">
                        <button type="submit" class="{{ $buttonPrimary }}">{{ __('security.confirm') }}</button>
                    </div>
                    @error('code', 'confirmTwoFactorAuthentication')
                        <span id="code-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span>
                    @enderror
                </form>

                <form method="POST" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="{{ $buttonSecondary }}">{{ __('security.cancel') }}</button>
                </form>
            </div>
        @endif

        {{-- 3. Đang bật --}}
        @if ($enabled)
            <div class="flex flex-col gap-3">
                <h2 class="text-lg font-bold">{{ __('security.recovery_title') }}</h2>
                <p class="text-sm text-gray-700">{{ __('security.recovery_intro') }}</p>

                @if ($showCodes)
                    @php($codes = $user->recoveryCodes())
                    <div x-data="{ copied: false }" class="flex flex-col gap-3 rounded-[10px] border border-[#FDE68A] bg-[#FFFBEB] p-4">
                        <p class="text-sm font-semibold text-[#78350F]">{{ __('security.recovery_once') }}</p>
                        <ul class="grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-2 font-mono text-sm">
                            @foreach ($codes as $code)
                                <li class="rounded bg-white px-2 py-1">{{ $code }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="{{ $buttonSecondary }} w-fit"
                                x-on:click="navigator.clipboard.writeText(@js(implode("\n", $codes))); copied = true">
                            <span x-show="!copied">{{ __('security.copy') }}</span>
                            <span x-show="copied" x-cloak>{{ __('security.copied') }}</span>
                        </button>
                    </div>
                @endif

                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <button type="submit" class="{{ $buttonSecondary }}">{{ __('security.regenerate') }}</button>
                    <span class="text-[13px] text-gray-600">{{ __('security.regenerate_hint') }}</span>
                </form>
            </div>

            <div class="flex flex-col gap-2 border-t border-gray-200 pt-5">
                {{-- Thao tác nguy hiểm: hỏi xác nhận lần hai. --}}
                <form method="POST" action="{{ route('two-factor.disable') }}"
                      x-data x-on:submit="if (! confirm(@js(__('security.disable_confirm')))) $event.preventDefault()">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-[10px] border border-[#FCA5A5] bg-white px-[18px] text-sm font-semibold text-[#B91C1C] hover:bg-[#FEF2F2]">
                        {{ __('security.disable') }}
                    </button>
                </form>
                <p class="text-[13px] text-gray-600">{{ __('security.disable_hint') }}</p>
            </div>
        @endif
    </section>
</x-layouts::app>

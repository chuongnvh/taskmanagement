{{--
    Hai ô "Mật khẩu mới" và "Nhập lại mật khẩu" dùng chung (đặt lại mật khẩu, kích hoạt tài khoản).
    Điều kiện mật khẩu hiện ngay khi gõ (F-AUTH-02): ít nhất 8 ký tự, có chữ số, có chữ in hoa, nhập lại khớp.
    Máy chủ vẫn kiểm tra lại bằng Password::defaults() (AppServiceProvider).
--}}
@php
    $rules = [
        'length' => __('account.password.rule_length'),
        'number' => __('account.password.rule_number'),
        'upper' => __('account.password.rule_upper'),
        'match' => __('account.password.rule_match'),
    ];
    $inputClass = 'h-12 w-full rounded-[10px] border bg-white px-3.5 text-[15px] focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none';
@endphp

<div class="flex flex-col gap-[18px]"
     x-data="{
        password: '',
        confirmation: '',
        get ok() {
            return {
                length: this.password.length >= 8,
                number: /\d/.test(this.password),
                upper: /\p{Lu}/u.test(this.password),
                match: this.password !== '' && this.password === this.confirmation,
            };
        },
     }">
    <div class="flex flex-col gap-1.5">
        <label for="password" class="text-[13px] font-semibold text-gray-700">{{ __('account.password.new') }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required autofocus
               x-model="password" aria-describedby="password-rules @error('password') password-error @enderror"
               @error('password') aria-invalid="true" @enderror
               class="{{ $inputClass }} @error('password') border-[#DC2626] @else border-gray-300 @enderror">
        @error('password')
            <span id="password-error" class="text-[13px] font-semibold text-[#B91C1C]">{{ $message }}</span>
        @enderror
    </div>

    <div class="flex flex-col gap-1.5">
        <label for="password_confirmation" class="text-[13px] font-semibold text-gray-700">{{ __('account.password.confirm') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
               x-model="confirmation"
               x-bind:class="confirmation !== '' && !ok.match ? 'border-[#DC2626]' : 'border-gray-300'"
               class="{{ $inputClass }} border-gray-300">
        <span x-show="confirmation !== '' && !ok.match" x-cloak class="text-[13px] font-semibold text-[#B91C1C]">{{ __('account.password.mismatch') }}</span>
    </div>

    <div id="password-rules" class="flex flex-col gap-1.5 rounded-[10px] border border-gray-200 bg-white px-3.5 py-3">
        <p class="text-[13px] font-semibold text-gray-700">{{ __('account.password.rules') }}</p>
        <ul class="grid grid-cols-2 gap-x-4 gap-y-1 text-[13px]">
            @foreach ($rules as $key => $label)
                <li class="flex items-center gap-2" x-bind:class="ok.{{ $key }} ? 'text-[#15803D]' : 'text-gray-600'">
                    <svg aria-hidden="true" class="shrink-0" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path x-show="ok.{{ $key }}" d="M5 12l5 5L20 7"/>
                        <circle x-show="!ok.{{ $key }}" cx="12" cy="12" r="8"/>
                    </svg>
                    <span>{{ $label }}</span>
                    <span class="sr-only" x-text="ok.{{ $key }} ? '✓' : ''"></span>
                </li>
            @endforeach
        </ul>
    </div>
</div>

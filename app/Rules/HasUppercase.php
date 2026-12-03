<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Mật khẩu phải có ít nhất một chữ in hoa (F-AUTH-02).
 * Không dùng mixedCase() của Laravel vì quy tắc đó đòi thêm chữ thường, đặc tả không yêu cầu.
 */
class HasUppercase implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/\p{Lu}/u', $value)) {
            $fail('validation.password.uppercase')->translate();
        }
    }
}

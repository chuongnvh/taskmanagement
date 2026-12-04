<?php

namespace App\Actions\Auth;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/**
 * Đặt mật khẩu mới từ link "Quên mật khẩu" (F-AUTH-02).
 * Fortify đã kiểm tra link (đúng, còn hạn 60 phút) trước khi gọi; link bị xóa sau khi dùng.
 */
class ResetUserPassword implements ResetsUserPasswords
{
    /** @param array<string, string> $input */
    public function reset(User $user, array $input): void
    {
        // Chỉ tài khoản đang hoạt động: tài khoản chờ kích hoạt đi qua thư mời, tài khoản bị khóa không đăng nhập được.
        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        Validator::make($input, [
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ])->validate();

        $user->forceFill(['password' => $input['password']])->save();

        ActivityLog::record('user.password_reset', $user, actor: $user);
    }
}

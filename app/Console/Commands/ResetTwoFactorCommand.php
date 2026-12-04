<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

/**
 * Tắt xác minh 2 bước của một tài khoản khi Quản lý mất cả điện thoại lẫn mã dự phòng.
 * Chỉ người có quyền chạy lệnh trên máy chủ mới dùng được. Có ghi nhật ký.
 * Sau khi tắt, người đó đăng nhập bằng mật khẩu, thấy thanh nhắc và bật lại trên điện thoại mới.
 */
class ResetTwoFactorCommand extends Command
{
    protected $signature = 'gonviec:reset-2fa
        {email : Email của tài khoản cần tắt xác minh 2 bước}
        {--force : Không hỏi xác nhận}';

    protected $description = 'Tắt xác minh 2 bước của một tài khoản (khi mất điện thoại và mã dự phòng)';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->components->error(__('security.reset.not_found'));

            return self::FAILURE;
        }

        if ($user->two_factor_secret === null) {
            $this->components->info(__('security.reset.not_enabled', ['email' => $user->email]));

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! confirm(__('security.reset.confirm', ['name' => $user->full_name, 'email' => $user->email]), default: false)) {
            return self::FAILURE;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        ActivityLog::record('user.2fa_reset', $user, ['by' => 'console']);

        $this->components->info(__('security.reset.done', ['email' => $user->email]));

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Cài đặt lần đầu cho một công ty: tên công ty + tài khoản Quản lý đầu tiên.
 *
 * Chạy sau "php artisan migrate". Từ chối chạy khi đã có Quản lý (tránh tạo thêm quyền quản trị
 * bằng dòng lệnh khi hệ thống đang dùng). Có thể truyền sẵn giá trị qua tùy chọn để chạy không hỏi.
 */
class InstallCommand extends Command
{
    protected $signature = 'gonviec:install
        {--company= : Tên công ty}
        {--name= : Họ tên Quản lý đầu tiên}
        {--email= : Email Quản lý đầu tiên}
        {--password= : Mật khẩu (nên nhập khi được hỏi để không lưu vào lịch sử dòng lệnh)}';

    protected $description = 'Cài đặt lần đầu: nhập tên công ty và tạo tài khoản Quản lý đầu tiên';

    public function handle(): int
    {
        // Vai trò có sẵn cần có trước để kiểm tra "đã có Quản lý chưa".
        $this->callSilently('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $adminRole = Role::byCode(RoleCode::Admin);

        if (User::where('role_id', $adminRole->id)->exists()) {
            $this->components->error(__('install.already_installed'));

            return self::FAILURE;
        }

        $data = [
            'company_name' => $this->option('company') ?? text(__('install.ask_company'), required: true),
            'full_name' => $this->option('name') ?? text(__('install.ask_name'), required: true),
            'email' => $this->option('email') ?? text(__('install.ask_email'), required: true),
            'password' => $this->option('password') ?? password(__('install.ask_password'), required: true, hint: __('install.password_hint')),
        ];
        $data['password_confirmation'] = $this->option('password') ?? password(__('install.ask_password_again'), required: true);
        $data['email'] = mb_strtolower(trim($data['email']));

        $validator = Validator::make($data, [
            'company_name' => ['required', 'string', 'max:150'],
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data, $adminRole) {
            $settings = CompanySetting::query()->first();

            if ($settings) {
                $settings->update(['name' => $data['company_name']]);
            } else {
                CompanySetting::create(['name' => $data['company_name']]);
            }

            $admin = User::create([
                'email' => $data['email'],
                'full_name' => $data['full_name'],
                'password' => $data['password'],
                'role_id' => $adminRole->id,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
                'locale' => 'vi',
            ]);

            ActivityLog::record('system.install', $admin, ['company_name' => $data['company_name']]);
        });

        $this->components->info(__('install.done', ['email' => $data['email']]));

        return self::SUCCESS;
    }
}

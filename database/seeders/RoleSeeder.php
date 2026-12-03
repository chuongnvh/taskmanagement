<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * 4 vai trò có sẵn. Dùng cả khi cài thật (gonviec:install) lẫn dữ liệu mẫu.
 * Chạy nhiều lần không sinh dòng trùng.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleCode::cases() as $code) {
            Role::updateOrCreate(
                ['code' => $code->value],
                ['name_key' => 'role.'.$code->value, 'is_system' => true],
            );
        }
    }
}

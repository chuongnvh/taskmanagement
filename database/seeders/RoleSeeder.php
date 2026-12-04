<?php

namespace Database\Seeders;

use App\Enums\PermissionCode;
use App\Enums\RoleCode;
use App\Models\Permission;
use App\Models\Role;
use App\Support\RolePermissions;
use Illuminate\Database\Seeder;

/**
 * 4 vai trò có sẵn và bảng quyền cố định (đặc tả F-USR-01, phương án B).
 * Dùng cả khi cài thật (gonviec:install) lẫn dữ liệu mẫu. Chạy nhiều lần không sinh dòng trùng;
 * chạy lại sẽ đưa bảng quyền về đúng đặc tả.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [];
        foreach (RoleCode::cases() as $code) {
            $roles[$code->value] = Role::updateOrCreate(
                ['code' => $code->value],
                ['name_key' => 'role.'.$code->value, 'is_system' => true],
            );
        }

        $grants = array_fill_keys(array_keys($roles), []);

        foreach (PermissionCode::cases() as $code) {
            $permission = Permission::updateOrCreate(
                ['code' => $code->value],
                ['group_code' => $code->group(), 'name_key' => $code->nameKey()],
            );

            foreach ($code->defaultRoles() as $role) {
                $grants[$role->value][] = $permission->id;
            }
        }

        foreach ($roles as $code => $role) {
            $role->permissions()->sync($grants[$code]);
        }

        RolePermissions::flush();
    }
}

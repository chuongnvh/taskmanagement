<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Chỗ đọc bảng quyền duy nhất: vai trò nào có những mã quyền nào (role_permissions).
 * Lưu bộ nhớ đệm để không truy vấn mỗi lần kiểm tra; gọi flush() khi bảng quyền thay đổi
 * (seeder, hoặc màn hình chỉnh bảng quyền nếu sau này mở).
 */
class RolePermissions
{
    private const CACHE_KEY = 'gonviec.role_permissions';

    /** @return array<int, list<string>> mã vai trò (id) → danh sách mã quyền */
    public static function map(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->get(['role_permissions.role_id', 'permissions.code'])
            ->groupBy('role_id')
            ->map(fn ($rows) => $rows->pluck('code')->all())
            ->all());
    }

    public static function roleHas(int $roleId, string $code): bool
    {
        return in_array($code, self::map()[$roleId] ?? [], true);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

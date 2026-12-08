<?php

namespace App\Support;

use App\Enums\ChangeLevel;

/**
 * Gợi ý mã quá trình (F-PRJ-03): quá trình đầu tiên là v1.0; mức "Lớn" tăng số đầu (v1.3 → v2.0),
 * các mức khác tăng số sau (v1.0 → v1.1). Mã gợi ý trùng mã đã có thì tăng tiếp.
 * Quản lý luôn sửa được mã gợi ý.
 */
class ProcessCode
{
    /** Chữ, số, dấu chấm, gạch ngang, gạch dưới (mã nằm trong đường dẫn, ví dụ /projects/WEB/processes/v1.1). */
    public const PATTERN = '/^[A-Za-z0-9._-]{1,20}$/';

    /** Mã không được dùng vì trùng đường dẫn của trang Mở quá trình mới. */
    public const RESERVED = ['new'];

    /**
     * @param  string|null  $last  Mã của quá trình liền trước (null = chưa có quá trình nào).
     * @param  array<int, string>  $existing  Các mã đã có trong dự án.
     */
    public static function suggest(?string $last, ChangeLevel $level, array $existing = []): string
    {
        if ($last === null) {
            $major = 1;
            $minor = 0;
        } elseif (preg_match('/^v?(\d+)\.(\d+)/i', $last, $m)) {
            [$major, $minor] = self::next((int) $m[1], (int) $m[2], $level);
        } else {
            return ''; // Mã cũ không theo dạng số, để Quản lý tự nhập.
        }

        $existing = array_map('mb_strtolower', $existing);
        while (in_array("v{$major}.{$minor}", $existing, true)) {
            [$major, $minor] = self::next($major, $minor, $level);
        }

        return "v{$major}.{$minor}";
    }

    /** @return array{0: int, 1: int} */
    private static function next(int $major, int $minor, ChangeLevel $level): array
    {
        return $level === ChangeLevel::Major ? [$major + 1, 0] : [$major, $minor + 1];
    }
}

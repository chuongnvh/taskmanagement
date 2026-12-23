<?php

namespace App\Support;

use App\Enums\RoleCode;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Lang;

/**
 * Ghép câu hiển thị cho một dòng nhật ký hoạt động (lang/vi/activity.php), dùng chung cho trang
 * "Nhật ký hoạt động" và "Hoạt động gần đây" ở trang Nhân viên.
 * - Tham số lấy từ cột data; ngày theo định dạng ngôn ngữ, giờ theo Hours::format, tiền theo Money::format.
 * - Câu có chỗ trống mà dòng nhật ký cũ không có dữ liệu thì điền "—" (không hiện ":tên" thô).
 * - Loại thao tác chưa có câu thì hiện mã gốc.
 */
class ActivityText
{
    public static function describe(ActivityLog $log): string
    {
        $key = 'activity.'.$log->action;
        if (! Lang::has($key)) {
            return $log->action;
        }

        $params = self::params($log);
        preg_match_all('/:([a-z_]+)/', Lang::get($key, [], 'vi'), $m);
        foreach ($m[1] as $name) {
            $params[$name] ??= '—';
        }

        return __($key, $params);
    }

    private static function params(ActivityLog $log): array
    {
        $data = $log->data ?? [];

        // Ngày lễ: sửa lấy giá trị sau khi sửa.
        if ($log->action === 'holiday.update') {
            $data = ($data['after'] ?? []) + $data;
        }

        $params = [];
        foreach ($data as $name => $value) {
            if (is_scalar($value)) {
                $params[$name] = (string) $value;
            }
        }

        foreach (['work_date', 'date', 'from', 'to'] as $name) {
            if (! empty($params[$name])) {
                $params[$name] = DateFormat::date($params[$name]);
            }
        }
        if (isset($params['hours'])) {
            $params['hours'] = Hours::format($params['hours']);
        }

        switch ($log->action) {
            case 'user.role_change':
                $params['before'] = RoleCode::tryFrom($data['before'] ?? '')?->label() ?? '—';
                $params['after'] = RoleCode::tryFrom($data['after'] ?? '')?->label() ?? '—';
                break;
            case 'holiday.copy':
                $params['count'] = (string) count($data['dates'] ?? []);
                break;
            case 'rate.create':
            case 'rate.update':
            case 'rate.delete':
                $params['person'] = User::find($data['user_id'] ?? 0)?->full_name ?? '—';
                $rate = $data['hourly_rate'] ?? $data['after']['rate'] ?? $data['before']['rate'] ?? null;
                $params['rate'] = $rate !== null ? Money::format((int) $rate) : '—';
                break;
        }

        return $params;
    }
}

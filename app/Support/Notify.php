<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Gửi thông báo (F-NTF-01) từ các lớp xử lý: Notify::send($người_nhận, 'task.assigned', [...], $đường_dẫn, $người_làm).
 * - Bỏ người tự làm thao tác (không báo cho chính mình), bỏ trùng, bỏ người không tồn tại.
 * - Gửi sau khi giao dịch cơ sở dữ liệu lưu xong (DB::afterCommit): thao tác bị hủy thì không có thông báo.
 */
class Notify
{
    /**
     * @param  User|int|iterable<User|int|null>|null  $recipients
     * @param  string  $path  đường dẫn trong ứng dụng, ví dụ route('my-tasks', [...], false)
     */
    public static function send(mixed $recipients, string $type, array $params, string $path, ?User $actor = null): void
    {
        $ids = collect(is_iterable($recipients) ? $recipients : [$recipients])
            ->map(fn ($r) => $r instanceof User ? $r->id : $r)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $actor !== null && $id === (int) $actor->id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return;
        }

        DB::afterCommit(function () use ($ids, $type, $params, $path) {
            Notification::send(User::query()->whereKey($ids)->get(), new AppNotification($type, $params, $path));
        });
    }
}

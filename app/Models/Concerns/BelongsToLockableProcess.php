<?php

namespace App\Models\Concerns;

use App\Exceptions\ProcessLockedException;
use App\Models\Process;

/**
 * Quy tắc database.md số 1: quá trình đã đóng (processes.locked_at có giá trị) thì mọi thao tác
 * thêm, sửa, xóa dữ liệu con của nó bị từ chối. Dùng cho model có process_id (tasks, requirements…).
 * Đây là chốt chặn cuối ở tầng dữ liệu; giao diện và Policy vẫn kiểm tra trước để báo lỗi dễ hiểu.
 */
trait BelongsToLockableProcess
{
    protected static function bootBelongsToLockableProcess(): void
    {
        $guard = function ($model) {
            $process = Process::query()->find($model->process_id ?? $model->getOriginal('process_id'));

            if ($process?->isLocked()) {
                throw new ProcessLockedException($process);
            }
        };

        static::creating($guard);
        static::updating($guard);
        static::deleting($guard);
    }
}

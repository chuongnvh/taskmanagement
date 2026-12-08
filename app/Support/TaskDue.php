<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Models\CompanySetting;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Tính "còn bao nhiêu ngày / quá hạn bao nhiêu ngày" của một việc, dùng chung cho Bảng phân công việc
 * và Việc của tôi. Mọi phép trừ ngày dùng ngày thuần để không lệch giữa "hôm nay" theo giờ công ty
 * và ngày lưu kiểu DATE.
 */
class TaskDue
{
    /** Sắp đến hạn: còn ≤ 3 ngày (đặc tả F-TSK-02). */
    public const SOON_DAYS = 3;

    /** Hôm nay theo múi giờ công ty, dạng ngày thuần. */
    public static function today(): CarbonImmutable
    {
        return self::day(CarbonImmutable::now(CompanySetting::timezone()));
    }

    /** Ngày thuần (00:00, múi giờ mặc định) từ một ngày hoặc chuỗi Y-m-d. */
    public static function day(CarbonInterface|string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value instanceof CarbonInterface ? $value->toDateString() : $value);
    }

    /** Số ngày từ hôm nay đến hạn chót; âm = đã quá hạn. */
    public static function daysLeft(Task $task, CarbonImmutable $today): int
    {
        return (int) $today->diffInDays(self::day($task->due_date));
    }

    /**
     * Chữ và sắc thái hiển thị hạn chót.
     *
     * @return array{text: string, tone: string} tone: late | review_late | soon | normal | done | cancelled
     */
    public static function info(Task $task, CarbonImmutable $today): array
    {
        if ($task->status === TaskStatus::Done) {
            return ['text' => __('board.due.done'), 'tone' => 'done'];
        }
        if ($task->status === TaskStatus::Cancelled) {
            return ['text' => __('board.due.cancelled'), 'tone' => 'cancelled'];
        }

        $days = self::daysLeft($task, $today);

        if ($days < 0) {
            return $task->status === TaskStatus::Review
                ? ['text' => __('board.due.review_late', ['days' => -$days]), 'tone' => 'review_late']
                : ['text' => __('board.due.late', ['days' => -$days]), 'tone' => 'late'];
        }

        return match (true) {
            $days === 0 => ['text' => __('board.due.today'), 'tone' => 'soon'],
            $days <= 2 => ['text' => __('board.due.left', ['days' => $days]), 'tone' => 'soon'],
            default => ['text' => __('board.due.left', ['days' => $days]), 'tone' => 'normal'],
        };
    }
}

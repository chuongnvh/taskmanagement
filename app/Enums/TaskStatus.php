<?php

namespace App\Enums;

/**
 * 6 trạng thái công việc, thống nhất cho mọi màn hình (đặc tả F-TSK-01, database.md mục 5).
 * Cách chuyển trạng thái: bảng "Trạng thái công việc" trong database.md (làm ở bước 2e, giai đoạn 3).
 */
enum TaskStatus: string
{
    case Todo = 'todo';           // Chưa làm
    case Doing = 'doing';         // Đang làm
    case Review = 'review';       // Đã làm, chờ kiểm tra
    case Rework = 'rework';       // Lỗi, sửa lại
    case Done = 'done';           // Hoàn thành
    case Cancelled = 'cancelled'; // Hủy

    public function label(): string
    {
        return __('task.status.'.$this->value);
    }

    /** Trạng thái có thể bị tính trễ hạn khi qua hạn chót (Chưa làm, Đang làm, Lỗi sửa lại). */
    public function canBeOverdue(): bool
    {
        return in_array($this, [self::Todo, self::Doing, self::Rework], true);
    }

    /** Còn dở: mọi trạng thái trừ Hoàn thành và Hủy. */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Done, self::Cancelled], true);
    }

    /**
     * Trạng thái khi chỉ biết % tiến độ (mở lại việc Hủy, người làm cập nhật %):
     * 0% Chưa làm, 1–99% Đang làm, 100% Đã làm chờ kiểm tra.
     */
    public static function fromProgress(int $pct): self
    {
        return match (true) {
            $pct <= 0 => self::Todo,
            $pct >= 100 => self::Review,
            default => self::Doing,
        };
    }
}

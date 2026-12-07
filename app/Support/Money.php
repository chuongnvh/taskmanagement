<?php

namespace App\Support;

use App\Models\CompanySetting;

/**
 * Định dạng tiền theo loại tiền của cả hệ thống (KT-09, company_settings.currency).
 * Tiền luôn là số nguyên (BIGINT): VND và JPY đều không có số lẻ.
 * Mọi màn hình hiển thị tiền dùng lớp này, không viết cứng ký hiệu "₫" trong giao diện.
 */
class Money
{
    /** Loại tiền hiện tại của công ty: VND (mặc định) hoặc JPY. */
    public static function currency(): string
    {
        return once(fn () => CompanySetting::query()->value('currency') ?? 'VND');
    }

    /** Ví dụ VND: "1.250.000 ₫"; JPY: "¥1,250,000". */
    public static function format(int $amount, ?string $currency = null): string
    {
        return match ($currency ?? self::currency()) {
            'JPY' => '¥'.number_format($amount, 0, '.', ','),
            default => number_format($amount, 0, ',', '.').' ₫',
        };
    }

    /** Ký hiệu đặt cạnh ô nhập tiền, ví dụ "₫" hoặc "¥". */
    public static function symbol(?string $currency = null): string
    {
        return match ($currency ?? self::currency()) {
            'JPY' => '¥',
            default => '₫',
        };
    }
}

<?php

namespace App\Actions\Time;

use App\Enums\PermissionCode;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\EmployeeRate;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Once;
use Illuminate\Validation\ValidationException;

/**
 * F-COST-01: đổi loại tiền của cả hệ thống (VND hoặc JPY), chỉ Quản lý.
 * Chỉ đổi được khi CHƯA có dữ liệu tiền (tính cả dòng đã xóa mềm) vì hệ thống không quy đổi tỷ giá.
 * Ghi nhật ký currency.change.
 */
class ChangeCurrency
{
    public const CURRENCIES = ['VND', 'JPY'];

    /** Đã có dữ liệu tiền: đơn giá, giờ làm, hoặc dự án có ngân sách (kể cả đã xóa mềm). */
    public static function hasMoneyData(): bool
    {
        return EmployeeRate::withTrashed()->exists()
            || TimeEntry::withTrashed()->exists()
            || Project::withTrashed()->where('budget_amount', '>', 0)->exists();
    }

    public function handle(User $actor, string $currency): void
    {
        Gate::forUser($actor)->authorize(PermissionCode::AdminManage->value);
        if (! in_array($currency, self::CURRENCIES, true)) {
            throw ValidationException::withMessages(['currency' => __('costs.errors.currency_invalid')]);
        }

        DB::transaction(function () use ($actor, $currency) {
            $settings = CompanySetting::query()->lockForUpdate()->firstOrFail();
            if ($settings->currency === $currency) {
                return;
            }
            if (self::hasMoneyData()) {
                throw ValidationException::withMessages(['currency' => __('costs.currency_locked')]);
            }

            $before = $settings->currency;
            $settings->update(['currency' => $currency]);
            ActivityLog::record('currency.change', $settings, ['before' => $before, 'after' => $currency], actor: $actor);
        });

        // Money::currency() nhớ giá trị trong một lần chạy: xóa để màn hình hiện loại tiền mới ngay.
        Once::flush();
    }
}

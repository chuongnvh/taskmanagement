<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Đếm số ngày làm việc trong một khoảng ngày (đặc tả F-TSK-01: trọng số công việc).
 *
 * Ngày làm việc = Thứ Hai đến Thứ Sáu, trừ ngày lễ và ngày nghỉ bù trong bảng holidays.
 * Tính cả ngày đầu và ngày cuối. Kết quả tối thiểu là 1 (việc làm trong một ngày nghỉ vẫn có trọng số 1).
 * Mỗi năm có dòng ngày lễ riêng (cờ "lặp lại hằng năm" chỉ dùng khi sao chép), nên chỉ đọc đúng holiday_date.
 */
class WorkingDays
{
    public static function count(CarbonInterface|string $start, CarbonInterface|string $end): int
    {
        $start = CarbonImmutable::parse($start)->startOfDay();
        $end = CarbonImmutable::parse($end)->startOfDay();

        if ($end->lessThan($start)) {
            return 1;
        }

        $holidays = collect(self::holidayDates($start, $end))->flip();

        $days = 0;
        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            if (! $day->isWeekend() && ! $holidays->has($day->toDateString())) {
                $days++;
            }
        }

        return max(1, $days);
    }

    /**
     * Ngày lễ và ngày nghỉ bù trong khoảng (dạng Y-m-d), ví dụ để tô nền ngày nghỉ trên biểu đồ Gantt.
     *
     * @return array<int, string>
     */
    public static function holidayDates(CarbonInterface|string $start, CarbonInterface|string $end): array
    {
        return DB::table('holidays')
            ->whereBetween('holiday_date', [
                CarbonImmutable::parse($start)->toDateString(),
                CarbonImmutable::parse($end)->toDateString(),
            ])
            ->pluck('holiday_date')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->all();
    }
}

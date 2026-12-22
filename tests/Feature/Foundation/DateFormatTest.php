<?php

use App\Models\CompanySetting;
use App\Models\Holiday;
use App\Models\User;
use App\Support\DateFormat;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

/*
| Định dạng ngày theo ngôn ngữ (đặc tả mục "Ngày giờ", KT-11):
| Tiếng Việt dd/mm/yyyy · English mm/dd/yyyy · 日本語 yyyy/mm/dd.
*/

dataset('ngôn ngữ', [
    'Tiếng Việt' => ['vi', '10/12/2026', '10/12/2026 14:30', '10/12', '12/2026', 'dd/mm/yyyy'],
    'English' => ['en', '12/10/2026', '12/10/2026 14:30', '12/10', '12/2026', 'mm/dd/yyyy'],
    '日本語' => ['ja', '2026/12/10', '2026/12/10 14:30', '12/10', '2026/12', 'yyyy/mm/dd'],
]);

test('định dạng ngày theo ngôn ngữ đang chọn', function (string $locale, string $date, string $dateTime, string $dayMonth, string $month) {
    app()->setLocale($locale);
    $d = Carbon::parse('2026-12-10 14:30');

    expect(DateFormat::date($d))->toBe($date)
        ->and(DateFormat::dateTime($d))->toBe($dateTime)
        ->and(DateFormat::dayMonth($d))->toBe($dayMonth)
        ->and(DateFormat::month($d))->toBe($month)
        // Cách gọi ngắn trên đối tượng ngày, cho cả Carbon và CarbonImmutable.
        ->and($d->localDate())->toBe($date)
        ->and(CarbonImmutable::parse('2026-12-10 14:30')->localDateTime())->toBe($dateTime)
        ->and(CarbonImmutable::parse('2026-12-10')->localDayMonth())->toBe($dayMonth)
        ->and($d->localMonth())->toBe($month)
        // Chuỗi yyyy-mm-dd cũng nhận; không có ngày thì trả null.
        ->and(DateFormat::date('2026-12-10'))->toBe($date)
        ->and(DateFormat::date(null))->toBeNull();
})->with('ngôn ngữ');

test('ngôn ngữ lạ dùng định dạng tiếng Việt', function () {
    expect(DateFormat::pattern('date', 'fr'))->toBe('d/m/Y');
});

test('trang hiện ngày và ô nhập ngày theo ngôn ngữ của người dùng', function (string $locale, string $date, string $dateTime, string $dayMonth, string $month, string $placeholder) {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    Holiday::create(['holiday_date' => '2026-12-10', 'name' => 'Ngày thử', 'repeats_yearly' => false]);
    $admin = User::factory()->admin()->create(['locale' => $locale]);

    $this->actingAs($admin)->get(route('holidays', ['nam' => 2026]))
        ->assertOk()
        ->assertSee($date)
        // Ô nhập ngày là ô chữ theo mẫu của ngôn ngữ, không còn ô type="date" của trình duyệt.
        ->assertSee('placeholder="'.$placeholder.'"', false)
        ->assertDontSee('type="date"', false);
})->with('ngôn ngữ');

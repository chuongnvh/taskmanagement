<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/*
| Rà soát bảo mật GĐ6: tiêu đề bảo mật trên mọi trang, giới hạn Quên mật khẩu theo IP.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('mọi trang gửi kèm tiêu đề chống nhúng khung và đoán kiểu tệp', function () {
    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Strict-Transport-Security');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get('/overview')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

it('chạy HTTPS thì bắt trình duyệt luôn dùng HTTPS', function () {
    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

it('Quên mật khẩu: một địa chỉ IP gửi quá 5 lần mỗi phút thì bị chặn, kể cả với email khác nhau', function () {
    Notification::fake();
    RateLimiter::clear('forgot-password:127.0.0.1');

    foreach (range(1, 5) as $i) {
        $this->from('/forgot-password')->post('/forgot-password', ['email' => "nguoi{$i}@congty.vn"])
            ->assertSessionHasNoErrors();
    }

    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nguoi6@congty.vn'])
        ->assertRedirect('/forgot-password')
        ->assertSessionHasErrors(['email' => 'Vui lòng chờ một lát rồi thử lại.']);

    // Địa chỉ IP khác vẫn gửi được.
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
        ->from('/forgot-password')->post('/forgot-password', ['email' => 'nguoi6@congty.vn'])
        ->assertSessionHasNoErrors();

    // Hết một phút thì gửi lại được.
    $this->travel(61)->seconds();
    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nguoi7@congty.vn'])
        ->assertSessionHasNoErrors();
});

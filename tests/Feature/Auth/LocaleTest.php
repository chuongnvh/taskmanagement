<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;

/*
| F-AUTH-03: ngôn ngữ nhớ theo từng người dùng (users.locale), dùng được trên mọi máy.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

it('đang đăng nhập mà đổi ngôn ngữ thì lưu vào hồ sơ người dùng', function () {
    $user = User::factory()->create(['locale' => 'vi']);

    $this->actingAs($user)->from('/my-tasks')->post('/locale/en')->assertRedirect('/my-tasks');

    expect($user->fresh()->locale)->toBe('en');
    $this->get('/my-tasks')->assertSee('<html lang="en">', escape: false);
});

it('đăng nhập ở máy khác vẫn dùng ngôn ngữ đã chọn', function () {
    User::factory()->create(['email' => 'an@congty.vn', 'locale' => 'ja']);

    // Phiên mới (máy khác): trang Đăng nhập theo mặc định tiếng Việt.
    $this->get('/login')->assertSee('<html lang="vi">', escape: false);

    $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123']);
    $this->get('/my-tasks')->assertSee('<html lang="ja">', escape: false);
});

it('ngôn ngữ của người dùng ưu tiên hơn lựa chọn ở trang Đăng nhập', function () {
    User::factory()->create(['email' => 'an@congty.vn', 'locale' => 'vi']);

    $this->post('/locale/en');
    $this->get('/login')->assertSee('<html lang="en">', escape: false);

    $this->post('/login', ['email' => 'an@congty.vn', 'password' => 'Matkhau@123']);
    $this->get('/my-tasks')->assertSee('<html lang="vi">', escape: false);
});

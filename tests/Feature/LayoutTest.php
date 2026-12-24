<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;

/*
| Khung giao diện chung (menu trái, trang tạm, chuyển ngôn ngữ), xem với tài khoản Quản lý.
| Phân quyền theo vai trò nằm ở tests/Feature/Auth/AccessTest.php.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->actingAs(User::factory()->admin()->create(['full_name' => 'Nguyễn Văn An', 'email' => 'an@congty.vn']));
});

dataset('trang tạm', [
    'Tổng quan' => ['/overview', 'Tổng quan'],
    'Việc của tôi' => ['/my-tasks', 'Việc của tôi'],
    'Nhân viên và phân quyền' => ['/users', 'Nhân viên và phân quyền'],
    'Quản lý chi phí' => ['/costs', 'Quản lý chi phí'],
    'Thiết lập ngày lễ' => ['/holidays', 'Thiết lập ngày lễ'],
]);

it('mở được trang tạm, có tiêu đề đúng và đánh dấu mục menu đang chọn', function (string $url, string $title) {
    $response = $this->get($url)->assertOk();

    $response->assertSee('<title>'.$title.' · '.config('app.name').'</title>', escape: false);

    // Đúng một mục menu có aria-current="page", và đó là mục của trang này.
    $html = $response->getContent();
    expect(substr_count($html, 'aria-current="page"'))->toBe(1);
    expect($html)->toMatch('/aria-current="page"[^>]*>\s*<svg[\s\S]*?<\/svg>\s*'.preg_quote($title, '/').'\s*</');
})->with('trang tạm');

it('menu trái có đủ các mục theo thiết kế, đúng thứ tự', function () {
    $this->get('/overview')->assertSeeInOrder([
        config('app.name'),
        'Tổng quan',
        'Việc của tôi',
        'Lịch',
        'Báo cáo',
        'Nhân viên và phân quyền',
        'Quản lý chi phí',
        'Thiết lập ngày lễ',
        'Dự án',
        'VI', '日本語', 'EN',
        'Nguyễn Văn An', 'an@congty.vn', 'Đăng xuất',
    ]);
});

it('hiện chữ viết tắt họ tên ở khối người dùng', function () {
    $this->get('/overview')->assertSee('>NA</span>', escape: false);
});

it('Lịch và Báo cáo hiện mờ, có nhãn Sắp có và không bấm được', function () {
    $html = $this->get('/overview')->getContent();

    expect(substr_count($html, 'aria-disabled="true"'))->toBe(2);
    expect(substr_count($html, 'Sắp có'))->toBe(2);
});

it('mặc định hiển thị tiếng Việt', function () {
    $this->get('/overview')->assertSee('<html lang="vi">', escape: false);
});

it('đổi ngôn ngữ thì lưu vào phiên làm việc, quay lại trang cũ và đổi thuộc tính lang', function () {
    $this->from('/costs')
        ->post('/locale/ja')
        ->assertRedirect('/costs')
        ->assertSessionHas('locale', 'ja');

    // Chưa có bản dịch tiếng Nhật: chữ hiện tiếng Việt (ngôn ngữ dự phòng), nhưng trang mang lang="ja".
    $this->get('/costs')
        ->assertSee('<html lang="ja">', escape: false)
        ->assertSee('Quản lý chi phí');
});

it('từ chối mã ngôn ngữ không hỗ trợ', function () {
    $this->post('/locale/fr')->assertNotFound();
    $this->get('/overview')->assertSee('<html lang="vi">', escape: false);
});

<?php

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\RoleCode;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/*
| Phân quyền vào màn hình theo vai trò và theo dự án (KT-06), kiểm tra ở máy chủ:
| gõ thẳng đường dẫn khi không có quyền thì bị từ chối (403).
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

dataset('quyền theo trang', [
    //                    trang         admin  pm     member guest
    'Tổng quan' => ['/overview', 200, 200, 200, 403],
    'Việc của tôi' => ['/my-tasks', 200, 200, 200, 403],
    'Nhân viên và phân quyền' => ['/users', 200, 403, 403, 403],
    'Quản lý chi phí' => ['/costs', 200, 200, 403, 403],
    'Thiết lập ngày lễ' => ['/holidays', 200, 403, 403, 403],
    'Dự án của tôi' => ['/my-projects', 200, 200, 200, 200],
]);

it('mỗi vai trò chỉ vào được trang mình có quyền', function (string $url, int $admin, int $pm, int $member, int $guest) {
    $expected = ['admin' => $admin, 'pm' => $pm, 'member' => $member, 'guest' => $guest];

    foreach ($expected as $role => $status) {
        $user = User::factory()->role(RoleCode::from($role))->create();

        $this->actingAs($user)->get($url)->assertStatus($status);
    }
})->with('quyền theo trang');

it('menu chỉ hiện mục người dùng được vào', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get('/my-tasks')
        ->assertSee('Tổng quan')->assertSee('Việc của tôi')
        ->assertDontSee('Nhân viên và phân quyền')->assertDontSee('Quản lý chi phí')->assertDontSee('Thiết lập ngày lễ');

    $pm = User::factory()->pm()->create();
    $this->actingAs($pm)->get('/overview')
        ->assertSee('Quản lý chi phí')
        ->assertDontSee('Nhân viên và phân quyền')->assertDontSee('Thiết lập ngày lễ');
});

it('Khách không thấy các mục quản lý, Lịch, Báo cáo', function () {
    $guest = User::factory()->guest()->create();

    $html = $this->actingAs($guest)->get('/my-projects')->getContent();

    expect($html)->not->toContain('Tổng quan')
        ->not->toContain('Việc của tôi')
        ->not->toContain('Sắp có');
});

describe('quyền theo dự án', function () {
    beforeEach(function () {
        $this->web = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
        $this->appProject = Project::factory()->create(['code' => 'APP', 'name' => 'Ứng dụng nội bộ']);
    });

    it('Quản lý xem được mọi dự án', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/projects/WEB')->assertOk()->assertSee('Ra mắt website');
        $this->actingAs($admin)->get('/projects/APP')->assertOk();
    });

    it('người khác chỉ xem được dự án có tên mình', function (string $role) {
        $user = User::factory()->role(RoleCode::from($role))->create();
        $this->web->members()->attach($user, ['project_role' => ProjectRole::Member]);

        $this->actingAs($user)->get('/projects/WEB')->assertOk();
        $this->actingAs($user)->get('/projects/APP')->assertForbidden();
    })->with(['pm', 'member', 'guest']);

    it('dự án không tồn tại hoặc đã xóa trả về 404', function () {
        $admin = User::factory()->admin()->create();
        $this->appProject->delete();

        $this->actingAs($admin)->get('/projects/KHONGCO')->assertNotFound();
        $this->actingAs($admin)->get('/projects/APP')->assertNotFound();
    });

    it('menu chỉ liệt kê dự án người dùng tham gia, Quản lý thấy tất cả', function () {
        $member = User::factory()->create();
        $this->web->members()->attach($member, ['project_role' => ProjectRole::Member]);

        $this->actingAs($member)->get('/my-tasks')->assertSee('Ra mắt website')->assertDontSee('Ứng dụng nội bộ');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/overview')->assertSee('Ra mắt website')->assertSee('Ứng dụng nội bộ');
    });

    it('dự án đã xong có nhãn Đã xong và xếp sau dự án đang làm', function () {
        $admin = User::factory()->admin()->create();
        $this->web->update(['status' => ProjectStatus::Done]);

        $this->actingAs($admin)->get('/overview')->assertSeeInOrder(['Ứng dụng nội bộ', 'Ra mắt website', 'Đã xong']);
    });
});

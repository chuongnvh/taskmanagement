<?php

use App\Auth\LoginRateLimiter;
use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/*
| F-AUTH-01 Đăng nhập bằng email và mật khẩu.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

const MAT_KHAU = 'Matkhau@123';

function dangNhap(string $email, string $password = MAT_KHAU, array $extra = [])
{
    return test()->post('/login', ['email' => $email, 'password' => $password, ...$extra]);
}

describe('trang Đăng nhập', function () {
    it('hiện biểu mẫu theo thiết kế', function () {
        $this->get('/login')->assertOk()->assertSeeInOrder([
            'Mọi dự án, mọi quá trình, ở một nơi.',
            'Quản lý xem tổng quan, rủi ro và ngân sách',
            'Cần hỗ trợ? Liên hệ quản lý của công ty.',
            'Tiếng Việt', '日本語', 'English',
            'Đăng nhập',
            'Dùng email công ty mà quản lý đã mời bạn.',
            'Email', 'Mật khẩu', 'Hiện mật khẩu',
            'Ghi nhớ đăng nhập trên máy này',
        ]);
    });

    it('chưa đăng nhập thì mọi trang chuyển về Đăng nhập', function (string $url) {
        $this->get($url)->assertRedirect('/login');
    })->with(['/', '/overview', '/my-tasks', '/users', '/costs', '/holidays', '/my-projects', '/projects/WEB']);

    it('đã đăng nhập mà mở trang Đăng nhập thì về trang đầu', function () {
        $this->actingAs(User::factory()->create());

        $this->get('/login')->assertRedirect('/my-tasks');
    });

    it('đổi được ngôn ngữ khi chưa đăng nhập', function () {
        $this->from('/login')->post('/locale/en')->assertRedirect('/login');
        $this->get('/login')->assertSee('<html lang="en">', escape: false);
    });
});

describe('đăng nhập thành công', function () {
    it('vào đúng trang đầu theo vai trò', function (string $role, string $home) {
        User::factory()->role(RoleCode::from($role))->create(['email' => 'a@congty.vn']);

        dangNhap('a@congty.vn')->assertRedirect($home);
        $this->assertAuthenticated();
    })->with([
        'Quản lý' => ['admin', '/overview'],
        'Trưởng nhóm' => ['pm', '/overview'],
        'Nhân viên' => ['member', '/my-tasks'],
    ]);

    it('Khách được mời vào một dự án thì vào thẳng dự án đó', function () {
        $guest = User::factory()->guest()->create(['email' => 'khach@doitac.vn']);
        $project = Project::factory()->create(['code' => 'WEB']);
        $project->members()->attach($guest, ['project_role' => ProjectRole::View]);

        dangNhap('khach@doitac.vn')->assertRedirect('/projects/WEB');
    });

    it('Khách được mời vào nhiều dự án thì vào trang chọn dự án', function () {
        $guest = User::factory()->guest()->create(['email' => 'khach@doitac.vn']);
        Project::factory()->count(2)->create()->each(
            fn ($p) => $p->members()->attach($guest, ['project_role' => ProjectRole::View])
        );

        dangNhap('khach@doitac.vn')->assertRedirect('/my-projects');
        $this->get('/my-projects')->assertOk()->assertSee('Chọn dự án để xem.');
    });

    it('Khách chưa được mời vào dự án nào thì thấy thông báo', function () {
        User::factory()->guest()->create(['email' => 'khach@doitac.vn']);

        dangNhap('khach@doitac.vn')->assertRedirect('/my-projects');
        $this->get('/my-projects')->assertOk()->assertSee('Bạn chưa được mời vào dự án nào.');
    });

    it('không phân biệt chữ hoa thường và khoảng trắng ở email', function () {
        User::factory()->create(['email' => 'an@congty.vn']);

        dangNhap('  AN@CongTy.vn ')->assertRedirect('/my-tasks');
        $this->assertAuthenticated();
    });

    it('ghi thời điểm đăng nhập gần nhất mà không đổi updated_at', function () {
        $user = User::factory()->create(['email' => 'an@congty.vn']);
        $updatedAt = $user->fresh()->updated_at;
        $this->travel(5)->minutes();

        dangNhap('an@congty.vn');

        $user->refresh();
        expect($user->last_login_at)->not->toBeNull()
            ->and($user->updated_at->equalTo($updatedAt))->toBeTrue();
    });

    it('ô Ghi nhớ đăng nhập tạo cookie ghi nhớ', function () {
        User::factory()->create(['email' => 'an@congty.vn']);

        $response = dangNhap('an@congty.vn', extra: ['remember' => '1']);

        $cookies = collect($response->headers->getCookies())->map->getName();
        expect($cookies->contains(fn ($name) => str_starts_with($name, 'remember_web_')))->toBeTrue();
    });
});

describe('đăng nhập không thành công', function () {
    it('sai mật khẩu và email không tồn tại cùng một thông báo chung', function () {
        User::factory()->create(['email' => 'an@congty.vn']);

        dangNhap('an@congty.vn', 'SaiMatKhau1')->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
        dangNhap('khongco@congty.vn')->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
        $this->assertGuest();
    });

    it('giữ lại email đã nhập và hiện hộp lỗi', function () {
        $this->from('/login');
        dangNhap('an@congty.vn', 'SaiMatKhau1')->assertRedirect('/login');

        $this->get('/login')
            ->assertSee('value="an@congty.vn"', escape: false)
            ->assertSee('role="alert"', escape: false)
            ->assertSee('Email hoặc mật khẩu không đúng.');
    });

    it('tài khoản bị khóa: báo đã khóa khi đúng mật khẩu', function () {
        User::factory()->locked()->create(['email' => 'an@congty.vn']);

        dangNhap('an@congty.vn')->assertSessionHasErrors(['email' => 'Tài khoản đã bị khóa, liên hệ quản lý.']);
        $this->assertGuest();
    });

    it('tài khoản bị khóa: sai mật khẩu chỉ báo lỗi chung (không lộ trạng thái)', function () {
        User::factory()->locked()->create(['email' => 'an@congty.vn']);

        dangNhap('an@congty.vn', 'SaiMatKhau1')->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
    });

    it('tài khoản chờ kích hoạt không đăng nhập được', function () {
        User::factory()->pending()->create(['email' => 'moi@congty.vn']);

        dangNhap('moi@congty.vn')->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
        $this->assertGuest();
    });
});

describe('sai quá 5 lần', function () {
    it('khóa tạm 15 phút, kể cả khi nhập đúng mật khẩu', function () {
        User::factory()->create(['email' => 'an@congty.vn']);

        foreach (range(1, 5) as $i) {
            dangNhap('an@congty.vn', 'SaiMatKhau1');
        }

        dangNhap('an@congty.vn')->assertSessionHasErrors(['email' => 'Bạn đã đăng nhập sai quá 5 lần. Vui lòng thử lại sau 15 phút.']);
        $this->assertGuest();

        // Sau 14 phút vẫn bị khóa, sau 15 phút đăng nhập lại được.
        $this->travel(14)->minutes();
        dangNhap('an@congty.vn');
        $this->assertGuest();

        $this->travel(LoginRateLimiter::LOCK_SECONDS - 14 * 60 + 1)->seconds();
        dangNhap('an@congty.vn')->assertRedirect('/my-tasks');
        $this->assertAuthenticated();
    });

    it('chỉ đếm lần sai liên tiếp: đăng nhập đúng thì xóa bộ đếm', function () {
        User::factory()->create(['email' => 'an@congty.vn']);

        foreach (range(1, 4) as $i) {
            dangNhap('an@congty.vn', 'SaiMatKhau1');
        }
        dangNhap('an@congty.vn');
        $this->post('/logout');

        foreach (range(1, 4) as $i) {
            dangNhap('an@congty.vn', 'SaiMatKhau1');
        }
        dangNhap('an@congty.vn')->assertRedirect('/my-tasks');
    });
});

describe('đang đăng nhập', function () {
    it('bị khóa giữa chừng thì đăng xuất ngay ở lần bấm tiếp theo', function () {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/my-tasks')->assertOk();

        $user->update(['status' => UserStatus::Locked]);

        $this->get('/my-tasks')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Tài khoản đã bị khóa, liên hệ quản lý.']);
        $this->assertGuest();
    });

    it('đăng xuất được', function () {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    });
});

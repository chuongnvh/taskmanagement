<?php

use App\Actions\Auth\InviteUser;
use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/*
| F-AUTH-02 Kích hoạt tài khoản qua thư mời (link hiệu lực 7 ngày).
| Lời mời tạo bằng App\Actions\Auth\InviteUser (màn hình mời làm ở bước 1e).
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn Văn An']);
    $this->project = Project::factory()->create(['code' => 'WEB']);
});

function moi(string $email = 'lan@congty.vn', RoleCode $role = RoleCode::Member, array $projectRoles = []): array
{
    return app(InviteUser::class)->handle($email, 'Ngô Thị Lan', Role::byCode($role), $projectRoles, test()->admin);
}

function kichHoat(string $url, string $password = 'MatKhauMoi9')
{
    return test()->post($url, ['password' => $password, 'password_confirmation' => $password]);
}

describe('mời', function () {
    it('tạo tài khoản chờ kích hoạt, lời mời 7 ngày và gửi thư có link', function () {
        $result = moi(projectRoles: [$this->project->id => 'member']);

        $user = User::where('email', 'lan@congty.vn')->sole();
        expect($user->status)->toBe(UserStatus::Pending)
            ->and($user->password)->toBeNull()
            ->and($user->full_name)->toBe('Ngô Thị Lan')
            ->and($user->projects)->toBeEmpty()
            ->and($result['invitation']->expires_at->diffInDays(now(), true))->toEqualWithDelta(7, 0.01)
            ->and($result['invitation']->token_hash)->not->toContain(basename($result['url']))
            ->and(ActivityLog::where('action', 'user.invite')->count())->toBe(1);

        Notification::assertSentTo($user, InvitationNotification::class, function ($n) use ($user, $result) {
            $mail = $n->toMail($user);

            return $mail->actionUrl === $result['url']
                && str_contains($mail->subject, 'Lời mời tham gia')
                && str_contains(implode(' ', $mail->introLines), 'Nguyễn Văn An mời bạn');
        });
    });

    it('không mời được email đã có tài khoản đang hoạt động hoặc bị khóa', function (UserStatus $status) {
        User::factory()->create(['email' => 'lan@congty.vn', 'status' => $status]);

        moi();
    })->with([UserStatus::Active, UserStatus::Locked])->throws(ValidationException::class, 'Email này đã có tài khoản');

    it('mời lại người đang chờ: link cũ không dùng được, link mới dùng được', function () {
        $old = moi()['url'];
        $new = moi()['url'];

        $this->get($old)->assertOk()->assertSee('Đường dẫn kích hoạt không hợp lệ');
        $this->get($new)->assertOk()->assertSee('Kích hoạt và đăng nhập');
        expect(User::where('email', 'lan@congty.vn')->count())->toBe(1);
    });
});

describe('kích hoạt', function () {
    it('trang kích hoạt theo thiết kế, có điều kiện mật khẩu hiện khi gõ', function () {
        $url = moi()['url'];

        $this->get($url)->assertOk()->assertSeeInOrder([
            'Kích hoạt tài khoản',
            'Bạn được mời tham gia '.config('app.name').' với email', 'lan@congty.vn', 'Đặt mật khẩu để bắt đầu.',
            'Mật khẩu mới', 'Nhập lại mật khẩu',
            'Ít nhất 8 ký tự', 'Có chữ số', 'Có chữ in hoa', 'Nhập lại khớp',
            'Kích hoạt và đăng nhập',
            'Đăng nhập bằng tài khoản khác',
        ]);
    });

    it('đặt mật khẩu thì kích hoạt, vào dự án đã chọn, đăng nhập và vào trang đầu', function () {
        $url = moi(projectRoles: [$this->project->id => 'member'])['url'];

        kichHoat($url)->assertRedirect('/my-tasks');

        $user = User::where('email', 'lan@congty.vn')->sole();
        $this->assertAuthenticatedAs($user);
        expect($user->status)->toBe(UserStatus::Active)
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->projects()->sole()->pivot->project_role)->toBe(ProjectRole::Member)
            ->and(Invitation::sole()->accepted_at)->not->toBeNull()
            ->and(ActivityLog::where('action', 'user.activate')->count())->toBe(1);

        // Lần sau đăng nhập bằng mật khẩu vừa đặt.
        $this->post('/logout');
        $this->post('/login', ['email' => 'lan@congty.vn', 'password' => 'MatKhauMoi9'])->assertRedirect('/my-tasks');
    });

    it('Khách được mời vào một dự án thì kích hoạt xong vào thẳng dự án đó', function () {
        $url = moi(role: RoleCode::Guest, projectRoles: [$this->project->id => 'view'])['url'];

        kichHoat($url)->assertRedirect('/projects/WEB');
    });

    it('dự án bị xóa sau khi mời thì bỏ qua, vẫn kích hoạt được', function () {
        $url = moi(projectRoles: [$this->project->id => 'member'])['url'];
        $this->project->delete();

        kichHoat($url)->assertRedirect('/my-tasks');
        expect(User::where('email', 'lan@congty.vn')->sole()->projects)->toBeEmpty();
    });

    it('mật khẩu không đủ điều kiện thì báo lỗi, chưa kích hoạt', function () {
        $url = moi()['url'];

        $this->post($url, ['password' => 'matkhau123', 'password_confirmation' => 'matkhau123'])
            ->assertSessionHasErrors(['password' => 'Mật khẩu phải có ít nhất một chữ in hoa.']);

        expect(User::where('email', 'lan@congty.vn')->sole()->status)->toBe(UserStatus::Pending);
        $this->assertGuest();
    });

    it('link đã dùng thì báo đã kích hoạt', function () {
        $url = moi()['url'];
        kichHoat($url);
        $this->post('/logout');

        $this->get($url)->assertOk()->assertSee('Tài khoản đã được kích hoạt. Hãy đăng nhập');
        kichHoat($url, 'MatKhauKhac9')->assertSee('Tài khoản đã được kích hoạt');
        $this->assertGuest();
    });

    it('link quá 7 ngày thì báo hết hạn, không kích hoạt được', function () {
        $url = moi()['url'];
        $this->travel(7)->days();
        $this->travel(1)->minutes();

        $this->get($url)->assertOk()->assertSee('Thư mời đã hết hạn. Hãy liên hệ quản lý');
        kichHoat($url);
        expect(User::where('email', 'lan@congty.vn')->sole()->status)->toBe(UserStatus::Pending);
        $this->assertGuest();
    });

    it('link sai thì báo không hợp lệ', function () {
        $this->get('/invitations/ma-sai-hoan-toan')->assertOk()->assertSee('Đường dẫn kích hoạt không hợp lệ');
    });

    it('đang đăng nhập thì không mở trang kích hoạt', function () {
        $url = moi()['url'];

        $this->actingAs($this->admin)->get($url)->assertRedirect('/overview');
    });
});

it('liên kết Kích hoạt tài khoản ở trang Đăng nhập mở trang hướng dẫn', function () {
    $this->get('/login')->assertSee('href="'.route('invitation.help').'"', escape: false);

    $this->get('/invitations')->assertOk()
        ->assertSee('mở đường dẫn trong thư mời')
        ->assertSee('Thư mời có hiệu lực 7 ngày')
        ->assertSee('liên hệ quản lý của công ty để được mời lại');
});

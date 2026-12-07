<?php

use App\Actions\Users\UpdateUserAccess;
use App\Enums\PermissionCode;
use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Livewire\Users\Index;
use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\Permission;
use App\Models\Project;
use App\Models\User;
use App\Notifications\InvitationNotification;
use App\Notifications\ResetPasswordNotification;
use App\Support\RolePermissions;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| F-USR-01 Nhân viên và phân quyền (bảng quyền cố định – phương án B).
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn Văn An']);
    $this->web = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    $this->appProject = Project::factory()->create(['code' => 'APP', 'name' => 'Ứng dụng nội bộ']);
    $this->actingAs($this->admin);
});

function trang(): Testable
{
    return Livewire::test(Index::class);
}

describe('bảng quyền cố định', function () {
    it('có đúng 15 quyền và đúng các ô theo đặc tả', function () {
        $pm = User::factory()->pm()->create();
        $member = User::factory()->create();
        $guest = User::factory()->guest()->create();

        expect(PermissionCode::cases())->toHaveCount(15);

        // Nhân viên không xem ngân sách; Khách không xem, không tải tài liệu, chỉ đặt câu hỏi.
        expect($member->hasPermission(PermissionCode::BudgetView))->toBeFalse()
            ->and($member->hasPermission(PermissionCode::OverviewView))->toBeTrue()
            ->and($guest->hasPermission(PermissionCode::DocumentView))->toBeFalse()
            ->and($guest->hasPermission(PermissionCode::DocumentUpload))->toBeFalse()
            ->and($guest->hasPermission(PermissionCode::QaAsk))->toBeTrue()
            ->and($guest->hasPermission(PermissionCode::QaAnswer))->toBeFalse()
            ->and($pm->hasPermission(PermissionCode::TimeApprove))->toBeTrue()
            ->and($pm->hasPermission(PermissionCode::AdminManage))->toBeFalse();

        // Quản lý có mọi quyền.
        foreach (PermissionCode::cases() as $code) {
            expect($this->admin->hasPermission($code))->toBeTrue();
        }
    });

    it('quyền đọc từ bảng role_permissions (một chỗ duy nhất)', function () {
        $member = User::factory()->create();
        expect($member->can('task.view'))->toBeTrue();

        // Gỡ quyền trong bảng (như sau này chỉnh bảng quyền) thì có hiệu lực ngay.
        $member->role->permissions()->detach(Permission::where('code', 'task.view')->value('id'));
        RolePermissions::flush();

        expect($member->fresh()->can('task.view'))->toBeFalse();
    });

    it('thẻ Bảng quyền chỉ để xem, có số người mỗi vai trò', function () {
        trang()->call('showTab', 'roles')
            ->assertSee('Bảng quyền theo vai trò')
            ->assertSee('Xem ngân sách, chi phí dự án')
            ->assertSee('chỉ quá trình mình làm trưởng nhóm')
            ->assertDontSee('Lưu bảng quyền');
    });
});

describe('quyền vào trang', function () {
    it('chỉ Quản lý mở được trang', function (string $role) {
        $this->actingAs(User::factory()->role(RoleCode::from($role))->create());

        $this->get('/users')->assertForbidden();
    })->with(['pm', 'member', 'guest']);

    it('vai trò khác không gọi được thao tác Livewire, kể cả gửi thẳng', function () {
        $this->actingAs(User::factory()->pm()->create());

        Livewire::test(Index::class)->assertForbidden();
    });

    it('Quản lý mở được trang, thấy danh sách và tóm tắt', function () {
        User::factory()->pm()->create(['full_name' => 'Lê Minh Cường']);
        User::factory()->locked()->create(['full_name' => 'Bùi Văn Khoa']);

        $this->get('/users')->assertOk()
            ->assertSee('Nhân viên và phân quyền')
            ->assertSee('Lê Minh Cường')
            ->assertSee('Bùi Văn Khoa')
            ->assertSee(User::count().' người');
    });
});

describe('danh sách', function () {
    it('tìm theo tên hoặc email và lọc theo vai trò', function () {
        User::factory()->pm()->create(['full_name' => 'Lê Minh Cường', 'email' => 'cuong@congty.vn']);
        User::factory()->create(['full_name' => 'Hoàng Văn Em', 'email' => 'em@congty.vn']);

        trang()->set('search', 'cuong@')->assertSee('Lê Minh Cường')->assertDontSee('Hoàng Văn Em');
        trang()->call('filterRole', 'member')->assertSee('Hoàng Văn Em')->assertDontSee('Lê Minh Cường');
        trang()->set('search', 'khong-ai')->assertSee('Không tìm thấy nhân viên nào.');
    });
});

describe('sửa và lưu (nháp)', function () {
    beforeEach(function () {
        $this->member = User::factory()->create(['full_name' => 'Hoàng Văn Em']);
        $this->web->members()->attach($this->member, ['project_role' => ProjectRole::Member]);
    });

    it('đổi vai trò chỉ là nháp, có nhãn Chưa lưu, Lưu mới có hiệu lực và ghi nhật ký', function () {
        $page = trang()->call('select', $this->member->id)
            ->set("drafts.{$this->member->id}.role", 'pm')
            ->assertSee('Chưa lưu')
            ->assertSee('1 người có thay đổi chưa lưu');

        expect($this->member->fresh()->roleCode())->toBe(RoleCode::Member);

        $page->call('save')->assertHasNoErrors()->assertSee('Đã lưu thay đổi của Hoàng Văn Em.');

        expect($this->member->fresh()->roleCode())->toBe(RoleCode::Pm)
            ->and(ActivityLog::where('action', 'user.role_change')->sole()->data)->toBe(['before' => 'member', 'after' => 'pm']);
    });

    it('Hủy thay đổi thì bỏ nháp', function () {
        trang()->call('select', $this->member->id)
            ->set("drafts.{$this->member->id}.role", 'pm')
            ->call('discard')
            ->assertDontSee('1 người có thay đổi chưa lưu');

        expect($this->member->fresh()->roleCode())->toBe(RoleCode::Member);
    });

    it('sửa nhiều người, lưu từng người', function () {
        $other = User::factory()->create(['full_name' => 'Võ Thị Giang']);

        $page = trang()
            ->call('select', $this->member->id)->set("drafts.{$this->member->id}.role", 'pm')
            ->call('select', $other->id)->set("drafts.{$other->id}.role", 'guest')
            ->assertSee('2 người có thay đổi chưa lưu')
            ->call('save');

        expect($other->fresh()->roleCode())->toBe(RoleCode::Guest)
            ->and($this->member->fresh()->roleCode())->toBe(RoleCode::Member);
        $page->assertSee('1 người có thay đổi chưa lưu');
    });

    it('dự án tham gia chỉ hiển thị (tên, quyền, link mở dự án), không có ô chọn để sửa', function () {
        trang()->call('select', $this->member->id)
            ->assertSee('Dự án tham gia')
            ->assertSee('Chỉ để xem. Thêm, bỏ hoặc đổi quyền ở Thiết lập dự án.')
            ->assertSee('Ra mắt website')
            ->assertSee('href="'.route('projects.show', $this->web).'"', escape: false)
            ->assertDontSee('Ứng dụng nội bộ')
            ->assertDontSee('Không tham gia')
            ->assertDontSee('aria-label="Quyền ở dự án', escape: false);

        // Nháp chỉ có vai trò và khóa: không còn chỗ gửi dữ liệu dự án.
        expect(array_keys(trang()->call('select', $this->member->id)->get('drafts')[$this->member->id]))
            ->toBe(['role', 'locked', 'locked_reason']);
    });

    it('chưa tham gia dự án nào thì ghi rõ', function () {
        $other = User::factory()->create();

        trang()->call('select', $other->id)->assertSee('Chưa tham gia dự án nào.');
    });

    it('Quản lý: ghi chú xem và quản trị mọi dự án, danh sách là dự án trực tiếp làm việc', function () {
        trang()->call('select', $this->admin->id)
            ->assertSee('Dự án trực tiếp làm việc')
            ->assertSee('Quản lý xem và quản trị được mọi dự án.');
    });

    it('đổi sang Khách thì khi lưu các dự án Nhân viên chuyển thành Chỉ xem, có ghi nhật ký', function () {
        trang()->call('select', $this->member->id)
            ->set("drafts.{$this->member->id}.role", 'guest')
            ->call('save')->assertHasNoErrors();

        expect($this->member->fresh()->projects->sole()->pivot->project_role)->toBe(ProjectRole::View)
            ->and(ActivityLog::where('action', 'user.projects_change')->sole()->data)
            ->toEqual(['before' => [$this->web->id => 'member'], 'after' => [$this->web->id => 'view']]);
    });

    it('khóa và mở khóa là nháp, có lý do, ghi nhật ký', function () {
        trang()->call('select', $this->member->id)
            ->call('toggleLock')
            ->assertSee('Sẽ khóa khi lưu')
            ->set("drafts.{$this->member->id}.locked_reason", 'Đã nghỉ việc')
            ->call('save');

        $member = $this->member->fresh();
        expect($member->status)->toBe(UserStatus::Locked)
            ->and($member->locked_reason)->toBe('Đã nghỉ việc')
            ->and(ActivityLog::where('action', 'user.lock')->count())->toBe(1);

        trang()->call('select', $member->id)->call('toggleLock')->call('save');
        expect($member->fresh()->status)->toBe(UserStatus::Active)
            ->and($member->fresh()->locked_reason)->toBeNull()
            ->and(ActivityLog::where('action', 'user.unlock')->count())->toBe(1);
    });
});

describe('quy tắc bảo vệ', function () {
    it('không tự đổi vai trò, không tự khóa mình', function () {
        trang()->call('select', $this->admin->id)
            ->assertSee('Bạn không thể tự đổi vai trò hoặc tự khóa chính mình.')
            ->set("drafts.{$this->admin->id}.role", 'member')
            ->call('save')
            ->assertHasErrors('user');

        trang()->call('select', $this->admin->id)->call('toggleLock')->call('save')->assertHasErrors('user');

        expect($this->admin->fresh()->isAdmin())->toBeTrue()
            ->and($this->admin->fresh()->status)->toBe(UserStatus::Active);
    });

    it('hạ vai trò một Quản lý khác được, vì người thao tác vẫn là Quản lý', function () {
        $second = User::factory()->admin()->create();

        trang()->call('select', $second->id)->set("drafts.{$second->id}.role", 'pm')->call('save')->assertHasNoErrors();

        expect($second->fresh()->roleCode())->toBe(RoleCode::Pm);
    });

    it('máy chủ chặn hạ vai trò hoặc khóa Quản lý hoạt động cuối cùng', function (string $change) {
        // Hai thao tác cùng lúc: người thao tác vừa bị khóa ở chỗ khác, B là Quản lý hoạt động cuối cùng.
        $b = User::factory()->admin()->create();
        // Khóa mọi Quản lý khác (kể cả người tạo dự án mẫu do factory sinh ra) để B là người cuối cùng.
        User::where('id', '!=', $b->id)->whereRelation('role', 'code', RoleCode::Admin->value)
            ->update(['status' => UserStatus::Locked->value]);

        $action = app(UpdateUserAccess::class);

        expect(fn () => $change === 'role'
            ? $action->handle($this->admin, $b, RoleCode::Member, false)
            : $action->handle($this->admin, $b, RoleCode::Admin, true))
            ->toThrow(ValidationException::class, 'ít nhất một Quản lý');

        expect($b->fresh()->isAdmin())->toBeTrue()
            ->and($b->fresh()->status)->toBe(UserStatus::Active);
    })->with(['role', 'lock']);

    it('hạ Quản lý xuống vai trò khác thì xóa xác minh 2 bước', function () {
        $second = User::factory()->admin()->create();
        $second->forceFill([
            'two_factor_secret' => 'gia-lap',
            'two_factor_recovery_codes' => 'gia-lap',
            'two_factor_confirmed_at' => now(),
        ])->save();

        trang()->call('select', $second->id)->set("drafts.{$second->id}.role", 'pm')->call('save');

        $second->refresh();
        expect($second->two_factor_secret)->toBeNull()
            ->and($second->two_factor_confirmed_at)->toBeNull();
    });
});

describe('mời nhân viên', function () {
    it('mời bằng email, họ tên, vai trò, dự án; gửi thư; người mới hiện trong danh sách', function () {
        trang()->call('openInvite')
            ->assertSee('Mời nhân viên mới')
            ->set('inviteEmail', 'Lan@CongTy.vn')
            ->set('inviteName', 'Ngô Thị Lan')
            ->set('inviteRole', 'member')
            ->set('inviteProjects', [$this->web->id])
            ->call('invite')
            ->assertHasNoErrors()
            ->assertSee('Đã gửi lời mời tới lan@congty.vn.')
            ->assertSee('Ngô Thị Lan');

        $user = User::where('email', 'lan@congty.vn')->sole();
        expect($user->status)->toBe(UserStatus::Pending)
            ->and(Invitation::sole()->project_roles)->toBe([(string) $this->web->id => 'member']);
        Notification::assertSentTo($user, InvitationNotification::class);
    });

    it('Khách được mời vào dự án với quyền Chỉ xem', function () {
        trang()->set('inviteEmail', 'khach@doitac.vn')->set('inviteName', 'Đối tác')
            ->set('inviteRole', 'guest')->set('inviteProjects', [$this->web->id])
            ->call('invite')->assertHasNoErrors();

        expect(Invitation::sole()->project_roles)->toBe([(string) $this->web->id => 'view']);
    });

    it('báo lỗi khi thiếu thông tin hoặc email đã có tài khoản', function () {
        User::factory()->create(['email' => 'em@congty.vn']);

        trang()->set('inviteEmail', '')->set('inviteName', '')->call('invite')
            ->assertHasErrors(['inviteEmail' => 'required', 'inviteName' => 'required']);

        trang()->call('openInvite')->set('inviteEmail', 'em@congty.vn')->set('inviteName', 'Em')->call('invite')
            ->assertHasErrors(['inviteEmail' => 'unique'])
            ->assertSee('Email này đã có tài khoản');
    });

    it('người chờ kích hoạt: hiện dự án từ lời mời, đổi vai trò thì ghi vào lời mời; gửi lại lời mời', function () {
        trang()->set('inviteEmail', 'lan@congty.vn')->set('inviteName', 'Ngô Thị Lan')
            ->set('inviteProjects', [$this->web->id])->call('invite');
        $user = User::where('email', 'lan@congty.vn')->sole();

        trang()->call('select', $user->id)
            ->assertSee('Người này chưa kích hoạt')
            ->assertSee('Sẽ tham gia khi kích hoạt tài khoản.')
            ->assertSee('Ra mắt website')
            ->set("drafts.{$user->id}.role", 'pm')
            ->call('save')->assertHasNoErrors();

        expect($user->fresh()->projects)->toBeEmpty()
            ->and(Invitation::whereNull('accepted_at')->sole()->role->code)->toBe(RoleCode::Pm)
            ->and(Invitation::whereNull('accepted_at')->sole()->project_roles)->toEqual([(string) $this->web->id => 'member']);

        trang()->call('select', $user->id)->call('resendInvite')
            ->assertSee('Đã gửi lại lời mời tới lan@congty.vn.');
        Notification::assertSentToTimes($user, InvitationNotification::class, 2);
        expect(Invitation::whereNull('accepted_at')->count())->toBe(1)
            ->and(Invitation::whereNull('accepted_at')->sole()->role->code)->toBe(RoleCode::Pm);
    });
});

it('gửi thư đặt lại mật khẩu cho tài khoản đang hoạt động', function () {
    $member = User::factory()->create(['email' => 'em@congty.vn']);

    trang()->call('select', $member->id)->call('sendPasswordReset')
        ->assertSee('Đã gửi thư đặt lại mật khẩu tới em@congty.vn.');

    Notification::assertSentTo($member, ResetPasswordNotification::class);
    expect(ActivityLog::where('action', 'user.password_reset_link')->count())->toBe(1);
});

it('hiện hoạt động gần đây của người được chọn', function () {
    $member = User::factory()->create();

    trang()->call('select', $member->id)->set("drafts.{$member->id}.role", 'pm')->call('save')
        ->call('select', $member->id)
        ->assertSee('Đổi vai trò: Nhân viên → Trưởng nhóm')
        ->assertSee('bởi Nguyễn Văn An');
});

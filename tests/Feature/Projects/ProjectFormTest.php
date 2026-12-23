<?php

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\RoleCode;
use App\Enums\TaskStatus;
use App\Enums\UserStatus;
use App\Livewire\Projects\Form;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Invitation;
use App\Models\Process;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\InvitationNotification;
use App\Support\Money;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
| F-PRJ-00 Tạo dự án và Thiết lập dự án (nơi duy nhất sửa thành viên dự án).
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty A']);
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function formTao()
{
    return Livewire::test(Form::class)
        ->set('name', 'Ra mắt website')
        ->set('code', 'web')
        ->set('startDate', '2026-12-01')
        ->set('targetDate', '2027-03-31');
}

describe('quyền', function () {
    it('người không phải Quản lý không mở được trang tạo và thiết lập, kể cả gõ thẳng đường dẫn', function (string $role) {
        $project = Project::factory()->create(['code' => 'WEB']);
        $user = User::factory()->role(RoleCode::from($role))->create();
        $project->members()->attach($user, ['project_role' => ProjectRole::Member]);

        $this->actingAs($user)->get('/projects/create')->assertForbidden();
        $this->actingAs($user)->get('/projects/WEB/settings')->assertForbidden();
        Livewire::test(Form::class)->assertForbidden();
    })->with(['pm', 'member', 'guest']);

    it('nút Tạo dự án ở Tổng quan và Thiết lập dự án ở trang dự án chỉ hiện với Quản lý', function () {
        Project::factory()->create(['code' => 'WEB']);

        $this->get('/overview')->assertSee('Tạo dự án')->assertSee(route('projects.create'));
        $this->get('/projects/WEB')->assertSee('Thiết lập dự án');

        $pm = User::factory()->pm()->create();
        Project::where('code', 'WEB')->first()->members()->attach($pm, ['project_role' => ProjectRole::Member]);
        $this->actingAs($pm)->get('/overview')->assertDontSee('Tạo dự án')->assertDontSee(route('projects.create'));
        $this->actingAs($pm)->get('/projects/WEB')->assertDontSee('Thiết lập dự án');
    });
});

describe('tạo dự án', function () {
    it('tạo được dự án, mã tự viết hoa, ghi nhật ký, hiện khung Đã tạo', function () {
        $member = User::factory()->create();

        formTao()->set('color', '#F97316')->set('budget', '120.000.000')
            ->call('toggleMember', $member->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Đã tạo dự án')
            ->assertSee('Xem lịch sử dự án');

        $project = Project::where('code', 'WEB')->sole();
        expect($project->name)->toBe('Ra mắt website')
            ->and($project->color)->toBe('#F97316')
            ->and($project->budget_amount)->toBe(120000000)
            ->and($project->status)->toBe(ProjectStatus::Active)
            ->and($project->created_by)->toBe($this->admin->id)
            ->and($project->members()->sole()->pivot->project_role)->toBe(ProjectRole::Member)
            ->and(ActivityLog::where('action', 'project.create')->count())->toBe(1);
    });

    it('không lưu được khi thiếu tên, mã hoặc ngày', function () {
        Livewire::test(Form::class)->call('save')
            ->assertHasErrors(['name' => 'required', 'code' => 'required', 'startDate' => 'required', 'targetDate' => 'required']);

        expect(Project::count())->toBe(0);
    });

    it('mã dự án phải 2–10 chữ in hoa không dấu hoặc số, không trùng (kể cả dự án đã xóa)', function (string $code) {
        $deleted = Project::factory()->create(['code' => 'OLD']);
        $deleted->delete();

        formTao()->set('code', $code)->call('save')->assertHasErrors('code');
    })->with(['A', 'QUAKHONGHAILE', 'WÉB', 'WE B', 'OLD']);

    it('ngày kết thúc phải từ ngày bắt đầu trở đi; ngân sách không âm', function () {
        formTao()->set('targetDate', '2026-11-30')->call('save')->assertHasErrors(['targetDate' => 'after_or_equal']);
        formTao()->set('budget', '-5')->call('save')->assertHasNoErrors('budget'); // dấu trừ bị bỏ, còn 5
    });

    it('màu chỉ chọn trong 6 màu của thiết kế', function () {
        formTao()->set('color', '#123456')->call('save')->assertHasErrors('color');
    });

    it('danh sách chọn thành viên chỉ có người đang hoạt động, không có Khách', function () {
        $active = User::factory()->create(['full_name' => 'Người hoạt động']);
        User::factory()->locked()->create(['full_name' => 'Người bị khóa']);
        User::factory()->pending()->create(['full_name' => 'Người chờ kích hoạt']);
        User::factory()->guest()->create(['full_name' => 'Khách hàng X']);

        Livewire::test(Form::class)
            ->assertSee('Người hoạt động')
            ->assertDontSee('Người bị khóa')
            ->assertDontSee('Người chờ kích hoạt')
            ->assertDontSee('Khách hàng X');
    });

    it('máy chủ bỏ qua người không hợp lệ dù gửi thẳng (bị khóa, Khách)', function () {
        $locked = User::factory()->locked()->create();
        $guest = User::factory()->guest()->create();

        formTao()->set('members', [$locked->id => 'member', $guest->id => 'member'])->call('save')->assertHasNoErrors();

        expect(Project::sole()->members)->toBeEmpty();
    });

    it('ngân sách hiện theo loại tiền của công ty, không viết cứng', function () {
        formTao()->set('budget', '1250000')->assertSee('1.250.000 ₫')->assertSee('Ngân sách nhân sự (₫)');

        CompanySetting::query()->update(['currency' => 'JPY']);
        expect(Money::format(1250000, 'JPY'))->toBe('¥1,250,000');
    });
});

describe('mời khách', function () {
    it('email chưa có tài khoản: tạo Khách chờ kích hoạt, gửi thư mời, Chỉ xem dự án khi kích hoạt', function () {
        formTao()->set('guestEmail', 'LienHe@DoiTac.vn')->set('guestName', 'Đối tác Minh Long')
            ->call('addGuest')
            ->assertSee('sẽ gửi lời mời khi lưu')
            ->call('save')->assertHasNoErrors();

        $guest = User::where('email', 'lienhe@doitac.vn')->sole();
        $project = Project::sole();
        expect($guest->status)->toBe(UserStatus::Pending)
            ->and($guest->roleCode())->toBe(RoleCode::Guest)
            ->and($guest->full_name)->toBe('Đối tác Minh Long')
            ->and(Invitation::sole()->project_roles)->toBe([(string) $project->id => 'view']);
        Notification::assertSentTo($guest, InvitationNotification::class);
    });

    it('email đã có tài khoản đang hoạt động: thêm thẳng vào dự án với Chỉ xem, không mời lại', function () {
        $guest = User::factory()->guest()->create(['email' => 'khach@doitac.vn']);

        formTao()->set('guestEmail', 'khach@doitac.vn')->set('guestName', 'Khách')
            ->call('addGuest')->call('save')->assertHasNoErrors();

        expect(Project::sole()->members()->sole()->pivot->project_role)->toBe(ProjectRole::View);
        // Không gửi lại thư mời; chỉ có thông báo "được mời vào dự án" (F-NTF-01).
        Notification::assertNotSentTo($guest, InvitationNotification::class);
        Notification::assertSentTo($guest, AppNotification::class, fn (AppNotification $n) => $n->type === 'project.invited');
    });

    it('phải nhập cả email và tên khách', function () {
        Livewire::test(Form::class)->call('addGuest')
            ->assertHasErrors(['guestEmail' => 'required', 'guestName' => 'required']);
    });

    it('tài khoản bị khóa thì báo lỗi', function () {
        User::factory()->locked()->create(['email' => 'khoa@doitac.vn']);

        formTao()->set('guestEmail', 'khoa@doitac.vn')->set('guestName', 'Khóa')
            ->call('addGuest')->call('save')->assertHasErrors('guestEmail');
    });
});

describe('thiết lập dự án', function () {
    beforeEach(function () {
        $this->project = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
        $this->member = User::factory()->create(['full_name' => 'Hoàng Văn Em']);
        $this->guest = User::factory()->guest()->create(['full_name' => 'Đối tác A']);
        $this->project->members()->attach([
            $this->member->id => ['project_role' => ProjectRole::Member],
            $this->guest->id => ['project_role' => ProjectRole::View],
        ]);
    });

    function formSua()
    {
        return Livewire::test(Form::class, ['project' => Project::where('code', 'WEB')->sole()]);
    }

    it('mở trang thiết lập, thấy dữ liệu hiện có và các ô chỉ có khi sửa', function () {
        $this->get('/projects/WEB/settings')->assertOk()
            ->assertSee('Thiết lập dự án')
            ->assertSee('Ra mắt website')
            ->assertSee('Ngày dự kiến xong')
            ->assertSee('Ghi chú tình trạng')
            ->assertSee('Trạng thái dự án')
            ->assertSee('Đối tác A');

        $this->get('/projects/create')->assertDontSee('Ngày dự kiến xong');
    });

    it('sửa thông tin, ngày dự kiến, trạng thái; ghi nhật ký trước và sau', function () {
        formSua()->set('name', 'Website mới')->set('forecastDate', '2027-02-15')
            ->set('status', 'done')->set('statusNote', 'Đã ra mắt')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('projects.settings', 'WEB'));

        $project = $this->project->fresh();
        expect($project->name)->toBe('Website mới')
            ->and($project->forecast_date->toDateString())->toBe('2027-02-15')
            ->and($project->status)->toBe(ProjectStatus::Done)
            ->and($project->status_note)->toBe('Đã ra mắt');

        $log = ActivityLog::where('action', 'project.update')->sole();
        expect($log->data['before']['name'])->toBe('Ra mắt website')
            ->and($log->data['after']['name'])->toBe('Website mới');
    });

    it('đổi quyền thành viên, thêm, bỏ người; bỏ Khách; ghi nhật ký', function () {
        $other = User::factory()->create();

        formSua()->call('setMemberRole', $this->member->id, 'view')
            ->call('toggleMember', $other->id)
            ->call('removeGuest', $this->guest->id)
            ->call('save')->assertHasNoErrors();

        $roles = $this->project->fresh()->members->mapWithKeys(fn ($u) => [$u->id => $u->pivot->project_role]);
        expect($roles->all())->toEqual([$this->member->id => ProjectRole::View, $other->id => ProjectRole::Member])
            ->and(ActivityLog::where('action', 'project.members_change')->count())->toBe(1);
    });

    it('không bỏ được trưởng nhóm của quá trình chưa đóng', function () {
        Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->member->id]);

        formSua()->call('toggleMember', $this->member->id)->call('save')
            ->assertHasErrors('members')
            ->assertSee('Không bỏ được Hoàng Văn Em khỏi dự án: đang là trưởng nhóm v1.1.');

        expect($this->project->members()->whereKey($this->member->id)->exists())->toBeTrue();
    });

    it('không bỏ được người còn việc chưa xong; việc đã xong hoặc đã hủy thì bỏ được', function () {
        $process = Process::factory()->create(['project_id' => $this->project->id]);
        Task::factory()->count(2)->create(['process_id' => $process->id, 'assignee_id' => $this->member->id, 'status' => TaskStatus::Doing]);

        formSua()->call('toggleMember', $this->member->id)->call('save')
            ->assertHasErrors('members')->assertSee('còn 2 việc chưa xong');

        Task::where('assignee_id', $this->member->id)->update(['status' => TaskStatus::Done->value]);
        formSua()->call('toggleMember', $this->member->id)->call('save')->assertHasNoErrors();
        expect($this->project->members()->whereKey($this->member->id)->exists())->toBeFalse();
    });

    it('trưởng nhóm của quá trình đã đóng thì bỏ được', function () {
        Process::factory()->closed()->create(['project_id' => $this->project->id, 'lead_id' => $this->member->id]);

        formSua()->call('toggleMember', $this->member->id)->call('save')->assertHasNoErrors();
    });
});

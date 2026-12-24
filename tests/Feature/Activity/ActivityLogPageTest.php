<?php

use App\Livewire\Activity\Index;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\User;
use App\Support\ActivityText;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/*
| F-NTF-01 Nhật ký hoạt động: chỉ Quản lý xem; lọc theo người, loại thao tác, dự án, khoảng ngày.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));
    $this->seed(RoleSeeder::class);
    CompanySetting::create(['name' => 'Công ty thử']);
    $this->admin = User::factory()->admin()->create(['full_name' => 'Nguyễn An']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Dung']);
    $this->em = User::factory()->create(['full_name' => 'Hoàng Em']);
    $this->web = Project::factory()->create(['code' => 'WEB', 'name' => 'Ra mắt website']);
    $this->appProject = Project::factory()->create(['code' => 'APP', 'name' => 'Ứng dụng']);

    // 20/12 (giờ VN): Dung duyệt giờ ở WEB. 22/12: An đóng quá trình ở APP. 23/12 06:30 VN (= 22/12 23:30 UTC): An đổi vai trò Em.
    $this->travelTo(CarbonImmutable::parse('2026-12-20 09:00', 'Asia/Ho_Chi_Minh'));
    ActivityLog::record('time.approve', null, ['hours' => '2.50', 'work_date' => '2026-12-19'], $this->web->id, $this->dung);
    $this->travelTo(CarbonImmutable::parse('2026-12-22 15:00', 'Asia/Ho_Chi_Minh'));
    ActivityLog::record('process.close', null, ['code' => 'v1.0'], $this->appProject->id, $this->admin);
    $this->travelTo(CarbonImmutable::parse('2026-12-23 06:30', 'Asia/Ho_Chi_Minh'));
    ActivityLog::record('user.role_change', $this->em, ['before' => 'member', 'after' => 'pm'], actor: $this->admin);
    $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', 'Asia/Ho_Chi_Minh'));
});

it('chỉ Quản lý mở được trang', function () {
    $this->actingAs($this->admin)->get('/activity')->assertOk()->assertSee('Nhật ký hoạt động');
    $this->actingAs($this->dung)->get('/activity')->assertForbidden();
    $this->actingAs($this->em)->get('/activity')->assertForbidden();
});

it('hiện câu đầy đủ, mới nhất ở trên, không còn chỗ trống thô', function () {
    Livewire::actingAs($this->admin)->test(Index::class)
        ->assertSeeInOrder([
            'Đổi vai trò: Nhân viên → Trưởng nhóm',
            'Đóng quá trình v1.0', 'APP · Ứng dụng',
            'Phạm Dung', 'Duyệt 2,5 giờ làm ngày 19/12/2026', 'WEB · Ra mắt website',
        ])
        ->assertDontSee(':code');
});

it('lọc theo người, loại thao tác, dự án, khoảng ngày', function () {
    $c = Livewire::actingAs($this->admin)->test(Index::class);

    $c->set('actor', $this->dung->id)->assertSee('Duyệt 2,5 giờ')->assertDontSee('Đóng quá trình v1.0');
    $c->call('clearFilters')->set('action', 'process.')->assertSee('Đóng quá trình v1.0')->assertDontSee('Duyệt 2,5 giờ');
    $c->set('action', 'time.approve')->assertSee('Duyệt 2,5 giờ')->assertDontSee('Đóng quá trình v1.0');
    $c->call('clearFilters')->set('project', $this->web->id)->assertSee('Duyệt 2,5 giờ')->assertDontSee('Đổi vai trò: Nhân viên');

    // Khoảng ngày theo giờ Việt Nam: 23/12 gồm dòng lúc 06:30 sáng (22/12 theo UTC).
    $c->call('clearFilters')->set('from', '2026-12-23')->set('to', '2026-12-23')
        ->assertSee('Đổi vai trò: Nhân viên')->assertDontSee('Đóng quá trình v1.0');
    $c->set('from', '2026-12-21')->set('to', '2026-12-22')
        ->assertSee('Đóng quá trình v1.0')->assertDontSee('Đổi vai trò: Nhân viên')->assertDontSee('Duyệt 2,5 giờ');
});

it('câu nhật ký thiếu dữ liệu thì điền dấu gạch, không hiện tên tham số', function () {
    $log = ActivityLog::record('process.reopen', null, ['code' => 'v1.1'], actor: $this->admin);
    expect(ActivityText::describe($log))->toBe('Mở lại quá trình v1.1. Lý do: —');

    $log = ActivityLog::record('something.new', null, [], actor: $this->admin);
    expect(ActivityText::describe($log))->toBe('something.new');
});

it('trang Nhân viên: hoạt động gần đây hiện đủ tham số', function () {
    Livewire::actingAs($this->admin)->test(UsersIndex::class)
        ->call('select', $this->em->id)
        ->assertSee('Đổi vai trò: Nhân viên → Trưởng nhóm');
});

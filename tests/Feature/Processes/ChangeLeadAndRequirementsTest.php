<?php

use App\Actions\Processes\ChangeProcessLead;
use App\Actions\Processes\SaveRequirements;
use App\Enums\ProjectRole;
use App\Enums\RequirementKind;
use App\Exceptions\ProcessLockedException;
use App\Livewire\Projects\History;
use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

/*
| F-PRJ-03: Đổi trưởng nhóm của quá trình; sửa yêu cầu sau khi đã mở quá trình.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->cuong = User::factory()->pm()->create(['full_name' => 'Lê Minh Cường']);
    $this->dung = User::factory()->pm()->create(['full_name' => 'Phạm Thu Dung']);
    $this->em = User::factory()->create(['full_name' => 'Trần Văn Em']);
    $this->project = Project::factory()->create(['code' => 'WEB']);
    $this->project->members()->attach($this->cuong, ['project_role' => ProjectRole::Member]);
    $this->project->members()->attach($this->dung, ['project_role' => ProjectRole::Member]);
    $this->project->members()->attach($this->em, ['project_role' => ProjectRole::Member]);

    $this->v10 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.0', 'lead_id' => $this->cuong->id,
        'start_date' => '2026-08-01']);
    $this->v11 = Process::factory()->create(['project_id' => $this->project->id, 'code' => 'v1.1', 'lead_id' => $this->dung->id,
        'start_date' => '2026-11-01', 'previous_process_id' => $this->v10->id]);
    $this->actingAs($this->admin);
});

function historyAt(Project $project, string $code)
{
    return Livewire::test(History::class, ['project' => $project])->call('select', $code);
}

describe('đổi trưởng nhóm', function () {
    it('Quản lý đổi được: người mới thành trưởng nhóm, người cũ ở lại dự án với quyền Nhân viên, có nhật ký', function () {
        $huy = User::factory()->pm()->create(['full_name' => 'Trần Quốc Huy']);

        historyAt($this->project, 'v1.1')
            ->assertSee('Đổi trưởng nhóm')
            ->call('startChangeLead')
            ->set('newLeadId', (string) $huy->id)
            ->call('changeLead')
            ->assertHasNoErrors()
            ->assertSee('Đã đổi trưởng nhóm của v1.1.')
            ->assertSee('Trần Quốc Huy');

        expect($this->v11->fresh()->lead_id)->toBe($huy->id)
            ->and($this->project->members()->whereKey($huy->id)->first()->pivot->project_role)->toBe(ProjectRole::Member)
            ->and($this->project->members()->whereKey($this->dung->id)->first()->pivot->project_role)->toBe(ProjectRole::Member);

        $log = ActivityLog::where('action', 'process.lead_change')->sole();
        expect($log->data)->toMatchArray(['code' => 'v1.1', 'before' => 'Phạm Thu Dung', 'after' => 'Trần Quốc Huy'])
            ->and($log->project_id)->toBe($this->project->id);
    });

    it('người cũ mất quyền quản trị quá trình ngay, người mới có quyền; mỗi quá trình luôn đúng một trưởng nhóm', function () {
        expect($this->dung->can('manage', $this->v11))->toBeTrue();

        app(ChangeProcessLead::class)->handle($this->admin, $this->v11, $this->cuong->id);

        $v11 = $this->v11->fresh();
        expect($this->dung->can('manage', $v11))->toBeFalse()
            ->and($this->cuong->can('manage', $v11))->toBeTrue()
            ->and($this->cuong->can('manage', $this->v10))->toBeTrue()
            ->and($this->dung->can('manage', $this->v10))->toBeFalse()
            ->and($v11->lead_id)->toBe($this->cuong->id);
    });

    it('trưởng nhóm của v1.0 không quản trị được v1.1', function () {
        expect($this->cuong->can('manage', $this->v11))->toBeFalse()
            ->and($this->em->can('manage', $this->v11))->toBeFalse();
    });

    it('chỉ chọn được Trưởng nhóm hoặc Quản lý đang hoạt động', function () {
        $guest = User::factory()->guest()->create();

        foreach ([$this->em, $guest] as $user) {
            historyAt($this->project, 'v1.1')->call('startChangeLead')
                ->set('newLeadId', (string) $user->id)->call('changeLead')->assertHasErrors(['newLeadId' => 'in']);
        }
        historyAt($this->project, 'v1.1')->call('startChangeLead')->call('changeLead')->assertHasErrors(['newLeadId' => 'required']);
        expect($this->v11->fresh()->lead_id)->toBe($this->dung->id);
    });

    it('không phải Quản lý thì không đổi được, kể cả gửi thẳng; không thấy nút', function () {
        $this->actingAs($this->dung);
        historyAt($this->project, 'v1.1')->assertDontSee('Đổi trưởng nhóm')->call('startChangeLead')->assertForbidden();

        expect(fn () => app(ChangeProcessLead::class)->handle($this->dung, $this->v11, $this->cuong->id))
            ->toThrow(AuthorizationException::class);
    });

    it('quá trình đã đóng thì không đổi được trưởng nhóm', function () {
        $this->v10->update(['locked_at' => now(), 'status' => 'done']);

        historyAt($this->project, 'v1.0')->assertDontSee('Đổi trưởng nhóm')->call('startChangeLead')->assertForbidden();
        expect(fn () => app(ChangeProcessLead::class)->handle($this->admin, $this->v10->fresh(), $this->dung->id))
            ->toThrow(AuthorizationException::class);
    });
});

describe('sửa yêu cầu sau khi mở quá trình', function () {
    beforeEach(function () {
        $this->y1 = Requirement::create(['process_id' => $this->v11->id, 'seq' => 1, 'kind' => RequirementKind::Add, 'title' => 'Giao hàng hỏa tốc']);
        $this->y2 = Requirement::create(['process_id' => $this->v11->id, 'seq' => 2, 'kind' => RequirementKind::Remove, 'title' => 'Bỏ thanh toán khi nhận hàng']);
    });

    it('trưởng nhóm của quá trình sửa, thêm, xóa được; đánh số lại Y1, Y2; việc gắn yêu cầu bị xóa vẫn còn', function () {
        $task = Task::factory()->create(['process_id' => $this->v11->id, 'requirement_id' => $this->y1->id]);
        $this->actingAs($this->dung);

        historyAt($this->project, 'v1.1')
            ->call('startEditRequirements')
            ->assertSet('reqDraft.0.title', 'Giao hàng hỏa tốc')
            ->call('removeDraftRequirement', 0)
            ->set('reqDraft.0.kind', 'edit')
            ->set('reqDraft.0.title', 'Thanh toán khi nhận hàng chỉ cho đơn dưới 2 triệu')
            ->call('addDraftRequirement')
            ->set('reqDraft.1.title', 'Thêm mã giảm giá')
            ->set('reqDraft.1.note', 'Theo yêu cầu khách.')
            ->call('saveRequirements')
            ->assertHasNoErrors()
            ->assertSee('Đã lưu yêu cầu của v1.1.');

        $this->get('/projects/WEB?v=v1.1')
            ->assertSeeInOrder(['Y1', 'Sửa', 'Thanh toán khi nhận hàng chỉ cho đơn dưới 2 triệu', 'Y2', 'Thêm', 'Thêm mã giảm giá', 'Theo yêu cầu khách.']);

        $reqs = $this->v11->requirements()->get();
        expect($reqs->pluck('title', 'seq')->all())->toBe([1 => 'Thanh toán khi nhận hàng chỉ cho đơn dưới 2 triệu', 2 => 'Thêm mã giảm giá'])
            ->and($reqs->pluck('kind')->all())->toBe([RequirementKind::Edit, RequirementKind::Add])
            ->and($reqs->last()->note)->toBe('Theo yêu cầu khách.')
            ->and($reqs->first()->id)->toBe($this->y2->id)
            ->and(Requirement::find($this->y1->id))->toBeNull()
            ->and($task->fresh())->not->toBeNull()
            ->and($task->fresh()->requirement_id)->toBeNull();
    });

    it('yêu cầu phải có nội dung', function () {
        historyAt($this->project, 'v1.1')->call('startEditRequirements')
            ->set('reqDraft.0.title', '')->call('saveRequirements')
            ->assertHasErrors(['reqDraft.0.title' => 'required']);
    });

    it('Nhân viên và trưởng nhóm quá trình khác không sửa được, kể cả gửi thẳng', function () {
        foreach ([$this->em, $this->cuong] as $user) {
            $this->actingAs($user);
            historyAt($this->project, 'v1.1')->assertDontSee('Sửa yêu cầu')->call('startEditRequirements')->assertForbidden();
            expect(fn () => app(SaveRequirements::class)->handle($user, $this->v11, []))->toThrow(AuthorizationException::class);
        }
        expect($this->v11->requirements()->count())->toBe(2);
    });

    it('quá trình đã đóng thì yêu cầu bị khóa', function () {
        $this->v11->update(['locked_at' => now(), 'status' => 'done']);

        historyAt($this->project, 'v1.1')->assertDontSee('Sửa yêu cầu')->call('startEditRequirements')->assertForbidden();
        expect(fn () => app(SaveRequirements::class)->handle($this->admin, $this->v11->fresh(), []))->toThrow(ProcessLockedException::class);
        expect($this->v11->requirements()->count())->toBe(2);
    });
});

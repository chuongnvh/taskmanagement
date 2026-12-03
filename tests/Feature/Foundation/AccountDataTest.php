<?php

use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/*
| Bước 1a – Nền dữ liệu: bảng tài khoản, vai trò, dự án, nhật ký (docs/database.md mục 1, 2, 8).
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

describe('vai trò', function () {
    it('có đúng 4 vai trò có sẵn', function () {
        expect(Role::pluck('code')->map->value->sort()->values()->all())
            ->toBe(['admin', 'guest', 'member', 'pm']);
        expect(Role::where('is_system', false)->count())->toBe(0);
    });

    it('chạy RoleSeeder nhiều lần không sinh dòng trùng', function () {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        expect(Role::count())->toBe(4);
    });

    it('chỉ Quản lý và Trưởng nhóm được làm trưởng nhóm quá trình', function () {
        expect(RoleCode::Admin->canLeadProcess())->toBeTrue()
            ->and(RoleCode::Pm->canLeadProcess())->toBeTrue()
            ->and(RoleCode::Member->canLeadProcess())->toBeFalse()
            ->and(RoleCode::Guest->canLeadProcess())->toBeFalse();
    });

    it('tên vai trò hiển thị đúng tiếng Việt', function () {
        expect(RoleCode::Admin->label())->toBe('Quản lý')
            ->and(RoleCode::Pm->label())->toBe('Trưởng nhóm')
            ->and(RoleCode::Member->label())->toBe('Nhân viên')
            ->and(RoleCode::Guest->label())->toBe('Khách');
    });
});

describe('tài khoản', function () {
    it('lưu email chữ thường, bỏ khoảng trắng hai đầu', function () {
        $user = User::factory()->create(['email' => '  Nguyen.An@CongTy.VN ']);

        expect($user->fresh()->email)->toBe('nguyen.an@congty.vn');
    });

    it('không cho hai tài khoản trùng email, kể cả khác chữ hoa thường', function () {
        User::factory()->create(['email' => 'an@congty.vn']);

        User::factory()->create(['email' => 'AN@congty.vn']);
    })->throws(UniqueConstraintViolationException::class);

    it('tài khoản chờ kích hoạt chưa có mật khẩu', function () {
        $user = User::factory()->pending()->create();

        expect($user->fresh()->password)->toBeNull()
            ->and($user->status)->toBe(UserStatus::Pending)
            ->and($user->isActive())->toBeFalse();
    });

    it('không bao giờ trả mật khẩu và khóa xác minh 2 bước ra ngoài', function () {
        $user = User::factory()->create([]);
        DB::table('users')->where('id', $user->id)->update([
            'two_factor_secret' => 'bi-mat',
            'two_factor_recovery_codes' => 'ma-du-phong',
        ]);

        expect(array_keys($user->fresh()->toArray()))
            ->not->toContain('password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes');
    });

    it('nhận biết vai trò của người dùng', function () {
        $admin = User::factory()->admin()->create();
        $pm = User::factory()->pm()->create();

        expect($admin->isAdmin())->toBeTrue()
            ->and($pm->isAdmin())->toBeFalse()
            ->and($pm->hasRole(RoleCode::Pm, RoleCode::Admin))->toBeTrue();
    });
});

describe('cài đặt công ty', function () {
    it('chỉ có một dòng', function () {
        CompanySetting::create(['name' => 'Công ty A']);

        CompanySetting::create(['name' => 'Công ty B']);
    })->throws(LogicException::class);

    it('có giá trị mặc định đúng tài liệu', function () {
        $settings = CompanySetting::create(['name' => 'Công ty A'])->fresh();

        expect($settings->currency)->toBe('VND')
            ->and($settings->timezone)->toBe('Asia/Ho_Chi_Minh')
            ->and($settings->default_locale)->toBe('vi')
            ->and($settings->standard_daily_hours)->toBe('8.00')
            ->and($settings->ot_weekday_multiplier)->toBe('1.50')
            ->and($settings->ot_weekend_multiplier)->toBe('2.00')
            ->and($settings->ot_holiday_multiplier)->toBe('3.00');
    });

    it('không xóa được', function () {
        CompanySetting::create(['name' => 'Công ty A'])->delete();
    })->throws(LogicException::class);
});

describe('dự án', function () {
    it('xóa dự án là xóa mềm', function () {
        $project = Project::factory()->create();

        $project->delete();

        expect(Project::find($project->id))->toBeNull()
            ->and(Project::withTrashed()->find($project->id)->deleted_at)->not->toBeNull();
    });

    it('mã dự án luôn chữ in hoa', function () {
        expect(Project::factory()->create(['code' => ' web '])->code)->toBe('WEB');
    });

    it('thành viên dự án có quyền chỉ xem hoặc nhân viên, ghi ngày tạo', function () {
        $project = Project::factory()->create();
        $user = User::factory()->create();

        $project->members()->attach($user->id, ['project_role' => ProjectRole::View]);

        $pivot = $user->projects()->first()->pivot;
        expect($pivot->project_role)->toBe(ProjectRole::View)
            ->and($pivot->created_at)->not->toBeNull();
    });
});

describe('nhật ký hoạt động', function () {
    it('ghi người đang đăng nhập, đối tượng và dữ liệu', function () {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $this->actingAs($admin);

        $log = ActivityLog::record('role.change', $user, ['before' => 'member', 'after' => 'pm']);

        expect($log->actor_id)->toBe($admin->id)
            ->and($log->entity_type)->toBe('user')
            ->and($log->entity_id)->toBe($user->id)
            ->and($log->fresh()->data)->toBe(['before' => 'member', 'after' => 'pm'])
            ->and($log->created_at)->not->toBeNull();
    });

    it('không sửa được', function () {
        $log = ActivityLog::record('system.test');

        $log->update(['action' => 'khac']);
    })->throws(LogicException::class, 'không được sửa');

    it('không xóa được', function () {
        ActivityLog::record('system.test')->delete();
    })->throws(LogicException::class, 'không được xóa');
});

describe('dữ liệu mẫu', function () {
    beforeEach(function () {
        $this->seed(DatabaseSeeder::class);
    });

    it('đủ 4 vai trò, mỗi vai trò vài người, có tài khoản bị khóa và chờ kích hoạt', function () {
        foreach (RoleCode::cases() as $code) {
            expect(User::where('role_id', Role::byCode($code)->id)->count())->toBeGreaterThanOrEqual(2);
        }

        expect(User::where('status', UserStatus::Locked)->count())->toBe(1)
            ->and(User::where('status', UserStatus::Pending)->count())->toBe(1);
    });

    it('có một Khách được mời vào hai dự án và một Khách vào một dự án', function () {
        $counts = User::whereRelation('role', 'code', RoleCode::Guest->value)
            ->withCount('projects')->pluck('projects_count')->sort()->values()->all();

        expect($counts)->toBe([1, 2]);
    });

    it('đăng nhập được bằng mật khẩu mẫu', function () {
        $admin = User::where('email', 'admin@gonviec.test')->first();

        expect(password_verify(config('gonviec.seed_password'), $admin->password))->toBeTrue();
    });
});

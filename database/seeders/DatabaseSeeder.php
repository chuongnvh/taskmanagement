<?php

namespace Database\Seeders;

use App\Actions\Auth\InviteUser;
use App\Enums\ChangeLevel;
use App\Enums\ProcessSource;
use App\Enums\ProcessStatus;
use App\Enums\ProcessType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\RequirementKind;
use App\Enums\RoleCode;
use App\Enums\TaskLogAction;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserStatus;
use App\Models\CompanySetting;
use App\Models\Process;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Role;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dữ liệu mẫu để thử trên máy (php artisan migrate:fresh --seed).
 * KHÔNG dùng khi cài thật: cài thật dùng "php artisan gonviec:install".
 *
 * Mọi tài khoản mẫu dùng chung mật khẩu SEED_PASSWORD trong .env (mặc định Matkhau@123).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        CompanySetting::create([
            'name' => 'Công ty Mẫu',
            'default_locale' => 'vi',
            'currency' => 'VND',
            'timezone' => 'Asia/Ho_Chi_Minh',
        ]);

        $password = Hash::make(config('gonviec.seed_password'));

        $make = fn (string $email, string $name, RoleCode $role, ?string $title = null, array $extra = []) => User::create([
            'email' => $email,
            'full_name' => $name,
            'password' => $password,
            'role_id' => Role::byCode($role)->id,
            'job_title' => $title,
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
            'locale' => 'vi',
            ...$extra,
        ]);

        // Quản lý
        $an = $make('admin@gonviec.test', 'Nguyễn Văn An', RoleCode::Admin, 'Giám đốc');
        $make('quanly2@gonviec.test', 'Trần Thị Bích', RoleCode::Admin, 'Phó giám đốc');

        // Trưởng nhóm
        $cuong = $make('pm1@gonviec.test', 'Lê Minh Cường', RoleCode::Pm, 'Trưởng nhóm phát triển');
        $dung = $make('pm2@gonviec.test', 'Phạm Thu Dung', RoleCode::Pm, 'Trưởng nhóm thiết kế');

        // Nhân viên
        $em = $make('nv1@gonviec.test', 'Hoàng Văn Em', RoleCode::Member, 'Lập trình viên');
        $giang = $make('nv2@gonviec.test', 'Võ Thị Giang', RoleCode::Member, 'Thiết kế');
        $hai = $make('nv3@gonviec.test', 'Đặng Quốc Hải', RoleCode::Member, 'Kiểm thử');

        // Một tài khoản bị khóa
        $make('nv-khoa@gonviec.test', 'Bùi Văn Khoa', RoleCode::Member, 'Lập trình viên', [
            'status' => UserStatus::Locked,
            'locked_reason' => 'Đã nghỉ việc',
        ]);

        // Khách: một người được mời vào hai dự án, một người vào một dự án
        $khach1 = $make('khach1@gonviec.test', 'Đối tác Minh Long', RoleCode::Guest, null);
        $khach2 = $make('khach2@gonviec.test', 'Khách hàng Sao Mai', RoleCode::Guest, null);

        // Dự án mẫu
        $web = Project::create([
            'name' => 'Ra mắt website',
            'code' => 'WEB',
            'description' => 'Website giới thiệu công ty và đặt hàng trực tuyến',
            'client_name' => 'Phòng Kinh doanh',
            'created_by' => $an->id,
            'color' => '#3B82F6',
            'status' => ProjectStatus::Active,
            'start_date' => '2026-09-01',
            'target_date' => '2027-01-31',
            'budget_amount' => 0,
        ]);

        $app = Project::create([
            'name' => 'Ứng dụng nội bộ',
            'code' => 'APP',
            'description' => 'Ứng dụng quản lý kho cho chi nhánh',
            'client_name' => 'Phòng Vận hành',
            'created_by' => $an->id,
            'color' => '#10B981',
            'status' => ProjectStatus::Active,
            'start_date' => '2026-10-15',
            'target_date' => '2027-03-31',
            'budget_amount' => 0,
        ]);

        $crm = Project::create([
            'name' => 'Chuyển đổi CRM',
            'code' => 'CRM',
            'description' => 'Chuyển dữ liệu khách hàng sang hệ thống mới',
            'client_name' => 'Phòng Chăm sóc khách hàng',
            'created_by' => $an->id,
            'color' => '#8B5CF6',
            'status' => ProjectStatus::Done,
            'start_date' => '2026-03-01',
            'target_date' => '2026-08-31',
            'budget_amount' => 0,
        ]);

        $member = ['project_role' => ProjectRole::Member];
        $view = ['project_role' => ProjectRole::View];

        $web->members()->attach([
            $cuong->id => $member, $dung->id => $member, $em->id => $member, $giang->id => $member,
            $khach1->id => $view, $khach2->id => $view,
        ]);
        $app->members()->attach([
            $cuong->id => $member, $em->id => $member, $hai->id => $member,
            $khach1->id => $view,
        ]);
        $crm->members()->attach([
            $dung->id => $member, $giang->id => $member, $hai->id => $member,
        ]);

        // Ngày lễ mẫu, quá trình, yêu cầu và công việc mẫu (giai đoạn 2).
        $this->call(HolidaySeeder::class);
        $this->seedProcesses($an, $web, $app, compact('cuong', 'dung', 'em', 'giang', 'hai'));

        // Một tài khoản chờ kích hoạt: mời bằng đúng luồng thật (InviteUser), thư mời ghi vào
        // storage/logs/laravel.log. Link kích hoạt được in ra khi chạy migrate:fresh --seed.
        $invite = app(InviteUser::class)->handle(
            'nv-moi@gonviec.test',
            'Ngô Thị Lan',
            Role::byCode(RoleCode::Member),
            [$web->id => ProjectRole::Member->value],
            $an,
        );
        $this->command?->info('Link kích hoạt mẫu (nv-moi@gonviec.test): '.$invite['url']);
    }

    /**
     * Quá trình mẫu, ngày tính theo hôm nay để dữ liệu luôn "đang chạy" khi thử:
     * - WEB v1.0 đã đóng (trưởng nhóm Cường), WEB v1.1 đang làm (trưởng nhóm Dung) với đủ các trạng thái việc,
     *   có việc trễ hạn, việc chờ kiểm tra đã qua hạn, việc báo vướng mắc, việc bị hủy.
     * - APP v1.0 đang làm (trưởng nhóm Cường).
     *
     * @param  array<string, User>  $u
     */
    private function seedProcesses(User $admin, Project $web, Project $app, array $u): void
    {
        $today = now(CompanySetting::timezone())->startOfDay();
        $d = fn (int $days) => $today->copy()->addDays($days)->toDateString();

        // ---------------- WEB v1.0: đã đóng
        $v10 = Process::create([
            'project_id' => $web->id, 'code' => 'v1.0', 'name' => 'Xây dựng website',
            'type' => ProcessType::Build, 'change_level' => ChangeLevel::Major, 'source' => ProcessSource::Management,
            'reason' => 'Công ty cần website giới thiệu và đặt hàng trực tuyến.',
            'lead_id' => $u['cuong']->id, 'start_date' => $d(-100), 'planned_end_date' => $d(-50),
            'status' => ProcessStatus::Doing, 'created_by' => $admin->id,
        ]);
        $y1 = $this->requirement($v10, 1, RequirementKind::Add, 'Trang giới thiệu công ty');
        $y2 = $this->requirement($v10, 2, RequirementKind::Add, 'Giỏ hàng và đặt hàng trực tuyến');
        $this->task($v10, $y1, 'Thiết kế giao diện trang chủ', $u['giang'], -100, -85, TaskStatus::Done, 100, $u['cuong']);
        $this->task($v10, $y1, 'Lập trình trang giới thiệu', $u['em'], -84, -70, TaskStatus::Done, 100, $u['cuong']);
        $this->task($v10, $y2, 'Lập trình giỏ hàng', $u['em'], -70, -55, TaskStatus::Done, 100, $u['cuong']);
        $v10->update([
            'status' => ProcessStatus::Done, 'locked_at' => now(), 'actual_end_date' => $d(-48),
        ]);

        // ---------------- WEB v1.1: đang làm
        $v11 = Process::create([
            'project_id' => $web->id, 'code' => 'v1.1', 'name' => 'Thêm giao hàng hỏa tốc',
            'type' => ProcessType::Request, 'change_level' => ChangeLevel::Minor, 'source' => ProcessSource::Customer,
            'reason' => 'Khách hàng cần nhận hàng trong ngày ở nội thành.',
            'lead_id' => $u['dung']->id, 'start_date' => $d(-20), 'planned_end_date' => $d(25),
            'status' => ProcessStatus::Doing, 'previous_process_id' => $v10->id, 'created_by' => $admin->id,
        ]);
        $r1 = $this->requirement($v11, 1, RequirementKind::Add, 'Thêm lựa chọn giao hàng hỏa tốc', 'Chỉ áp dụng nội thành, đơn đặt trước 14 giờ.');
        $r2 = $this->requirement($v11, 2, RequirementKind::Edit, 'Sửa trang thanh toán', 'Hiện phí giao hỏa tốc riêng.');
        $r3 = $this->requirement($v11, 3, RequirementKind::Remove, 'Bỏ thanh toán khi nhận hàng cho đơn trên 5 triệu');
        $lead = $u['dung'];
        $this->task($v11, $r1, 'Khảo sát đơn vị giao hàng', $u['giang'], -20, -14, TaskStatus::Done, 100, $lead);
        $this->task($v11, $r1, 'Kết nối API đơn vị giao hàng', $u['em'], -13, 5, TaskStatus::Doing, 40, $u['em'], needsHelp: true);
        $this->task($v11, $r2, 'Thiết kế lại trang thanh toán', $u['giang'], -12, -2, TaskStatus::Review, 100, $u['giang']);
        $this->task($v11, $r2, 'Lập trình phí giao hỏa tốc', $u['em'], -6, -2, TaskStatus::Todo, 0, null);
        $this->task($v11, $r3, 'Ẩn thanh toán khi nhận hàng', $u['giang'], -5, 3, TaskStatus::Rework, 80, $lead);
        $this->task($v11, null, 'Kiểm thử toàn bộ luồng đặt hàng', $u['dung'], 6, 20, TaskStatus::Todo, 0, null);
        $this->task($v11, $r1, 'Giao hàng bằng xe máy điện', $u['em'], -10, 0, TaskStatus::Cancelled, 0, $lead);

        // ---------------- APP v1.0: đang làm
        $a10 = Process::create([
            'project_id' => $app->id, 'code' => 'v1.0', 'name' => 'Ứng dụng quản lý kho',
            'type' => ProcessType::Build, 'change_level' => ChangeLevel::Major, 'source' => ProcessSource::Management,
            'reason' => 'Chi nhánh cần theo dõi tồn kho hằng ngày.',
            'lead_id' => $u['cuong']->id, 'start_date' => $d(-10), 'planned_end_date' => $d(40),
            'status' => ProcessStatus::Doing, 'created_by' => $admin->id,
        ]);
        $k1 = $this->requirement($a10, 1, RequirementKind::Add, 'Nhập, xuất kho bằng mã vạch');
        $this->task($a10, $k1, 'Thiết kế cơ sở dữ liệu kho', $u['hai'], -10, 2, TaskStatus::Doing, 30, $u['hai']);
        $this->task($a10, $k1, 'Màn hình quét mã vạch', $u['em'], 3, 15, TaskStatus::Todo, 0, null);
    }

    private function requirement(Process $process, int $seq, RequirementKind $kind, string $title, ?string $note = null): Requirement
    {
        return Requirement::create([
            'process_id' => $process->id, 'seq' => $seq, 'kind' => $kind, 'title' => $title, 'note' => $note,
        ]);
    }

    /** Một việc mẫu kèm một dòng nhật ký phản ánh lần đổi trạng thái gần nhất. */
    private function task(
        Process $process, ?Requirement $requirement, string $title, User $assignee, int $start, int $due,
        TaskStatus $status, int $pct, ?User $by, bool $needsHelp = false,
    ): Task {
        $today = now(CompanySetting::timezone())->startOfDay();

        $task = Task::create([
            'process_id' => $process->id, 'requirement_id' => $requirement?->id, 'title' => $title,
            'assignee_id' => $assignee->id, 'priority' => $needsHelp ? TaskPriority::High : TaskPriority::Normal,
            'start_date' => $today->copy()->addDays($start)->toDateString(),
            'due_date' => $today->copy()->addDays($due)->toDateString(),
            'progress_pct' => $pct, 'status' => $status, 'needs_help' => $needsHelp,
            'completed_at' => $status === TaskStatus::Done ? now() : null,
            'created_by' => $process->lead_id,
        ]);

        if ($by !== null) {
            $action = match ($status) {
                TaskStatus::Done => TaskLogAction::Confirm,
                TaskStatus::Review => TaskLogAction::Submit,
                TaskStatus::Rework => TaskLogAction::Return,
                TaskStatus::Cancelled => TaskLogAction::Cancel,
                default => TaskLogAction::Progress,
            };

            TaskProgressLog::create([
                'task_id' => $task->id, 'user_id' => $by->id, 'action' => $action,
                'pct_before' => $action === TaskLogAction::Progress ? 0 : $pct, 'pct_after' => $pct,
                'status_before' => $action === TaskLogAction::Progress ? TaskStatus::Todo : TaskStatus::Review,
                'status_after' => $status,
                'note' => match ($action) {
                    TaskLogAction::Return => 'Còn hiện lựa chọn cũ trên điện thoại.',
                    TaskLogAction::Cancel => 'Đơn vị giao hàng không hỗ trợ.',
                    TaskLogAction::Progress => $needsHelp ? 'Chưa có tài khoản thử của đơn vị giao hàng.' : 'Đã xong phần đầu.',
                    default => null,
                },
                'needs_help' => $needsHelp,
            ]);
        }

        return $task;
    }
}

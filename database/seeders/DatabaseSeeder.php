<?php

namespace Database\Seeders;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\CompanySetting;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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

        // Một tài khoản chờ kích hoạt (đã được mời, chưa đặt mật khẩu)
        $make('nv-moi@gonviec.test', 'Ngô Thị Lan', RoleCode::Member, 'Kế toán', [
            'status' => UserStatus::Pending,
            'password' => null,
            'email_verified_at' => null,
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

        // Lời mời đang chờ của tài khoản chờ kích hoạt (mã gốc không lưu; liên kết thật tạo ở F-USR-01)
        Invitation::create([
            'email' => 'nv-moi@gonviec.test',
            'role_id' => Role::byCode(RoleCode::Member)->id,
            'project_roles' => [(string) $web->id => ProjectRole::Member->value],
            'token_hash' => hash('sha256', Str::random(40)),
            'invited_by' => $an->id,
            'expires_at' => now()->addDays(7),
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Actions\Auth\InviteUser;
use App\Enums\AnswerKind;
use App\Enums\ChangeLevel;
use App\Enums\DayType;
use App\Enums\DocumentKind;
use App\Enums\ProcessSource;
use App\Enums\ProcessStatus;
use App\Enums\ProcessType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\QuestionStatus;
use App\Enums\RequirementKind;
use App\Enums\RoleCode;
use App\Enums\TaskLogAction;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Enums\UserStatus;
use App\Models\Answer;
use App\Models\CompanySetting;
use App\Models\Document;
use App\Models\EmployeeRate;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Requirement;
use App\Models\Role;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\TimeCostCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
            'color' => '#22C55E',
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
            'color' => '#A855F7',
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

        // Tệp tài liệu của lần tạo dữ liệu mẫu trước (cơ sở dữ liệu đã bị xóa) – chỉ dọn ổ cục bộ của máy phát triển.
        if (config('gonviec.documents_disk') === 'documents') {
            foreach (Storage::disk('documents')->directories() as $dir) {
                Storage::disk('documents')->deleteDirectory($dir);
            }
        }

        // Ngày lễ mẫu, quá trình, yêu cầu, công việc và tài liệu mẫu (giai đoạn 2, 3).
        $this->call(HolidaySeeder::class);
        $this->seedProcesses($an, $web, $app, compact('cuong', 'dung', 'em', 'giang', 'hai', 'khach1'));
        // Đơn giá và giờ làm mẫu (giai đoạn 4).
        $this->seedTimeCosts($an, compact('cuong', 'dung', 'em', 'giang', 'hai'));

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
        // Tài liệu phải tạo trước khi khóa quá trình (quá trình đã đóng không thêm tài liệu được).
        $this->document($v10, 'Đặc tả website v1.0', DocumentKind::Requirement, $admin);
        $this->document($v10, 'Biên bản nghiệm thu v1.0', DocumentKind::Minutes, $u['cuong']);
        $q = $this->question($v10, $admin, $u['cuong'], 'Website có cần bản tiếng Anh không?', 'Khách hỏi trong buổi họp đầu.');
        $this->answer($q, $u['cuong'], 'Chưa cần ở v1.0, để quá trình sau.', AnswerKind::First);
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
        // Tài liệu mẫu: một tài liệu 2 phiên bản, một bản thiết kế, một tệp gắn với việc.
        $spec = $this->document($v11, 'Yêu cầu giao hàng hỏa tốc', DocumentKind::Requirement, $admin);
        $this->document($v11, 'Yêu cầu giao hàng hỏa tốc', DocumentKind::Requirement, $lead, root: $spec);
        $this->document($v11, 'Thiết kế trang thanh toán', DocumentKind::Design, $u['giang']);
        $this->document($v11, 'Tài liệu API đơn vị giao hàng', DocumentKind::Other, $u['em'],
            task: Task::where('title', 'Kết nối API đơn vị giao hàng')->first());
        // Hỏi đáp mẫu: một câu gấp chờ trả lời gắn với việc, một câu của Khách có câu trả lời bị thay thế,
        // một câu đã trả lời rồi người hỏi hỏi tiếp (về Chờ trả lời).
        $this->question($v11, $u['em'], $lead, 'Đơn vị giao hàng có môi trường thử không?',
            'Cần tài khoản thử để kết nối API.', urgent: true, task: Task::where('title', 'Kết nối API đơn vị giao hàng')->first());
        $q = $this->question($v11, $u['khach1'], $lead, 'Phí giao hỏa tốc tính theo km hay cố định?');
        $old = $this->answer($q, $lead, 'Cố định 30.000 cho mọi đơn nội thành.', AnswerKind::First);
        $new = $this->answer($q, $lead, 'Theo km: 5.000 mỗi km, tối thiểu 20.000.', AnswerKind::Replace);
        $old->update(['superseded_by' => $new->id]);
        $q = $this->question($v11, $u['giang'], $lead, 'Nút giao hỏa tốc đặt ở bước nào của thanh toán?');
        $this->answer($q, $lead, 'Ở bước chọn địa chỉ giao hàng.', AnswerKind::First);
        $this->answer($q, $u['giang'], 'Nếu địa chỉ ngoài nội thành thì ẩn nút hay làm mờ?', AnswerKind::Followup);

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

    /**
     * Đơn giá và giờ làm mẫu:
     * - Em có lịch sử đơn giá (tăng từ 01/10/2026); Hải chưa có đơn giá (giờ của Hải hiện "Chưa có đơn giá").
     * - WEB v1.0 (đã đóng): giờ đều đã duyệt. WEB v1.1: Em nhập 6 giờ rồi thêm 3,5 giờ cùng ngày (có làm thêm),
     *   Giang có giờ đã duyệt, giờ bị trả lại và giờ Thứ Bảy chờ duyệt. APP v1.0: Hải nhập giờ chờ duyệt.
     * Mọi dòng tính tiền qua TimeCostCalculator, giống khi người dùng nhập thật.
     *
     * @param  array<string, User>  $u
     */
    private function seedTimeCosts(User $admin, array $u): void
    {
        $rate = fn (User $who, int $amount, string $from, ?string $to = null, ?string $note = null) => EmployeeRate::create([
            'user_id' => $who->id, 'hourly_rate' => $amount, 'effective_from' => $from, 'effective_to' => $to,
            'note' => $note, 'created_by' => $admin->id,
        ]);
        $rate($admin, 400000, '2026-01-01');
        $rate($u['cuong'], 300000, '2026-01-01');
        $rate($u['dung'], 300000, '2026-01-01');
        $rate($u['em'], 180000, '2026-01-01', '2026-09-30');
        $rate($u['em'], 200000, '2026-10-01', null, 'Tăng lương từ tháng 10');
        $rate($u['giang'], 220000, '2026-01-01');

        $today = CarbonImmutable::now(CompanySetting::timezone())->startOfDay();
        // Ngày thường thứ $n tính lùi từ hôm qua (1 = ngày thường gần nhất).
        $weekday = function (int $n) use ($today): string {
            $day = $today;
            while ($n > 0) {
                $day = $day->subDay();
                if (! $day->isWeekend()) {
                    $n--;
                }
            }

            return $day->toDateString();
        };
        $task = fn (string $title) => Task::where('title', $title)->firstOrFail();
        $dung = $u['dung'];

        // WEB v1.0 (đã đóng): giờ đã duyệt bởi trưởng nhóm Cường.
        $this->timeEntry($task('Lập trình giỏ hàng'), $today->subDays(60)->startOfWeek()->addDays(1)->toDateString(), 8, $u['cuong']);
        $this->timeEntry($task('Thiết kế giao diện trang chủ'), $today->subDays(90)->startOfWeek()->addDays(2)->toDateString(), 7.5, $u['cuong']);

        // WEB v1.1
        $this->timeEntry($task('Khảo sát đơn vị giao hàng'), $weekday(12), 8, $dung, 'Khảo sát 3 đơn vị');
        $this->timeEntry($task('Thiết kế lại trang thanh toán'), $weekday(6), 8, $dung);
        $this->timeEntry($task('Thiết kế lại trang thanh toán'), $weekday(4), 5, rejectedBy: $dung, reason: 'Ngày này đã nhập ở việc khác, kiểm tra lại.');
        $this->timeEntry($task('Thiết kế lại trang thanh toán'), $today->previous(CarbonImmutable::SATURDAY)->toDateString(), 3, note: 'Sửa gấp theo góp ý');
        $this->timeEntry($task('Kết nối API đơn vị giao hàng'), $weekday(2), 6, note: 'Đọc tài liệu API');
        $this->timeEntry($task('Kết nối API đơn vị giao hàng'), $weekday(2), 3.5, note: 'Viết phần lấy phí giao');
        $this->timeEntry($task('Kết nối API đơn vị giao hàng'), $weekday(1), 4);

        // APP v1.0: Hải chưa có đơn giá.
        $this->timeEntry($task('Thiết kế cơ sở dữ liệu kho'), $weekday(1), 6, note: 'Vẽ sơ đồ bảng');
    }

    /** Một dòng giờ mẫu của người được giao việc; có $approvedBy thì đã duyệt, có $rejectedBy thì đã trả lại. */
    private function timeEntry(Task $task, string $date, float $hours, ?User $approvedBy = null, ?string $note = null, ?User $rejectedBy = null, ?string $reason = null): TimeEntry
    {
        $entry = TimeEntry::create([
            'user_id' => $task->assignee_id, 'task_id' => $task->id, 'process_id' => $task->process_id,
            'project_id' => $task->process->project_id, 'work_date' => $date, 'hours' => $hours, 'note' => $note,
            'day_type' => DayType::Weekday, 'multiplier' => 1, 'status' => TimeEntryStatus::Submitted,
        ]);
        app(TimeCostCalculator::class)->recalculateDay($task->assignee_id, $date);

        if ($approvedBy) {
            $entry->refresh()->update(['status' => TimeEntryStatus::Approved, 'reviewed_by' => $approvedBy->id, 'reviewed_at' => now()]);
        } elseif ($rejectedBy) {
            $entry->refresh()->update(['status' => TimeEntryStatus::Rejected, 'reviewed_by' => $rejectedBy->id, 'reviewed_at' => now(), 'reject_reason' => $reason]);
            app(TimeCostCalculator::class)->recalculateDay($task->assignee_id, $date);
        }

        return $entry;
    }

    /**
     * Một tài liệu mẫu là tệp PDF thật một trang (xem trước được trong trình duyệt).
     * Có $root thì là phiên bản mới của tài liệu đó.
     */
    private function document(Process $process, string $name, DocumentKind $kind, User $by, ?Task $task = null, ?Document $root = null): Document
    {
        $disk = config('gonviec.documents_disk');
        $version = $root ? Document::query()->group($root->id)->max('version_no') + 1 : 1;
        $fileName = Str::slug($name).($version > 1 ? '-v'.$version : '').'.pdf';
        $content = self::samplePdf(Str::ascii($name).' - v'.$version);
        $path = 'project-'.$process->project_id.'/process-'.$process->id.'/'.Str::uuid();
        Storage::disk($disk)->put($path, $content);

        return Document::create([
            'project_id' => $process->project_id, 'process_id' => $process->id,
            'task_id' => $root?->task_id ?? $task?->id, 'root_document_id' => $root?->id, 'version_no' => $version,
            'name' => $root?->name ?? $name, 'kind' => $root?->kind ?? $kind,
            'disk' => $disk, 'storage_path' => $path, 'original_name' => $fileName, 'extension' => 'pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => strlen($content), 'uploaded_by' => $by->id,
        ]);
    }

    /** Tệp PDF tối giản một trang có một dòng chữ (chữ không dấu vì dùng phông chuẩn Helvetica). */
    private static function samplePdf(string $text): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 24 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function question(Process $process, User $by, User $to, string $title, ?string $body = null, bool $urgent = false, ?Task $task = null): Question
    {
        return Question::create([
            'process_id' => $process->id, 'task_id' => $task?->id, 'title' => $title, 'body' => $body,
            'asked_by' => $by->id, 'asked_to' => $to->id, 'urgent' => $urgent, 'status' => QuestionStatus::Open,
        ]);
    }

    /** Thêm một dòng vào chuỗi trả lời; hỏi tiếp đưa câu hỏi về Chờ trả lời, còn lại là Đã trả lời. */
    private function answer(Question $question, User $by, string $body, AnswerKind $kind): Answer
    {
        $question->update(['status' => $kind === AnswerKind::Followup ? QuestionStatus::Open : QuestionStatus::Answered]);

        return Answer::create([
            'question_id' => $question->id, 'process_id' => $question->process_id, 'body' => $body,
            'answered_by' => $by->id, 'kind' => $kind,
        ]);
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

<?php

use App\Enums\HolidayKind;
use App\Enums\RequirementKind;
use App\Enums\TaskLogAction;
use App\Enums\TaskStatus;
use App\Exceptions\ProcessLockedException;
use App\Models\Document;
use App\Models\Holiday;
use App\Models\Process;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Support\UploadGuard;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/*
| Bước 2a – Nền dữ liệu quá trình, yêu cầu, công việc, nhật ký tiến độ, ngày lễ (database.md mục 2–5).
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

describe('quá trình', function () {
    it('mã quá trình duy nhất trong một dự án, trùng ở dự án khác thì được', function () {
        $project = Project::factory()->create();
        Process::factory()->create(['project_id' => $project->id, 'code' => 'v1.0']);
        Process::factory()->create(['code' => 'v1.0']); // dự án khác

        Process::factory()->create(['project_id' => $project->id, 'code' => 'v1.0']);
    })->throws(UniqueConstraintViolationException::class);

    it('dự án liệt kê quá trình mới nhất ở trên', function () {
        $project = Project::factory()->create();
        Process::factory()->create(['project_id' => $project->id, 'code' => 'v1.0', 'start_date' => '2026-01-01']);
        Process::factory()->create(['project_id' => $project->id, 'code' => 'v1.1', 'start_date' => '2026-06-01']);

        expect($project->processes->pluck('code')->all())->toBe(['v1.1', 'v1.0']);
    });

    it('tiến độ quá trình = trung bình % theo trọng số, bỏ việc Hủy', function () {
        $process = Process::factory()->create();
        // Trọng số 3 ngày làm việc ở 100%, trọng số 1 ở 0%, việc Hủy trọng số lớn không tính.
        Task::factory()->create(['process_id' => $process->id, 'start_date' => '2026-12-07', 'due_date' => '2026-12-09', 'progress_pct' => 100, 'status' => TaskStatus::Done]);
        Task::factory()->create(['process_id' => $process->id, 'start_date' => '2026-12-10', 'due_date' => '2026-12-10', 'progress_pct' => 0]);
        Task::factory()->create(['process_id' => $process->id, 'start_date' => '2026-12-01', 'due_date' => '2026-12-31', 'progress_pct' => 0, 'status' => TaskStatus::Cancelled]);

        expect($process->progress())->toBe(75);
    });

    it('trọng số sửa tay được dùng thay cho số ngày làm việc', function () {
        $process = Process::factory()->create();
        Task::factory()->create(['process_id' => $process->id, 'start_date' => '2026-12-07', 'due_date' => '2026-12-09', 'progress_pct' => 100, 'weight_override' => 1]);
        Task::factory()->create(['process_id' => $process->id, 'start_date' => '2026-12-10', 'due_date' => '2026-12-10', 'progress_pct' => 0]);

        expect($process->progress())->toBe(50);
    });

    it('quá trình chưa có việc thì tiến độ 0', function () {
        expect(Process::factory()->create()->progress())->toBe(0);
    });
});

describe('quá trình đã đóng chỉ được xem', function () {
    beforeEach(function () {
        $this->process = Process::factory()->create();
        $this->task = Task::factory()->create(['process_id' => $this->process->id]);
        $this->requirement = Requirement::create(['process_id' => $this->process->id, 'seq' => 1, 'kind' => RequirementKind::Add, 'title' => 'Y1']);
        $this->process->update(['locked_at' => now()]);
    });

    it('không thêm được việc', function () {
        Task::factory()->create(['process_id' => $this->process->id]);
    })->throws(ProcessLockedException::class, 'đã đóng, chỉ được xem');

    it('không sửa, không xóa được việc', function () {
        expect(fn () => $this->task->update(['title' => 'Khác']))->toThrow(ProcessLockedException::class)
            ->and(fn () => $this->task->delete())->toThrow(ProcessLockedException::class);
    });

    it('không thêm, sửa được yêu cầu', function () {
        expect(fn () => $this->requirement->update(['title' => 'Khác']))->toThrow(ProcessLockedException::class)
            ->and(fn () => Requirement::create(['process_id' => $this->process->id, 'seq' => 2, 'kind' => RequirementKind::Add, 'title' => 'Y2']))
            ->toThrow(ProcessLockedException::class);
    });

    it('không thêm được nhật ký tiến độ', function () {
        TaskProgressLog::create([
            'task_id' => $this->task->id, 'user_id' => $this->task->assignee_id, 'action' => TaskLogAction::Progress,
            'pct_before' => 0, 'pct_after' => 10, 'status_before' => TaskStatus::Todo, 'status_after' => TaskStatus::Doing,
        ]);
    })->throws(ProcessLockedException::class);

    it('mở lại quá trình thì sửa được', function () {
        $this->process->update(['locked_at' => null]);

        $this->task->update(['title' => 'Khác']);
        expect($this->task->fresh()->title)->toBe('Khác');
    });
});

describe('công việc', function () {
    it('tự tính số ngày làm việc khi tạo và khi đổi ngày', function () {
        $task = Task::factory()->create(['start_date' => '2026-12-07', 'due_date' => '2026-12-11']);
        expect($task->planned_days)->toBe(5);

        $task->update(['due_date' => '2026-12-15']); // thêm Thứ Hai, Thứ Ba tuần sau
        expect($task->fresh()->planned_days)->toBe(7);
    });

    it('số ngày làm việc bỏ ngày lễ trong khoảng', function () {
        Holiday::create(['holiday_date' => '2026-09-02', 'name' => 'Quốc khánh', 'kind' => HolidayKind::Holiday]);

        expect(Task::factory()->create(['start_date' => '2026-08-31', 'due_date' => '2026-09-04'])->planned_days)->toBe(4);
    });

    it('trễ hạn chỉ khi qua hạn chót và đang Chưa làm, Đang làm hoặc Lỗi sửa lại', function (TaskStatus $status, bool $overdue) {
        $today = Carbon::parse('2026-12-07')->toImmutable();
        $task = Task::factory()->make(['due_date' => '2026-12-04', 'status' => $status]);

        expect($task->isOverdue($today))->toBe($overdue);
    })->with([
        'Chưa làm' => [TaskStatus::Todo, true],
        'Đang làm' => [TaskStatus::Doing, true],
        'Lỗi, sửa lại' => [TaskStatus::Rework, true],
        'Đã làm, chờ kiểm tra' => [TaskStatus::Review, false],
        'Hoàn thành' => [TaskStatus::Done, false],
        'Hủy' => [TaskStatus::Cancelled, false],
    ]);

    it('đúng hạn chót hôm nay thì chưa trễ', function () {
        $task = Task::factory()->make(['due_date' => '2026-12-07', 'status' => TaskStatus::Doing]);

        expect($task->isOverdue(Carbon::parse('2026-12-07')->toImmutable()))->toBeFalse();
    });

    it('xóa việc là xóa mềm', function () {
        $task = Task::factory()->create();
        $task->delete();

        expect(Task::find($task->id))->toBeNull()
            ->and(Task::withTrashed()->find($task->id))->not->toBeNull();
    });

    it('trạng thái theo % tiến độ: 0% Chưa làm, 1–99% Đang làm, 100% chờ kiểm tra', function () {
        expect(TaskStatus::fromProgress(0))->toBe(TaskStatus::Todo)
            ->and(TaskStatus::fromProgress(1))->toBe(TaskStatus::Doing)
            ->and(TaskStatus::fromProgress(99))->toBe(TaskStatus::Doing)
            ->and(TaskStatus::fromProgress(100))->toBe(TaskStatus::Review);
    });
});

describe('nhật ký tiến độ', function () {
    it('chỉ thêm, không sửa, không xóa', function () {
        $task = Task::factory()->create();
        $log = TaskProgressLog::create([
            'task_id' => $task->id, 'user_id' => $task->assignee_id, 'action' => TaskLogAction::Progress,
            'pct_before' => 0, 'pct_after' => 30, 'status_before' => TaskStatus::Todo, 'status_after' => TaskStatus::Doing,
        ]);

        expect($log->created_at)->not->toBeNull()
            ->and(fn () => $log->update(['note' => 'x']))->toThrow(LogicException::class, 'không được sửa')
            ->and(fn () => $log->delete())->toThrow(LogicException::class, 'không được xóa');
    });
});

describe('ngày lễ', function () {
    it('không trùng ngày', function () {
        Holiday::create(['holiday_date' => '2026-09-02', 'name' => 'A', 'kind' => HolidayKind::Holiday]);
        Holiday::create(['holiday_date' => '2026-09-02', 'name' => 'B', 'kind' => HolidayKind::Holiday]);
    })->throws(UniqueConstraintViolationException::class);

    it('ngày nghỉ bù phải là Thứ Hai đến Thứ Sáu và trỏ về một ngày lễ', function () {
        $holiday = Holiday::create(['holiday_date' => '2026-04-26', 'name' => 'Giỗ Tổ', 'kind' => HolidayKind::Holiday]);

        expect(fn () => Holiday::create(['holiday_date' => '2026-05-02', 'name' => 'Bù', 'kind' => HolidayKind::Compensatory, 'compensates_holiday_id' => $holiday->id]))
            ->toThrow(ValidationException::class, 'Thứ Hai đến Thứ Sáu')
            ->and(fn () => Holiday::create(['holiday_date' => '2026-04-27', 'name' => 'Bù', 'kind' => HolidayKind::Compensatory]))
            ->toThrow(ValidationException::class, 'ngày lễ được bù');
    });

    it('một ngày lễ chỉ có một ngày nghỉ bù', function () {
        $holiday = Holiday::create(['holiday_date' => '2026-04-26', 'name' => 'Giỗ Tổ', 'kind' => HolidayKind::Holiday]);
        Holiday::create(['holiday_date' => '2026-04-27', 'name' => 'Bù 1', 'kind' => HolidayKind::Compensatory, 'compensates_holiday_id' => $holiday->id]);

        Holiday::create(['holiday_date' => '2026-04-28', 'name' => 'Bù 2', 'kind' => HolidayKind::Compensatory, 'compensates_holiday_id' => $holiday->id]);
    })->throws(UniqueConstraintViolationException::class);

    it('xóa ngày lễ thì xóa luôn ngày nghỉ bù đi kèm', function () {
        $holiday = Holiday::create(['holiday_date' => '2026-04-26', 'name' => 'Giỗ Tổ', 'kind' => HolidayKind::Holiday]);
        Holiday::create(['holiday_date' => '2026-04-27', 'name' => 'Bù', 'kind' => HolidayKind::Compensatory, 'compensates_holiday_id' => $holiday->id]);

        $holiday->delete();

        expect(Holiday::count())->toBe(0);
    });

    it('ngày nghỉ bù không lặp lại hằng năm', function () {
        $holiday = Holiday::create(['holiday_date' => '2026-04-26', 'name' => 'Giỗ Tổ', 'kind' => HolidayKind::Holiday]);
        $comp = Holiday::create(['holiday_date' => '2026-04-27', 'name' => 'Bù', 'kind' => HolidayKind::Compensatory, 'compensates_holiday_id' => $holiday->id, 'repeats_yearly' => true]);

        expect($comp->fresh()->repeats_yearly)->toBeFalse();
    });
});

describe('dữ liệu mẫu', function () {
    beforeEach(function () {
        $this->seed(DatabaseSeeder::class);
    });

    it('có quá trình đã đóng và đang làm, mỗi quá trình đúng một trưởng nhóm là Trưởng nhóm hoặc Quản lý', function () {
        expect(Process::count())->toBe(3)
            ->and(Process::whereNotNull('locked_at')->count())->toBe(1);

        foreach (Process::with('lead.role')->get() as $process) {
            expect($process->lead->roleCode()->canLeadProcess())->toBeTrue()
                ->and($process->project->members()->whereKey($process->lead_id)->exists())->toBeTrue();
        }
    });

    it('quá trình đang làm có đủ các trạng thái việc để thử', function () {
        $statuses = Process::where('code', 'v1.1')->sole()->tasks->pluck('status')->unique();

        foreach (TaskStatus::cases() as $status) {
            expect($statuses)->toContain($status);
        }
    });

    it('có tài liệu mẫu: tệp thật trên ổ, một tài liệu nhiều phiên bản, một tệp gắn với việc', function () {
        $documents = Document::all();

        expect($documents)->toHaveCount(6)
            ->and($documents->max('version_no'))->toBe(2)
            ->and($documents->whereNotNull('task_id'))->toHaveCount(1);
        foreach ($documents as $document) {
            Storage::disk('documents')->assertExists($document->storage_path);
            expect(Storage::disk('documents')->get($document->storage_path))->toStartWith('%PDF-1.4')
                ->and(UploadGuard::hasExecutableContent(Storage::disk('documents')->path($document->storage_path)))->toBeFalse();
        }
    });

    it('người được giao việc đều là thành viên dự án', function () {
        foreach (Task::with('process.project')->get() as $task) {
            expect($task->process->project->members()->whereKey($task->assignee_id)->exists())->toBeTrue();
        }
    });

    it('có ngày lễ và một ngày nghỉ bù', function () {
        expect(Holiday::where('kind', HolidayKind::Compensatory)->count())->toBe(1);
    });
});

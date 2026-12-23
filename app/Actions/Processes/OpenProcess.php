<?php

namespace App\Actions\Processes;

use App\Enums\ProcessStatus;
use App\Enums\ProjectRole;
use App\Enums\RoleCode;
use App\Enums\TaskStatus;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\Project;
use App\Models\Requirement;
use App\Models\Task;
use App\Models\User;
use App\Support\ProjectNotifications;
use App\Support\TaskNotifications;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * F-PRJ-03 Mở quá trình mới. Chạy trong MỘT giao dịch:
 * tạo quá trình (Đang làm, không có nháp) → thêm trưởng nhóm vào dự án nếu chưa có → yêu cầu Y1, Y2…
 * → việc giao ngay → bản sao các việc chưa xong được chọn chuyển từ quá trình trước → nhật ký process.open.
 *
 * Quy tắc kiểm tra lại ở đây (dù biểu mẫu đã kiểm tra) để gửi thẳng không qua giao diện cũng bị chặn:
 * chỉ Quản lý; trưởng nhóm là Trưởng nhóm/Quản lý đang hoạt động; người làm là thành viên "Nhân viên" của dự án;
 * quá trình trước chưa đóng thì bắt buộc lý do.
 */
class OpenProcess
{
    /**
     * @param  array{
     *     code: string, name: string, type: string, type_other: ?string, change_level: string,
     *     change_level_other: ?string, source: string, source_other: ?string, reason: ?string,
     *     lead_id: int, start_date: string, planned_end_date: string, parallel_reason?: ?string,
     *     requirements?: array<int, array{kind: string, title: string, note: ?string,
     *         tasks?: array<int, array{title: string, assignee_id: int, due_date: string, priority: string}>}>,
     *     carry?: array<int, string>
     * }  $data  carry: id việc ở quá trình trước → hạn chót mới.
     */
    public function handle(User $actor, Project $project, array $data): Process
    {
        Gate::forUser($actor)->authorize('create', [Process::class, $project]);

        $lead = User::find($data['lead_id']);
        if (! $lead || ! self::canLead($lead)) {
            throw ValidationException::withMessages(['leadId' => __('process.open.errors.lead_invalid')]);
        }

        $previous = $project->processes()->first();
        $parallelReason = trim((string) ($data['parallel_reason'] ?? ''));
        if ($previous && ! $previous->isLocked() && $parallelReason === '') {
            throw ValidationException::withMessages(['parallelReason' => __('process.open.errors.parallel_reason')]);
        }

        $requirements = $data['requirements'] ?? [];
        $carry = $data['carry'] ?? [];

        // Người được giao việc: thành viên "Nhân viên" đang hoạt động của dự án, cộng trưởng nhóm (sẽ được thêm).
        $assignable = self::assignableIds($project)->push($lead->id)->unique();
        foreach ($requirements as $req) {
            foreach ($req['tasks'] ?? [] as $task) {
                if (! $assignable->contains((int) $task['assignee_id'])) {
                    throw ValidationException::withMessages(['requirements' => __('process.open.errors.assignee_invalid')]);
                }
            }
        }

        $carried = $previous && $carry
            ? self::unfinishedTasks($previous)->whereIn('id', array_keys($carry))
            : collect();
        foreach ($carried as $old) {
            if (! $assignable->contains($old->assignee_id)) {
                throw ValidationException::withMessages(['carry' => __('process.open.errors.carry_assignee', ['title' => $old->title])]);
            }
        }

        return DB::transaction(function () use ($actor, $project, $data, $lead, $previous, $parallelReason, $requirements, $carry, $carried) {
            $process = Process::create([
                'project_id' => $project->id,
                'code' => $data['code'],
                'name' => $data['name'],
                'type' => $data['type'],
                'type_other' => $data['type_other'] ?: null,
                'change_level' => $data['change_level'],
                'change_level_other' => $data['change_level_other'] ?: null,
                'source' => $data['source'],
                'source_other' => $data['source_other'] ?: null,
                'reason' => $data['reason'] ?: null,
                'lead_id' => $lead->id,
                'start_date' => $data['start_date'],
                'planned_end_date' => $data['planned_end_date'],
                'status' => ProcessStatus::Doing,
                'previous_process_id' => $previous?->id,
                'created_by' => $actor->id,
            ]);

            $leadWasMember = $project->members()->whereKey($lead->id)->exists();
            $leadAdded = self::ensureLeadIsMember($project, $lead);
            if (! $leadWasMember) {
                ProjectNotifications::invited($project, $lead->id, $actor);
            }

            $taskCount = 0;
            foreach (array_values($requirements) as $i => $req) {
                $requirement = Requirement::create([
                    'process_id' => $process->id,
                    'seq' => $i + 1,
                    'kind' => $req['kind'],
                    'title' => $req['title'],
                    'note' => ($req['note'] ?? '') ?: null,
                ]);

                foreach ($req['tasks'] ?? [] as $task) {
                    $created = Task::create([
                        'process_id' => $process->id,
                        'requirement_id' => $requirement->id,
                        'title' => $task['title'],
                        'assignee_id' => $task['assignee_id'],
                        'priority' => $task['priority'],
                        'start_date' => $process->start_date,
                        'due_date' => $task['due_date'],
                        'progress_pct' => 0,
                        'status' => TaskStatus::Todo,
                        'created_by' => $actor->id,
                    ]);
                    TaskNotifications::assigned($created->setRelation('process', $process->setRelation('project', $project)), $actor);
                    $taskCount++;
                }
            }

            // Việc chuyển sang: bản sao giữ người làm, ưu tiên, %, trạng thái; việc cũ để nguyên ở quá trình trước.
            foreach ($carried as $old) {
                Task::create([
                    'process_id' => $process->id,
                    'title' => $old->title,
                    'description' => $old->description,
                    'assignee_id' => $old->assignee_id,
                    'priority' => $old->priority,
                    'start_date' => $process->start_date,
                    'due_date' => $carry[$old->id],
                    'weight_override' => $old->weight_override,
                    'progress_pct' => $old->progress_pct,
                    'status' => $old->status,
                    'carried_from_task_id' => $old->id,
                    'created_by' => $actor->id,
                ]);
            }

            ActivityLog::record('process.open', $process, array_filter([
                'code' => $process->code,
                'lead' => $lead->full_name,
                'tasks' => $taskCount,
                'carried' => $carried->count(),
                'lead_added' => $leadAdded ?: null,
                'parallel_reason' => $previous && ! $previous->isLocked() ? $parallelReason : null,
                'previous' => $previous?->code,
            ], fn ($v) => $v !== null), $project->id, $actor);

            return $process;
        });
    }

    /** Trưởng nhóm hợp lệ: vai trò Trưởng nhóm hoặc Quản lý, đang hoạt động. */
    public static function canLead(User $user): bool
    {
        return $user->status === UserStatus::Active && $user->roleCode()->canLeadProcess();
    }

    /** Danh sách chọn trưởng nhóm. */
    public static function leadCandidates(): Collection
    {
        return User::with('role')->where('status', UserStatus::Active)
            ->whereRelation('role', fn ($q) => $q->whereIn('code', [RoleCode::Pm->value, RoleCode::Admin->value]))
            ->orderBy('full_name')->get();
    }

    /** id người giao việc được: thành viên "Nhân viên" đang hoạt động của dự án (database.md quy tắc 3). */
    public static function assignableIds(Project $project): Collection
    {
        return $project->members()
            ->wherePivot('project_role', ProjectRole::Member->value)
            ->where('users.status', UserStatus::Active)
            ->pluck('users.id');
    }

    /** Việc chưa xong của quá trình: mọi trạng thái trừ Hoàn thành và Hủy. */
    public static function unfinishedTasks(Process $process): Collection
    {
        return $process->tasks()->with('assignee')
            ->whereNotIn('status', [TaskStatus::Done->value, TaskStatus::Cancelled->value])
            ->orderBy('due_date')->orderBy('id')->get();
    }

    /**
     * Trưởng nhóm phải có tên trong dự án với quyền "Nhân viên": chưa có thì thêm, đang "Chỉ xem" thì nâng lên.
     * Trả về true nếu có thay đổi.
     */
    public static function ensureLeadIsMember(Project $project, User $lead): bool
    {
        $current = $project->members()->whereKey($lead->id)->first();

        if (! $current) {
            $project->members()->attach($lead->id, ['project_role' => ProjectRole::Member->value]);

            return true;
        }

        if ($current->pivot->project_role !== ProjectRole::Member) {
            $project->members()->updateExistingPivot($lead->id, ['project_role' => ProjectRole::Member->value]);

            return true;
        }

        return false;
    }
}

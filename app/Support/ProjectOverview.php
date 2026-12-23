<?php

namespace App\Support;

use App\Enums\ProjectStatus;
use App\Enums\QuestionStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TimeEntryStatus;
use App\Models\Process;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Số liệu trang Tổng quan (F-PRJ-01), theo "Chỉ số tính tự động" và "Ngưỡng đèn tín hiệu" trong database.md.
 * - Phạm vi: Quản lý thấy mọi dự án; người khác chỉ dự án mình tham gia. Dự án "Lưu trữ" không hiện.
 * - Việc quá hạn và rủi ro chỉ tính trong quá trình CHƯA ĐÓNG: việc còn dở trong quá trình đã đóng là
 *   dữ liệu đã chốt (thường đã chuyển sang quá trình sau), không tính lại.
 * - Ngưỡng nằm trong config/gonviec.php (overview.*).
 */
class ProjectOverview
{
    private CarbonImmutable $today;

    public function __construct(private User $user)
    {
        $this->today = TaskDue::today();
    }

    /** Dự án người này được xem (chưa lưu trữ). */
    public function projects(): Collection
    {
        $query = $this->user->isAdmin() ? Project::query() : $this->user->projects()->getQuery();

        return $query->where('status', '!=', ProjectStatus::Archived->value)->orderBy('name')->get();
    }

    /**
     * Mỗi dự án đang chạy một dòng: quá trình hiện tại, tiến độ thực tế / kế hoạch, hạn và dự kiến,
     * ngân sách, số việc quá hạn, đèn.
     *
     * @return array{active: Collection, done: Collection, summary: array, risks: Collection}
     */
    public function build(): array
    {
        $projects = $this->projects();
        [$activeProjects, $doneProjects] = $projects->partition(fn (Project $p) => $p->status === ProjectStatus::Active);

        $ids = $activeProjects->pluck('id');
        $used = $this->approvedCost($ids);
        $late = $this->openTasks($ids)->whereDate('tasks.due_date', '<', $this->today->toDateString())
            ->whereIn('tasks.status', [TaskStatus::Todo->value, TaskStatus::Doing->value, TaskStatus::Rework->value])
            ->get(['tasks.id', 'tasks.priority', 'processes.project_id']);

        $active = $activeProjects->map(fn (Project $p) => $this->row($p, (int) ($used[$p->id] ?? 0), $late->where('project_id', $p->id)))
            ->sortBy(fn (array $r) => [['red' => 0, 'yellow' => 1, 'green' => 2][$r['light']], $r['project']->name])
            ->values();

        $done = $doneProjects->map(function (Project $p) {
            $process = $p->processes()->with('acceptance')->first();

            return ['project' => $p, 'process' => $process, 'accepted_at' => $process?->acceptance?->closed_at];
        })->values();

        return [
            'active' => $active,
            'done' => $done,
            'summary' => $this->summary($active),
            'risks' => $this->risks($activeProjects),
        ];
    }

    private function row(Project $p, int $used, Collection $late): array
    {
        $process = $p->progressProcess();
        $actual = $process?->progress() ?? 0;
        $plan = $process ? $this->planPct($process) : 0;
        $delay = $p->forecast_date ? (int) TaskDue::day($p->target_date)->diffInDays(TaskDue::day($p->forecast_date)) : 0;
        $budget = (int) $p->budget_amount;
        $budgetPct = $budget > 0 ? (int) round($used * 100 / $budget) : null;
        $overspend = $budgetPct !== null && $budgetPct - $actual >= config('gonviec.overview.red_budget_gap');
        $lateUrgent = $late->contains(fn (Task $t) => in_array($t->priority, [TaskPriority::Urgent, TaskPriority::High], true));
        $redDays = config('gonviec.overview.red_delay_days');

        $light = match (true) {
            $delay > $redDays || $overspend => 'red',
            $delay >= 1 || $lateUrgent => 'yellow',
            default => 'green',
        };

        return [
            'project' => $p,
            'process' => $process,
            'actual' => $actual,
            'plan' => $plan,
            'delay' => $delay,
            'budget' => $budget,
            'used' => $used,
            'budget_pct' => $budgetPct,
            'overspend' => $overspend,
            'late' => $late->count(),
            'light' => $light,
        ];
    }

    /** Tiến độ kế hoạch = số ngày đã qua ÷ tổng số ngày của quá trình (0–100). */
    private function planPct(Process $process): int
    {
        $start = TaskDue::day($process->start_date);
        $end = TaskDue::day($process->planned_end_date);
        $total = (int) $start->diffInDays($end);
        if ($total <= 0) {
            return $this->today->greaterThanOrEqualTo($end) ? 100 : 0;
        }

        return (int) max(0, min(100, round($start->diffInDays($this->today) * 100 / $total)));
    }

    private function summary(Collection $active): array
    {
        $budget = $active->sum('budget');
        $used = $active->sum('used');
        $worst = $active->sortByDesc('delay')->first();

        return [
            'count' => $active->count(),
            'lights' => ['green' => $active->where('light', 'green')->count(), 'yellow' => $active->where('light', 'yellow')->count(),
                'red' => $active->where('light', 'red')->count()],
            'budget' => $budget,
            'used' => $used,
            'budget_pct' => $budget > 0 ? (int) round($used * 100 / $budget) : null,
            'late' => $active->sum('late'),
            'late_where' => $active->where('late', '>', 0)->map(fn (array $r) => $r['project']->name.' '.$r['late'])->implode(' · '),
            'worst' => $worst && $worst['delay'] > 0 ? $worst : null,
        ];
    }

    /**
     * Rủi ro cần chú ý, mức cao trước:
     * - cao: việc ưu tiên Ngay lập tức / Cao đang trễ; người báo vướng mắc;
     * - trung bình: việc trễ khác; câu hỏi chờ trả lời quá N ngày;
     * - thấp: việc chờ kiểm tra đã qua hạn chót.
     *
     * @return Collection<int, array{level: string, project: Project, text: string, days: int}>
     */
    private function risks(Collection $projects): Collection
    {
        $byId = $projects->keyBy('id');
        $ids = $projects->pluck('id');
        $today = $this->today->toDateString();
        $risks = collect();

        $tasks = $this->openTasks($ids)
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $w) => $w->whereDate('tasks.due_date', '<', $today)
                    ->whereIn('tasks.status', [TaskStatus::Todo->value, TaskStatus::Doing->value, TaskStatus::Rework->value, TaskStatus::Review->value]))
                ->orWhere(fn (Builder $w) => $w->where('tasks.needs_help', true)
                    ->whereNotIn('tasks.status', [TaskStatus::Done->value, TaskStatus::Cancelled->value])))
            ->with('assignee')
            ->get(['tasks.*', 'processes.project_id']);

        foreach ($tasks as $task) {
            $project = $byId[$task->project_id];
            $person = $task->assignee?->full_name ?? '—';
            $days = max(0, (int) TaskDue::day($task->due_date)->diffInDays($this->today));

            if ($task->needs_help && ! in_array($task->status, [TaskStatus::Done, TaskStatus::Cancelled], true)) {
                $risks->push(['level' => 'high', 'project' => $project, 'days' => $days,
                    'text' => __('overview.risk.needs_help', ['person' => $person, 'task' => $task->title])]);
            }
            if ($task->due_date->toDateString() >= $today) {
                continue;
            }
            if ($task->status === TaskStatus::Review) {
                $risks->push(['level' => 'low', 'project' => $project, 'days' => $days,
                    'text' => __('overview.risk.review_late', ['task' => $task->title, 'days' => $days, 'person' => $person])]);
            } else {
                $urgent = in_array($task->priority, [TaskPriority::Urgent, TaskPriority::High], true);
                $risks->push(['level' => $urgent ? 'high' : 'medium', 'project' => $project, 'days' => $days,
                    'text' => __('overview.risk.late', ['task' => $task->title, 'days' => $days, 'person' => $person,
                        'priority' => $task->priority->label()])]);
            }
        }

        $waitDays = (int) config('gonviec.overview.question_wait_days');
        $questions = Question::query()
            ->join('processes', 'processes.id', '=', 'questions.process_id')
            ->whereIn('processes.project_id', $ids)->whereNull('processes.locked_at')
            ->where('questions.status', QuestionStatus::Open->value)
            ->where('questions.created_at', '<', now()->subDays($waitDays))
            ->with('asker')
            ->get(['questions.*', 'processes.project_id']);

        foreach ($questions as $q) {
            $days = (int) $q->created_at->diffInDays(now());
            $risks->push(['level' => 'medium', 'project' => $byId[$q->project_id], 'days' => $days,
                'text' => __('overview.risk.question', ['title' => $q->title, 'days' => $days, 'person' => $q->askerName()])]);
        }

        $order = ['high' => 0, 'medium' => 1, 'low' => 2];

        return $risks->sortBy([fn ($a, $b) => $order[$a['level']] <=> $order[$b['level']], fn ($a, $b) => $b['days'] <=> $a['days']])->values();
    }

    /** Chi phí nhân sự = Σ thành tiền giờ ĐÃ DUYỆT, theo dự án. */
    private function approvedCost(Collection $projectIds): Collection
    {
        return TimeEntry::query()->toBase()
            ->whereIn('project_id', $projectIds)->where('status', TimeEntryStatus::Approved->value)
            ->groupBy('project_id')->selectRaw('project_id, SUM(cost_amount) AS used')
            ->pluck('used', 'project_id');
    }

    /** Việc thuộc quá trình chưa đóng của các dự án đã cho. */
    private function openTasks(Collection $projectIds): Builder
    {
        return Task::query()
            ->join('processes', 'processes.id', '=', 'tasks.process_id')
            ->whereIn('processes.project_id', $projectIds)
            ->whereNull('processes.locked_at');
    }
}

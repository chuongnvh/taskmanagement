<?php

namespace App\Livewire\Projects;

use App\Actions\Processes\ChangeProcessLead;
use App\Actions\Processes\CloseProcess;
use App\Actions\Processes\OpenProcess;
use App\Actions\Processes\SaveRequirements;
use App\Enums\ProjectStatus;
use App\Enums\RequirementKind;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Process;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F-PRJ-02 Lịch sử dự án: danh sách quá trình (mới nhất ở trên) và chi tiết quá trình đang chọn.
 * Bấm vào dòng chỉ đổi phần chi tiết (không chuyển trang); quá trình đang chọn ghi trên đường dẫn (?v=v1.1).
 * Ai có tên trong dự án xem được; Quản lý xem mọi dự án (ProjectPolicy::view, kiểm tra ở mọi yêu cầu).
 */
class History extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $projectId;

    /** Mã quá trình đang chọn; trống = quá trình mới nhất. */
    #[Url(as: 'v')]
    public string $selectedCode = '';

    /** Thẻ ở phần chi tiết: changes (Kết quả thay đổi) | qa (Hỏi & đáp). */
    #[Url(as: 'tab')]
    public string $tab = 'changes';

    public function boot(): void
    {
        if (isset($this->projectId)) {
            $this->authorize('view', Project::findOrFail($this->projectId));
        }
    }

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);
        $this->projectId = $project->id;

        if (! in_array($this->tab, ['changes', 'qa'], true)) {
            $this->tab = 'changes';
        }
    }

    /** Dòng báo sau khi lưu (đổi trưởng nhóm, sửa yêu cầu). */
    public string $notice = '';

    /** Đang mở khung Đổi trưởng nhóm. */
    public bool $changingLead = false;

    public string $newLeadId = '';

    /** Đang mở khung Mở lại quá trình (chỉ Quản lý, quá trình đã đóng). */
    public bool $reopening = false;

    public string $reopenReason = '';

    /** Đang sửa yêu cầu: [['id' => ?int, 'kind' => 'add', 'title' => '', 'note' => '']]. */
    public ?array $reqDraft = null;

    public function select(string $code): void
    {
        $this->selectedCode = $code;
        $this->cancelEdits();
    }

    public function cancelEdits(): void
    {
        $this->changingLead = false;
        $this->newLeadId = '';
        $this->notice = '';
        $this->reqDraft = null;
        $this->reopening = false;
        $this->reopenReason = '';
        $this->resetValidation();
    }

    // ---- Đổi trưởng nhóm (chỉ Quản lý, quá trình chưa đóng) ----

    public function startChangeLead(): void
    {
        $this->authorize('changeLead', $this->selected);
        $this->cancelEdits();
        $this->changingLead = true;
    }

    public function changeLead(ChangeProcessLead $action): void
    {
        $process = $this->selected;
        $this->authorize('changeLead', $process);

        $this->validate(
            ['newLeadId' => ['required', Rule::in(OpenProcess::leadCandidates()->pluck('id')->map(fn ($id) => (string) $id)->all())]],
            ['newLeadId.required' => __('process.open.errors.lead_required'), 'newLeadId.in' => __('process.open.errors.lead_invalid')],
        );

        $action->handle(auth()->user(), $process, (int) $this->newLeadId);

        $this->cancelEdits();
        unset($this->processes, $this->selected);
        $this->notice = __('process.lead_change.done', ['code' => $process->code]);
    }

    // ---- Mở lại quá trình đã đóng (F-PRJ-04: chỉ Quản lý, bắt buộc lý do) ----

    public function startReopen(): void
    {
        $this->authorize('reopen', $this->selected);
        $this->cancelEdits();
        $this->reopening = true;
    }

    public function reopen(CloseProcess $action): void
    {
        $this->resetErrorBag();
        $process = $action->reopen(auth()->user(), $this->selected, $this->reopenReason);

        $this->cancelEdits();
        unset($this->processes, $this->selected);
        $this->notice = __('acceptance.reopened', ['code' => $process->code]);
    }

    // ---- Sửa yêu cầu (trưởng nhóm của quá trình hoặc Quản lý, quá trình chưa đóng) ----

    public function startEditRequirements(): void
    {
        $process = $this->selected;
        $this->authorize('manage', $process);
        abort_if($process->isLocked(), 403);

        $this->cancelEdits();
        $this->tab = 'changes';
        $this->reqDraft = $process->requirements->map(fn ($r) => [
            'id' => $r->id, 'kind' => $r->kind->value, 'title' => $r->title, 'note' => (string) $r->note,
        ])->all();
    }

    public function addDraftRequirement(): void
    {
        if ($this->reqDraft !== null) {
            $this->reqDraft[] = ['id' => null, 'kind' => RequirementKind::Add->value, 'title' => '', 'note' => ''];
        }
    }

    public function removeDraftRequirement(int $i): void
    {
        unset($this->reqDraft[$i]);
        $this->reqDraft = array_values($this->reqDraft ?? []);
    }

    public function saveRequirements(SaveRequirements $action): void
    {
        $process = $this->selected;
        $this->authorize('manage', $process);

        $this->validate([
            'reqDraft' => ['array', 'max:50'],
            'reqDraft.*.kind' => ['required', Rule::enum(RequirementKind::class)],
            'reqDraft.*.title' => ['required', 'string', 'max:255'],
            'reqDraft.*.note' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'reqDraft.*.title' => __('process.open.requirement_title'),
        ]);

        $action->handle(auth()->user(), $process, array_map(fn ($r) => [
            'id' => $r['id'] ?? null,
            'kind' => $r['kind'],
            'title' => trim($r['title']),
            'note' => trim($r['note'] ?? ''),
        ], $this->reqDraft ?? []));

        $this->cancelEdits();
        unset($this->processes, $this->selected);
        $this->notice = __('history.requirements_saved', ['code' => $process->code]);
    }

    public function showTab(string $tab): void
    {
        $this->tab = $tab === 'qa' ? 'qa' : 'changes';
    }

    /** Danh sách chọn trưởng nhóm mới. */
    #[Computed]
    public function leadCandidates(): Collection
    {
        return OpenProcess::leadCandidates();
    }

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    /** Các quá trình, mới nhất ở trên, kèm trưởng nhóm, số việc (bỏ việc Hủy) và số tài liệu (không đếm bản cũ). */
    #[Computed]
    public function processes(): Collection
    {
        return $this->project->processes()->with('lead')
            ->withCount([
                'tasks as tasks_total' => fn ($q) => $q->where('status', '!=', TaskStatus::Cancelled->value),
                'tasks as tasks_done' => fn ($q) => $q->where('status', TaskStatus::Done->value),
                'documents as documents_total' => fn ($q) => $q->latestVersions(),
            ])->get();
    }

    #[Computed]
    public function selected(): ?Process
    {
        $process = $this->processes->firstWhere('code', $this->selectedCode) ?? $this->processes->first();

        return $process?->load(['requirements', 'previous', 'acceptance.approver', 'acceptance.minutes', 'acceptance.closer']);
    }

    /**
     * Lý do mở quá trình đang chọn khi quá trình trước chưa đóng (F-PRJ-03).
     * Chỉ lưu trong nhật ký process.open (database.md), không có cột riêng ở bảng processes.
     *
     * @return array{previous: ?string, reason: string}|null
     */
    #[Computed]
    public function parallelOpen(): ?array
    {
        if (! $this->selected) {
            return null;
        }

        $data = ActivityLog::where('action', 'process.open')
            ->where('entity_type', 'process')->where('entity_id', $this->selected->id)
            ->latest('id')->value('data');

        return ! empty($data['parallel_reason'])
            ? ['previous' => $data['previous'] ?? $this->selected->previous?->code, 'reason' => $data['parallel_reason']]
            : null;
    }

    /** Câu hỏi của quá trình đang chọn (thẻ Hỏi & đáp, F-QA-01): chờ trả lời lên trước, mới nhất trước. */
    #[Computed]
    public function questions(): Collection
    {
        return $this->selected
            ? $this->selected->questions()->with(['asker', 'recipient', 'task'])
                ->withCount(['answers as replies_count' => fn ($q) => $q->where('kind', '!=', 'followup')])
                ->orderByRaw("status = 'open' desc")->orderByDesc('urgent')->orderByDesc('id')->get()
            : collect();
    }

    /** Dự án người dùng xem được, để chuyển sang dự án khác (giống danh sách ở menu trái). */
    #[Computed]
    public function switchable(): Collection
    {
        $user = auth()->user();

        return ($user->isAdmin() ? Project::query() : $user->projects())
            ->orderByRaw('status = ? desc', [ProjectStatus::Active->value])->orderBy('name')->get();
    }

    public function render()
    {
        return view('livewire.projects.history')->title($this->project->name);
    }
}

<?php

namespace App\Livewire\Projects;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Process;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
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

    public function select(string $code): void
    {
        $this->selectedCode = $code;
    }

    public function showTab(string $tab): void
    {
        $this->tab = $tab === 'qa' ? 'qa' : 'changes';
    }

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    /** Các quá trình, mới nhất ở trên, kèm trưởng nhóm và số việc (bỏ việc Hủy). */
    #[Computed]
    public function processes(): Collection
    {
        return $this->project->processes()->with('lead')
            ->withCount([
                'tasks as tasks_total' => fn ($q) => $q->where('status', '!=', TaskStatus::Cancelled->value),
                'tasks as tasks_done' => fn ($q) => $q->where('status', TaskStatus::Done->value),
            ])->get();
    }

    #[Computed]
    public function selected(): ?Process
    {
        $process = $this->processes->firstWhere('code', $this->selectedCode) ?? $this->processes->first();

        return $process?->load(['requirements', 'previous']);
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

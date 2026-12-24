<?php

namespace App\Livewire\Activity;

use App\Enums\PermissionCode;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * F-NTF-01 Nhật ký hoạt động (chỉ Quản lý): ai, làm gì, lúc nào, trên dữ liệu nào.
 * Lọc theo người, loại thao tác, dự án và khoảng ngày (theo giờ công ty). Mới nhất ở trên, 50 dòng một trang.
 */
class Index extends Component
{
    use AuthorizesRequests, WithPagination;

    public const PER_PAGE = 50;

    #[Url(as: 'nguoi')]
    public ?int $actor = null;

    #[Url(as: 'thao-tac')]
    public string $action = '';

    #[Url(as: 'du-an')]
    public ?int $project = null;

    #[Url(as: 'tu')]
    public string $from = '';

    #[Url(as: 'den')]
    public string $to = '';

    public function boot(): void
    {
        $this->authorize(PermissionCode::AdminManage->value);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('actor', 'action', 'project', 'from', 'to');
        $this->resetPage();
    }

    #[Computed]
    public function logs()
    {
        $tz = CompanySetting::timezone();
        $date = fn (string $v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? CarbonImmutable::parse($v, $tz) : null;

        return ActivityLog::query()
            ->with(['actor', 'project' => fn ($q) => $q->withTrashed()])
            ->when($this->actor, fn ($q) => $q->where('actor_id', $this->actor))
            ->when($this->action !== '', fn ($q) => str_ends_with($this->action, '.')
                ? $q->where('action', 'like', $this->action.'%') // cả nhóm, ví dụ "time."
                : $q->where('action', $this->action))
            ->when($this->project, fn ($q) => $q->where('project_id', $this->project))
            ->when($date($this->from), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()->utc()))
            ->when($date($this->to), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()->utc()))
            ->latest('created_at')->latest('id')
            ->paginate(self::PER_PAGE);
    }

    /** Người đã từng làm thao tác có ghi nhật ký. */
    #[Computed]
    public function actors(): Collection
    {
        return User::query()->whereIn('id', ActivityLog::query()->select('actor_id')->whereNotNull('actor_id'))
            ->orderBy('full_name')->get(['id', 'full_name']);
    }

    /** Loại thao tác: nhóm (task, process…) rồi từng mã có trong nhật ký. */
    #[Computed]
    public function actions(): Collection
    {
        return ActivityLog::query()->distinct()->orderBy('action')->pluck('action')
            ->groupBy(fn (string $a) => str($a)->before('.')->toString());
    }

    #[Computed]
    public function projects(): Collection
    {
        return Project::withTrashed()->orderBy('name')->get(['id', 'code', 'name']);
    }

    public function render()
    {
        return view('livewire.activity.index')->title(__('nav.activity'));
    }
}

<?php

namespace App\Livewire\Costs;

use App\Actions\Time\ManageEmployeeRates;
use App\Actions\Time\ReviewTimeEntries;
use App\Enums\PermissionCode;
use App\Enums\RoleCode;
use App\Enums\TimeEntryStatus;
use App\Enums\UserStatus;
use App\Models\EmployeeRate;
use App\Models\Role;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Hours;
use App\Support\Money;
use App\Support\TaskDue;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * F-COST-01 Quản lý chi phí. Bước 4c: thẻ "Duyệt giờ làm" và "Đơn giá nhân viên";
 * thẻ "Chi phí theo dự án", "Hệ số và loại tiền": bước 4d.
 * - Vào trang: budget.view (Quản lý, Trưởng nhóm). Thẻ Đơn giá chỉ Quản lý (admin.manage).
 * - Danh sách duyệt: Quản lý thấy giờ của mọi quá trình; trưởng nhóm chỉ thấy giờ của quá trình mình ĐANG phụ trách.
 *   Mọi thao tác kiểm tra lại quyền ở máy chủ (ReviewTimeEntries → TimeEntryPolicy, ManageEmployeeRates → admin.manage).
 */
class Index extends Component
{
    use AuthorizesRequests, WithPagination;

    public const PER_PAGE = 50;

    /** Thẻ đang mở: duyet · don-gia. */
    #[Url(as: 'the')]
    public string $tab = 'duyet';

    /** Lọc dòng giờ: cho-duyet · da-duyet · tra-lai · tat-ca. */
    #[Url(as: 'loc')]
    public string $filter = 'cho-duyet';

    /** Các dòng đã chọn để duyệt một lần. */
    public array $picked = [];

    /** Dòng đang mở ô nhập lý do trả lại. */
    public ?int $rejecting = null;

    public string $rejectReason = '';

    /** Nhân viên đang xem đơn giá. */
    #[Url(as: 'nguoi')]
    public ?int $personId = null;

    /** Đơn giá đang sửa (rỗng = biểu mẫu đang ở chế độ thêm mới). */
    public ?int $editingRate = null;

    /** Đơn giá đang chờ bấm "Xóa" lần hai. */
    public ?int $confirmingRateDelete = null;

    /** Biểu mẫu thêm / sửa đơn giá. */
    public string $rRate = '';

    public string $rFrom = '';

    public string $rMode = ManageEmployeeRates::OPEN;

    public string $rTo = '';

    public string $rNote = '';

    public string $notice = '';

    private const FILTERS = [
        'cho-duyet' => TimeEntryStatus::Submitted,
        'da-duyet' => TimeEntryStatus::Approved,
        'tra-lai' => TimeEntryStatus::Rejected,
        'tat-ca' => null,
    ];

    public function boot(): void
    {
        $this->authorize(PermissionCode::BudgetView->value);
    }

    public function mount(): void
    {
        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'cho-duyet';
        }
        if (! in_array($this->tab, $this->tabKeys(), true)) {
            $this->tab = 'duyet';
        }
        $this->rFrom = TaskDue::today()->toDateString();
    }

    /** @return array<int, string> Thẻ người đang xem được mở. */
    public function tabKeys(): array
    {
        return auth()->user()->can(PermissionCode::AdminManage->value) ? ['duyet', 'don-gia'] : ['duyet'];
    }

    public function switchTab(string $tab): void
    {
        if (in_array($tab, $this->tabKeys(), true)) {
            $this->tab = $tab;
            $this->notice = '';
            $this->resetErrorBag();
        }
    }

    // ---------------------------------------------------------------- Duyệt giờ làm

    public function filterBy(string $filter): void
    {
        if (array_key_exists($filter, self::FILTERS)) {
            $this->filter = $filter;
            $this->picked = [];
            $this->rejecting = null;
            $this->resetPage();
        }
    }

    public function approveOne(int $entryId, ReviewTimeEntries $action): void
    {
        $this->resetErrorBag();
        $entry = TimeEntry::query()->with('user')->findOrFail($entryId);
        $action->approve(auth()->user(), $entry);
        $entry->refresh();

        $self = (int) $entry->user_id === (int) auth()->id();
        $this->notice = __($self ? 'costs.self_approved_one' : 'costs.approved_one', [
            'hours' => Hours::format($entry->hours),
            'name' => $entry->user->full_name,
            'cost' => Money::format($entry->cost_amount),
        ]);
        $this->picked = array_values(array_diff($this->picked, [$entryId]));
        $this->refreshLists();
    }

    public function approvePicked(ReviewTimeEntries $action): void
    {
        $this->resetErrorBag();
        $ids = array_values(array_unique(array_map('intval', $this->picked)));
        if ($ids === []) {
            $this->addError('review', __('costs.errors.nothing_selected'));

            return;
        }

        $entries = TimeEntry::query()->with('user')->whereKey($ids)->get();
        abort_if($entries->count() !== count($ids), 404);
        $count = $action->approve(auth()->user(), $entries);

        $this->notice = __('costs.approved_many', ['count' => $count]);
        $this->picked = [];
        $this->refreshLists();
    }

    public function openReject(int $entryId): void
    {
        $this->rejecting = $entryId;
        $this->rejectReason = '';
        $this->resetErrorBag();
    }

    public function cancelReject(): void
    {
        $this->rejecting = null;
        $this->resetErrorBag();
    }

    public function confirmReject(ReviewTimeEntries $action): void
    {
        $this->resetErrorBag();
        $entry = TimeEntry::query()->with('user')->findOrFail((int) $this->rejecting);
        $action->reject(auth()->user(), $entry, $this->rejectReason);

        $this->notice = __('costs.rejected', ['name' => $entry->user->full_name]);
        $this->rejecting = null;
        $this->rejectReason = '';
        $this->picked = array_values(array_diff($this->picked, [$entry->id]));
        $this->refreshLists();
    }

    private function refreshLists(): void
    {
        unset($this->counts, $this->summary, $this->entries, $this->people, $this->personRates);
    }

    /** Dòng giờ người đang xem được duyệt: Quản lý mọi dòng, trưởng nhóm dòng của quá trình mình phụ trách. */
    private function scopedEntries(): Builder
    {
        $user = auth()->user();

        return TimeEntry::query()
            ->when(! $user->isAdmin(), fn (Builder $q) => $q->whereHas('process', fn (Builder $p) => $p->where('lead_id', $user->id)));
    }

    /** @return array{submitted: int, approved: int, rejected: int, all: int} */
    #[Computed]
    public function counts(): array
    {
        $byStatus = $this->scopedEntries()->toBase()
            ->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        return [
            'submitted' => (int) ($byStatus['submitted'] ?? 0),
            'approved' => (int) ($byStatus['approved'] ?? 0),
            'rejected' => (int) ($byStatus['rejected'] ?? 0),
            'all' => (int) $byStatus->sum(),
        ];
    }

    /** Dải tóm tắt của tháng hiện tại (theo ngày làm), trong phạm vi người đang xem. */
    #[Computed]
    public function summary(): array
    {
        $month = TaskDue::today()->startOfMonth();
        $rows = $this->scopedEntries()
            ->whereBetween('work_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->get(['status', 'cost_amount', 'overtime_hours']);

        return [
            'month' => $month->format('m/Y'),
            'approved' => (int) $rows->where('status', TimeEntryStatus::Approved)->sum('cost_amount'),
            'pending' => (int) $rows->where('status', TimeEntryStatus::Submitted)->sum('cost_amount'),
            'pending_count' => $rows->where('status', TimeEntryStatus::Submitted)->count(),
            'ot_hours' => $rows->where('status', '!=', TimeEntryStatus::Rejected)->sum(fn ($r) => (float) $r->overtime_hours),
        ];
    }

    #[Computed]
    public function entries(): LengthAwarePaginator
    {
        $status = self::FILTERS[$this->filter] ?? null;

        return $this->scopedEntries()
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->with(['user', 'task' => fn ($q) => $q->withTrashed(), 'process.project', 'reviewer'])
            ->orderByDesc('work_date')->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /** Dòng còn duyệt được (để hiện ô chọn, nút Duyệt). */
    public function approvable(TimeEntry $entry): bool
    {
        return $entry->status === TimeEntryStatus::Submitted && ! $entry->hasNoRate() && ! $entry->process->isLocked();
    }

    public function dayLabel(TimeEntry $entry): string
    {
        $day = CarbonImmutable::parse($entry->work_date);

        return __('common.weekdays.'.$day->dayOfWeekIso).' '.$day->format('d/m/Y');
    }

    // ---------------------------------------------------------------- Đơn giá nhân viên

    public function pickPerson(int $userId): void
    {
        $this->authorize(PermissionCode::AdminManage->value);
        if ($this->people->firstWhere('id', $userId) === null) {
            return;
        }
        $this->personId = $userId;
        $this->resetRateForm();
        $this->notice = '';
        unset($this->personRates, $this->person);
    }

    /** Lưu biểu mẫu: thêm mới, hoặc lưu thay đổi của đơn giá đang sửa. */
    public function saveRate(ManageEmployeeRates $action): void
    {
        $this->resetErrorBag();
        $person = $this->person;
        abort_if($person === null, 404);

        if ($this->editingRate !== null) {
            $action->update(auth()->user(), $this->ownRate($this->editingRate), $this->rRate, $this->rFrom, $this->rMode, $this->rTo, $this->rNote);
            $this->notice = __('costs.rate_updated', ['name' => $person->full_name]);
        } else {
            $action->handle(auth()->user(), $person, $this->rRate, $this->rFrom, $this->rMode, $this->rTo, $this->rNote);
            $this->notice = __('costs.rate_saved', ['name' => $person->full_name]);
        }

        $this->resetRateForm();
        $this->refreshLists();
    }

    /** Đưa một đơn giá lên biểu mẫu để sửa (chỉ đơn giá chưa có giờ đã duyệt dùng đến). */
    public function editRate(int $rateId): void
    {
        $this->authorize(PermissionCode::AdminManage->value);
        $rate = $this->ownRate($rateId);
        if (ManageEmployeeRates::usedByApproved($rate)) {
            return;
        }

        $this->editingRate = $rate->id;
        $this->confirmingRateDelete = null;
        $this->rRate = (string) $rate->hourly_rate;
        $this->rFrom = $rate->effective_from->toDateString();
        $this->rMode = $rate->effective_to === null ? ManageEmployeeRates::OPEN : ManageEmployeeRates::RANGE;
        $this->rTo = $rate->effective_to?->toDateString() ?? '';
        $this->rNote = (string) $rate->note;
        $this->notice = '';
        $this->resetErrorBag();
    }

    public function cancelRateEdit(): void
    {
        $this->resetRateForm();
    }

    /** Xóa đơn giá: bấm lần đầu để hỏi lại, bấm lần hai mới xóa. */
    public function deleteRate(int $rateId, ManageEmployeeRates $action): void
    {
        $this->authorize(PermissionCode::AdminManage->value);
        $rate = $this->ownRate($rateId);

        if ($this->confirmingRateDelete !== $rate->id) {
            $this->confirmingRateDelete = $rate->id;

            return;
        }

        $action->delete(auth()->user(), $rate);
        $this->notice = __('costs.rate_deleted', ['name' => $this->person->full_name]);
        $this->resetRateForm();
        $this->refreshLists();
    }

    /** Đơn giá thuộc người đang xem (không nhận id của người khác). */
    private function ownRate(int $rateId): EmployeeRate
    {
        $rate = $this->personRates->firstWhere('id', $rateId);
        abort_if($rate === null, 404);

        return $rate;
    }

    private function resetRateForm(): void
    {
        $this->reset('rRate', 'rTo', 'rNote', 'editingRate', 'confirmingRateDelete');
        $this->rMode = ManageEmployeeRates::OPEN;
        $this->rFrom = TaskDue::today()->toDateString();
        $this->resetErrorBag();
    }

    /** Người có thể có đơn giá: mọi tài khoản trừ Khách và người chưa kích hoạt; đang hoạt động trước. */
    #[Computed]
    public function people(): Collection
    {
        if (! auth()->user()->can(PermissionCode::AdminManage->value)) {
            return collect();
        }

        $guest = Role::byCode(RoleCode::Guest)->id;
        $users = User::query()
            ->where('role_id', '!=', $guest)
            ->where('status', '!=', UserStatus::Pending)
            ->get()
            ->sortBy(fn (User $u) => [$u->status === UserStatus::Active ? 0 : 1, mb_strtolower($u->full_name)])
            ->values();

        $today = TaskDue::today()->toDateString();
        $current = EmployeeRate::query()->activeOn($today)->whereIn('user_id', $users->pluck('id'))
            ->get()->keyBy('user_id');

        return $users->each(fn (User $u) => $u->setAttribute('current_rate', $current->get($u->id)));
    }

    #[Computed]
    public function person(): ?User
    {
        $people = $this->people;

        return $people->firstWhere('id', $this->personId) ?? $people->first();
    }

    /** Lịch sử đơn giá của người đang xem, mới nhất trước; used = đã có giờ đã duyệt dùng (khóa sửa, xóa). */
    #[Computed]
    public function personRates(): Collection
    {
        $person = $this->person;
        if ($person === null) {
            return collect();
        }

        $rates = EmployeeRate::query()->where('user_id', $person->id)->orderByDesc('effective_from')->get();
        $used = TimeEntry::query()->whereIn('rate_id', $rates->pluck('id'))
            ->where('status', TimeEntryStatus::Approved)->distinct()->pluck('rate_id')->flip();

        return $rates->each(fn (EmployeeRate $r) => $r->setAttribute('used', $used->has($r->id)));
    }

    /** Dòng xem trước của biểu mẫu thêm đơn giá: [chữ, kiểu (info|warn|muted)]. */
    public function ratePreview(): array
    {
        $person = $this->person;
        if ($person === null) {
            return ['', 'muted'];
        }

        $editing = $this->editingRate === null ? null : $this->personRates->firstWhere('id', $this->editingRate);
        $plan = app(ManageEmployeeRates::class)->plan($person, $this->rRate, $this->rFrom, $this->rMode, $this->rTo, $editing);
        $fmt = fn (?string $d) => $d === null ? '' : CarbonImmutable::parse($d)->format('d/m/Y');

        if ($plan['overlap'] !== null) {
            return [__('costs.preview_overlap', [
                'from' => $plan['overlap']->effective_from->format('d/m/Y'),
                'to' => $plan['overlap']->effective_to?->format('d/m/Y') ?? __('costs.forever'),
            ]), 'warn'];
        }
        if ($plan['errors'] !== []) {
            $items = collect(array_keys($plan['errors']))->map(fn ($k) => __('costs.preview_items.'.$k))->implode(', ');

            return [__('costs.preview_needs', ['items' => $items]), 'muted'];
        }

        $rate = Money::format($plan['rate']);
        $text = match (true) {
            $plan['closes'] !== null => __('costs.preview_closes', [
                'old' => Money::format($plan['closes']->hourly_rate),
                'old_from' => $plan['closes']->effective_from->format('d/m/Y'),
                'close_on' => $fmt($plan['closeOn']),
                'from' => $fmt($plan['from']),
                'rate' => $rate,
            ]),
            $plan['to'] !== null => __('costs.preview_range', ['rate' => $rate, 'from' => $fmt($plan['from']), 'to' => $fmt($plan['to'])]),
            default => __('costs.preview_open', ['rate' => $rate, 'from' => $fmt($plan['from'])]),
        };
        if ($plan['recalc'] > 0) {
            $text .= ' '.__('costs.preview_recalc', ['count' => $plan['recalc']]);
        }

        return [$text, 'info'];
    }

    public function render()
    {
        return view('livewire.costs.index')->title(__('nav.costs'));
    }
}

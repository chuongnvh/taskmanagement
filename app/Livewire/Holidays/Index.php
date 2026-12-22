<?php

namespace App\Livewire\Holidays;

use App\Actions\Holidays\ManageHolidays;
use App\Enums\HolidayKind;
use App\Enums\PermissionCode;
use App\Models\Holiday;
use App\Support\TaskDue;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F-HOL-01 Thiết lập ngày lễ (chỉ Quản lý), theo bản thiết kế "Thiết lập ngày lễ".
 * Mọi thao tác đi qua ManageHolidays (kiểm tra admin.manage ở máy chủ, tính lại trọng số và giờ chưa duyệt).
 */
class Index extends Component
{
    use AuthorizesRequests;

    #[Url(as: 'nam')]
    public ?int $year = null;

    /** Biểu mẫu thêm: loại ngày (holiday · compensatory), ngày lễ được bù, ngày, tên, lặp lại. */
    public string $fKind = 'holiday';

    public ?int $fOf = null;

    public string $fDate = '';

    public string $fName = '';

    public bool $fRepeat = false;

    /** Dòng đang sửa ngay trên danh sách. */
    public ?int $editing = null;

    public string $eDate = '';

    public string $eName = '';

    public bool $eRepeat = false;

    /** Dòng đang chờ bấm "Xóa" lần hai. */
    public ?int $confirmingDelete = null;

    public string $notice = '';

    public function boot(): void
    {
        $this->authorize(PermissionCode::AdminManage->value);
    }

    public function mount(): void
    {
        if ($this->year === null || ! in_array($this->year, $this->years(), true)) {
            $this->year = TaskDue::today()->year;
        }
    }

    /** @return array<int, int> Năm chọn được: từ năm sớm nhất có dữ liệu (hoặc năm nay) đến năm sau của năm muộn nhất. */
    public function years(): array
    {
        $now = TaskDue::today()->year;
        $min = Holiday::query()->min('holiday_date');
        $max = Holiday::query()->max('holiday_date');
        $from = min($now, $min ? (int) substr((string) $min, 0, 4) : $now);
        $to = max($now + 1, $max ? (int) substr((string) $max, 0, 4) : $now);

        return range($from, $to);
    }

    public function selectYear(int $year): void
    {
        if (in_array($year, $this->years(), true)) {
            $this->year = $year;
            $this->resetForms();
            $this->notice = '';
        }
    }

    public function selectKind(string $kind): void
    {
        if (in_array($kind, [HolidayKind::Holiday->value, HolidayKind::Compensatory->value], true)) {
            $this->fKind = $kind;
            $this->fOf = null;
            $this->resetErrorBag();
        }
    }

    /** Chọn ngày lễ được bù: điền sẵn ngày gợi ý và tên. */
    public function selectTarget(int $holidayId): void
    {
        $target = $this->compensationTargets->firstWhere('id', $holidayId);
        if ($target === null) {
            return;
        }
        $this->fOf = $target->id;
        $this->fDate = ManageHolidays::suggestCompensatory($target);
        if (trim($this->fName) === '') {
            $this->fName = __('holiday.compensatory_name', ['name' => $target->name]);
        }
        $this->resetErrorBag();
    }

    public function addDay(ManageHolidays $action): void
    {
        $this->resetErrorBag();
        if ($this->fKind === HolidayKind::Compensatory->value) {
            $day = $action->addCompensatory(auth()->user(), $this->fOf, $this->fDate, $this->fName);
        } else {
            $day = $action->addHoliday(auth()->user(), $this->fDate, $this->fName, $this->fRepeat);
        }

        $this->notice = __('holiday.added', ['name' => $day->name, 'date' => $day->holiday_date->format('d/m/Y')]);
        $this->year = $day->holiday_date->year;
        $this->resetForms();
    }

    /** Nút "Đặt nghỉ bù vào …": đặt ngày làm việc đầu tiên sau ngày lễ. */
    public function placeCompensatory(int $holidayId, ManageHolidays $action): void
    {
        $this->resetErrorBag();
        $target = $this->ownRow($holidayId);
        $comp = $action->addCompensatory(auth()->user(), $target->id, ManageHolidays::suggestCompensatory($target));

        $this->notice = __('holiday.compensated', ['date' => $this->dayMonth($comp->holiday_date), 'name' => $target->name]);
        $this->resetForms();
    }

    public function editDay(int $holidayId): void
    {
        $row = $this->ownRow($holidayId);
        $this->editing = $row->id;
        $this->eDate = $row->holiday_date->toDateString();
        $this->eName = $row->name;
        $this->eRepeat = (bool) $row->repeats_yearly;
        $this->confirmingDelete = null;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->editing = null;
        $this->resetErrorBag();
    }

    public function saveEdit(ManageHolidays $action): void
    {
        $this->resetErrorBag();
        $row = $this->ownRow((int) $this->editing);
        $saved = $action->update(auth()->user(), $row, $this->eDate, $this->eName, $this->eRepeat);

        $this->notice = __('holiday.saved', ['name' => $saved->name, 'date' => $saved->holiday_date->format('d/m/Y')]);
        $this->year = $saved->holiday_date->year;
        $this->resetForms();
    }

    /** Xóa: bấm lần đầu để hỏi lại, bấm lần hai mới xóa. */
    public function removeDay(int $holidayId, ManageHolidays $action): void
    {
        $row = $this->ownRow($holidayId);
        if ($this->confirmingDelete !== $row->id) {
            $this->confirmingDelete = $row->id;

            return;
        }

        $count = $action->delete(auth()->user(), $row);
        $this->notice = __($count > 1 ? 'holiday.deleted_with_comp' : 'holiday.deleted', [
            'name' => $row->name, 'date' => $row->holiday_date->format('d/m/Y'),
        ]);
        $this->resetForms();
    }

    public function copyToNextYear(ManageHolidays $action): void
    {
        $result = $action->copyRepeating(auth()->user(), (int) $this->year);
        $next = $this->year + 1;

        $this->notice = $result['copied'] === 0
            ? __('holiday.copy_none', ['year' => $next])
            : __('holiday.copied', ['count' => $result['copied'], 'year' => $next])
                .($result['weekend'] > 0 ? ' '.__('holiday.copied_weekend', ['count' => $result['weekend']]) : '')
                .' '.__('holiday.copied_reminder', ['year' => $next]);
        $this->year = $next;
        $this->resetForms();
    }

    private function resetForms(): void
    {
        $this->reset('fOf', 'fDate', 'fName', 'fRepeat', 'editing', 'eDate', 'eName', 'eRepeat', 'confirmingDelete');
        $this->resetErrorBag();
        unset($this->rows, $this->compensationTargets);
    }

    /** Dòng thuộc năm đang xem (không nhận id lạ). */
    private function ownRow(int $id): Holiday
    {
        $row = $this->rows->firstWhere('id', $id);
        abort_if($row === null, 404);

        return $row;
    }

    /** Ngày lễ và ngày nghỉ bù của năm đang xem, theo ngày. */
    #[Computed]
    public function rows(): Collection
    {
        return Holiday::query()->whereYear('holiday_date', $this->year)
            ->with(['compensatoryDay', 'compensates'])
            ->orderBy('holiday_date')->get();
    }

    /** Ngày lễ rơi vào Thứ Bảy, Chủ nhật mà chưa có nghỉ bù (cảnh báo đỏ; lựa chọn khi thêm tay ngày nghỉ bù). */
    #[Computed]
    public function compensationTargets(): Collection
    {
        return $this->rows->filter(fn (Holiday $h) => $h->kind === HolidayKind::Holiday
            && $h->holiday_date->isWeekend() && $h->compensatoryDay === null)->values();
    }

    public function dayMonth(CarbonImmutable|\DateTimeInterface $date): string
    {
        $d = CarbonImmutable::instance($date);

        return __('common.weekdays.'.$d->dayOfWeekIso).' '.$d->format('d/m');
    }

    public function weekday(CarbonImmutable|\DateTimeInterface $date): string
    {
        return __('common.weekdays.'.CarbonImmutable::instance($date)->dayOfWeekIso);
    }

    /** Gợi ý dưới ô ngày của biểu mẫu thêm: [chữ, kiểu (muted|warn|error)]. */
    public function dateHint(): array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->fDate)) {
            return ['', 'muted'];
        }
        $d = CarbonImmutable::parse($this->fDate);
        if (Holiday::query()->whereDate('holiday_date', $this->fDate)->exists()) {
            return [__('holiday.errors.duplicate'), 'error'];
        }
        if ($this->fKind === HolidayKind::Compensatory->value) {
            return $d->isWeekend()
                ? [__('holiday.errors.compensatory_weekend'), 'error']
                : [__('holiday.hint_compensatory', ['weekday' => $this->weekday($d)]), 'muted'];
        }

        return $d->isWeekend()
            ? [__('holiday.hint_weekend', ['weekday' => $this->weekday($d)]), 'warn']
            : [__('holiday.hint_workday', ['weekday' => $this->weekday($d)]), 'muted'];
    }

    public function render()
    {
        return view('livewire.holidays.index')->title(__('nav.holidays'));
    }
}

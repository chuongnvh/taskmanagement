<?php

namespace App\Actions\Time;

use App\Enums\PermissionCode;
use App\Enums\TimeEntryStatus;
use App\Models\ActivityLog;
use App\Models\EmployeeRate;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\TimeCostCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Thêm, sửa, xóa đơn giá theo giờ của nhân viên (F-COST-01 thẻ "Đơn giá nhân viên", chỉ Quản lý).
 * Thêm:
 * - "Từ ngày này về sau" (mode open): đơn giá đang mở (effective_to rỗng) bắt đầu TRƯỚC ngày đó tự kết thúc
 *   vào ngày hôm trước. "Trong một khoảng" (mode range): có ngày kết thúc, không đóng đơn giá nào.
 * - Các khoảng của cùng một người không được chồng nhau (database.md quy tắc 6).
 * - Sau khi lưu: tính lại các dòng giờ CHƯA duyệt của người đó trong khoảng mới (giờ đã duyệt giữ nguyên).
 * plan() dùng chung cho dòng xem trước trên màn hình và kiểm tra khi lưu.
 */
class ManageEmployeeRates
{
    public const OPEN = 'open';

    public const RANGE = 'range';

    private const FOREVER = '9999-12-31';

    public function __construct(private TimeCostCalculator $calculator) {}

    /**
     * Kết quả nếu lưu: lỗi từng ô (errors), đơn giá bị chồng (overlap), đơn giá sẽ tự kết thúc (closes, closeOn),
     * số dòng giờ chưa duyệt sẽ được tính lại (recalc).
     *
     * @return array{errors: array<string, string>, overlap: ?EmployeeRate, closes: ?EmployeeRate, closeOn: ?string, recalc: int, from: ?string, to: ?string, rate: ?int}
     */
    public function plan(User $person, string|int|null $rate, ?string $from, string $mode, ?string $to, ?EmployeeRate $editing = null): array
    {
        $errors = [];
        $amount = self::parseAmount($rate);
        if ($amount === null) {
            $errors['rRate'] = __('costs.errors.rate');
        }
        $from = self::parseDate($from);
        if ($from === null) {
            $errors['rFrom'] = __('costs.errors.from');
        }
        $to = $mode === self::RANGE ? self::parseDate($to) : null;
        if ($mode === self::RANGE && ($to === null || ($from !== null && $to < $from))) {
            $errors['rTo'] = __('costs.errors.to');
        }

        $result = ['errors' => $errors, 'overlap' => null, 'closes' => null, 'closeOn' => null, 'recalc' => 0,
            'from' => $from, 'to' => $to, 'rate' => $amount];
        if ($from === null || ($mode === self::RANGE && isset($errors['rTo']))) {
            return $result;
        }

        // Đang sửa một dòng: bỏ chính dòng đó khi so chồng khoảng, và KHÔNG tự đóng đơn giá nào khác.
        $rates = EmployeeRate::query()->where('user_id', $person->id)
            ->when($editing, fn ($q) => $q->whereKeyNot($editing->id))
            ->orderBy('effective_from')->get();
        $open = $editing ? null : $rates->first(fn (EmployeeRate $r) => $r->effective_to === null);
        $newEnd = $to ?? self::FOREVER;

        foreach ($rates as $r) {
            if ($mode === self::OPEN && $open !== null && $r->is($open) && $from > $r->effective_from->toDateString()) {
                continue; // đơn giá đang mở sẽ tự kết thúc vào ngày hôm trước
            }
            $rEnd = $r->effective_to?->toDateString() ?? self::FOREVER;
            if ($from <= $rEnd && $r->effective_from->toDateString() <= $newEnd) {
                $result['overlap'] = $r;
                $result['errors']['rFrom'] = __('costs.errors.overlap');

                return $result;
            }
        }

        if ($mode === self::OPEN && $open !== null) {
            $result['closes'] = $open;
            $result['closeOn'] = CarbonImmutable::parse($from)->subDay()->toDateString();
        }
        $result['recalc'] = TimeEntry::query()
            ->where('user_id', $person->id)
            ->where('status', TimeEntryStatus::Submitted)
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $newEnd)
            ->count();

        return $result;
    }

    public function handle(User $actor, User $person, string|int|null $rate, ?string $from, string $mode, ?string $to, ?string $note): EmployeeRate
    {
        Gate::forUser($actor)->authorize(PermissionCode::AdminManage->value);
        if (! in_array($mode, [self::OPEN, self::RANGE], true)) {
            throw ValidationException::withMessages(['rMode' => __('costs.errors.mode')]);
        }

        return DB::transaction(function () use ($actor, $person, $rate, $from, $mode, $to, $note) {
            // Khóa các dòng đơn giá của người này để hai lần lưu cùng lúc không tạo khoảng chồng nhau.
            EmployeeRate::query()->where('user_id', $person->id)->lockForUpdate()->get();

            $plan = $this->plan($person, $rate, $from, $mode, $to);
            if ($plan['errors'] !== []) {
                throw ValidationException::withMessages($plan['errors']);
            }

            if ($plan['closes'] !== null) {
                $plan['closes']->update(['effective_to' => $plan['closeOn']]);
            }

            $created = EmployeeRate::create([
                'user_id' => $person->id,
                'hourly_rate' => $plan['rate'],
                'effective_from' => $plan['from'],
                'effective_to' => $plan['to'],
                'note' => ($n = trim((string) $note)) === '' ? null : mb_substr($n, 0, 255),
                'created_by' => $actor->id,
            ]);

            $this->calculator->recalculateUnapproved($person->id, $plan['from'], $plan['to']);

            ActivityLog::record('rate.create', $created, [
                'user_id' => $person->id,
                'hourly_rate' => $plan['rate'],
                'from' => $plan['from'],
                'to' => $plan['to'],
                'closed_rate_id' => $plan['closes']?->id,
            ], actor: $actor);

            return $created;
        });
    }

    /**
     * Sửa một đơn giá (để sửa nhập nhầm): chỉ khi chưa có giờ đã duyệt dùng đơn giá đó.
     * Tính lại giờ chưa duyệt trong khoảng cũ và khoảng mới.
     */
    public function update(User $actor, EmployeeRate $rateRow, string|int|null $rate, ?string $from, string $mode, ?string $to, ?string $note): EmployeeRate
    {
        Gate::forUser($actor)->authorize(PermissionCode::AdminManage->value);
        if (! in_array($mode, [self::OPEN, self::RANGE], true)) {
            throw ValidationException::withMessages(['rMode' => __('costs.errors.mode')]);
        }

        return DB::transaction(function () use ($actor, $rateRow, $rate, $from, $mode, $to, $note) {
            $rateRow = self::lockFresh($rateRow);
            self::ensureEditable($rateRow);

            $plan = $this->plan($rateRow->user, $rate, $from, $mode, $to, $rateRow);
            if ($plan['errors'] !== []) {
                throw ValidationException::withMessages($plan['errors']);
            }

            $before = self::snapshot($rateRow);
            $rateRow->update([
                'hourly_rate' => $plan['rate'],
                'effective_from' => $plan['from'],
                'effective_to' => $plan['to'],
                'note' => ($n = trim((string) $note)) === '' ? null : mb_substr($n, 0, 255),
            ]);

            $this->calculator->recalculateUnapproved($rateRow->user_id, $before['from'], $before['to']);
            $this->calculator->recalculateUnapproved($rateRow->user_id, $plan['from'], $plan['to']);

            ActivityLog::record('rate.update', $rateRow, [
                'user_id' => $rateRow->user_id,
                'before' => $before,
                'after' => self::snapshot($rateRow),
            ], actor: $actor);

            return $rateRow;
        });
    }

    /** Xóa (mềm) một đơn giá: chỉ khi chưa có giờ đã duyệt dùng nó. Giờ chưa duyệt trong khoảng đó được tính lại. */
    public function delete(User $actor, EmployeeRate $rateRow): void
    {
        Gate::forUser($actor)->authorize(PermissionCode::AdminManage->value);

        DB::transaction(function () use ($actor, $rateRow) {
            $rateRow = self::lockFresh($rateRow);
            self::ensureEditable($rateRow);

            $before = self::snapshot($rateRow);
            $rateRow->delete();
            $this->calculator->recalculateUnapproved($rateRow->user_id, $before['from'], $before['to']);

            ActivityLog::record('rate.delete', $rateRow, ['user_id' => $rateRow->user_id, 'before' => $before], actor: $actor);
        });
    }

    /** Đã có giờ ĐÃ DUYỆT dùng đơn giá này thì không sửa, không xóa được. */
    public static function usedByApproved(EmployeeRate $rateRow): bool
    {
        return TimeEntry::query()->where('rate_id', $rateRow->id)->where('status', TimeEntryStatus::Approved)->exists();
    }

    /**
     * Khóa mọi đơn giá của người đó rồi trả về bản mới đọc từ cơ sở dữ liệu
     * (không dùng đối tượng màn hình đưa vào, vì có thể mang thuộc tính phụ hoặc đã cũ).
     */
    private static function lockFresh(EmployeeRate $rateRow): EmployeeRate
    {
        $rows = EmployeeRate::query()->where('user_id', $rateRow->user_id)->lockForUpdate()->get();

        return $rows->firstWhere('id', $rateRow->id) ?? throw (new ModelNotFoundException)->setModel(EmployeeRate::class, [$rateRow->id]);
    }

    private static function ensureEditable(EmployeeRate $rateRow): void
    {
        if (self::usedByApproved($rateRow)) {
            throw ValidationException::withMessages(['rRate' => __('costs.errors.rate_used')]);
        }
    }

    /** @return array{rate: int, from: string, to: ?string} */
    private static function snapshot(EmployeeRate $r): array
    {
        return ['rate' => $r->hourly_rate, 'from' => $r->effective_from->toDateString(), 'to' => $r->effective_to?->toDateString()];
    }

    /** Số tiền nguyên dương; nhận "250.000", "250,000", "250000". */
    public static function parseAmount(string|int|null $value): ?int
    {
        $digits = preg_replace('/[.,\s]/', '', trim((string) $value));
        if ($digits === '' || ! ctype_digit($digits) || strlen($digits) > 12) {
            return null;
        }
        $amount = (int) $digits;

        return $amount > 0 ? $amount : null;
    }

    private static function parseDate(?string $value): ?string
    {
        $value = trim((string) $value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date && $date->toDateString() === $value ? $value : null;
    }
}

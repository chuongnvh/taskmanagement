<?php

namespace App\Actions\Processes;

use App\Exceptions\ProcessLockedException;
use App\Models\Process;
use App\Models\Requirement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Sửa danh sách yêu cầu Y1, Y2… của quá trình sau khi đã mở (F-PRJ-03 mục 2).
 * Trưởng nhóm của quá trình hoặc Quản lý (ProcessPolicy::manage), chỉ khi quá trình chưa đóng.
 * Thứ tự trong danh sách gửi lên là thứ tự mới (đánh số lại Y1, Y2…). Yêu cầu bị bỏ khỏi danh sách thì xóa;
 * việc đang gắn với yêu cầu đó vẫn còn, chỉ không còn gắn với yêu cầu nào (khóa ngoại nullOnDelete).
 */
class SaveRequirements
{
    /**
     * @param  array<int, array{id: ?int, kind: string, title: string, note: ?string}>  $rows
     */
    public function handle(User $actor, Process $process, array $rows): void
    {
        Gate::forUser($actor)->authorize('manage', $process);

        if ($process->isLocked()) {
            throw new ProcessLockedException($process);
        }

        DB::transaction(function () use ($process, $rows) {
            $existing = $process->requirements()->get()->keyBy('id');
            $keep = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id);

            $existing->except($keep->all())->each->delete();

            // seq là duy nhất trong quá trình: dời tạm các dòng giữ lại ra chỗ trống rồi mới đánh số lại.
            foreach ($existing->only($keep->all()) as $req) {
                $req->update(['seq' => $req->seq + 10000]);
            }

            foreach (array_values($rows) as $i => $row) {
                $values = [
                    'seq' => $i + 1,
                    'kind' => $row['kind'],
                    'title' => $row['title'],
                    'note' => ($row['note'] ?? '') ?: null,
                ];

                $req = ! empty($row['id']) ? $existing->get((int) $row['id']) : null;
                $req ? $req->update($values) : Requirement::create($values + ['process_id' => $process->id]);
            }
        });
    }
}

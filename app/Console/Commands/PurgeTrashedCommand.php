<?php

namespace App\Console\Commands;

use App\Enums\TimeEntryStatus;
use App\Models\Answer;
use App\Models\Document;
use App\Models\EmployeeRate;
use App\Models\Project;
use App\Models\Question;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TimeEntry;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Xóa hẳn dữ liệu đã xóa mềm quá 90 ngày (KT-12, database.md quy tắc 10), kèm tệp đi kèm.
 * - Giờ làm đã duyệt không bao giờ bị xóa; việc còn giờ đã duyệt được giữ lại (lịch sử chi phí).
 * - Xóa hẳn việc thì xóa luôn nhật ký tiến độ và giờ chưa duyệt của việc đó; xóa hẳn câu hỏi thì xóa luôn câu trả lời.
 * - Dòng bị dữ liệu khác tham chiếu (khóa ngoại chặn) thì bỏ qua, báo số dòng bỏ qua.
 * - Nhật ký hoạt động không bị xóa.
 * Lịch: hằng ngày (routes/console.php).
 */
class PurgeTrashedCommand extends Command
{
    public const DAYS = 90;

    protected $signature = 'gonviec:purge-trashed';

    protected $description = 'Xóa hẳn dữ liệu đã xóa mềm quá 90 ngày và tệp đi kèm';

    private int $deleted = 0;

    private int $skipped = 0;

    public function handle(): int
    {
        $cutoff = now()->subDays(self::DAYS);
        $old = fn (string $model) => $model::onlyTrashed()->where('deleted_at', '<', $cutoff);

        // Giờ làm (chưa duyệt) và đơn giá: không có dữ liệu nào phụ thuộc chặn xóa.
        foreach ($old(TimeEntry::class)->where('status', '!=', TimeEntryStatus::Approved->value)->get() as $entry) {
            $this->purge($entry);
        }
        foreach ($old(EmployeeRate::class)->get() as $rate) {
            $this->purge($rate);
        }

        // Tài liệu: phiên bản sau trước, bản đầu sau cùng; xóa tệp thật khi xóa được dòng.
        foreach ($old(Document::class)->orderByDesc('version_no')->get() as $document) {
            $this->purge($document, function () use ($document) {
                Storage::disk($document->disk)->delete($document->storage_path);
            });
        }

        // Câu hỏi: xóa câu trả lời trước (bỏ liên kết "thay thế" giữa các câu trả lời).
        foreach ($old(Question::class)->get() as $question) {
            $this->purge($question, before: function () use ($question) {
                Answer::where('question_id', $question->id)->update(['superseded_by' => null]);
                Answer::where('question_id', $question->id)->delete();
            });
        }

        // Việc: giữ lại nếu còn giờ đã duyệt; còn lại xóa giờ chưa duyệt và nhật ký tiến độ của việc.
        foreach ($old(Task::class)->get() as $task) {
            if (TimeEntry::withTrashed()->where('task_id', $task->id)->where('status', TimeEntryStatus::Approved->value)->exists()) {
                $this->skipped++;

                continue;
            }
            $this->purge($task, before: function () use ($task) {
                TimeEntry::withTrashed()->where('task_id', $task->id)->forceDelete();
                TaskProgressLog::where('task_id', $task->id)->delete();
            });
        }

        // Dự án: chỉ xóa hẳn được khi không còn quá trình, tài liệu, giờ làm gắn với nó (khóa ngoại chặn thì bỏ qua).
        foreach ($old(Project::class)->get() as $project) {
            $this->purge($project);
        }

        $this->info(__('console.purge', ['deleted' => $this->deleted, 'skipped' => $this->skipped, 'days' => self::DAYS]));

        return self::SUCCESS;
    }

    /** Xóa hẳn một dòng trong giao dịch; lỗi khóa ngoại thì hoàn tác và bỏ qua dòng đó. */
    private function purge(Model $model, ?callable $after = null, ?callable $before = null): void
    {
        try {
            DB::transaction(function () use ($model, $before) {
                $before && $before();
                $model->forceDelete();
            });
            $this->deleted++;
            $after && $after();
        } catch (QueryException) {
            $this->skipped++;
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Support\TaskDue;
use App\Support\TaskNotifications;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Nhắc việc sắp đến hạn (F-NTF-01): việc có hạn chót là NGÀY MAI (theo múi giờ công ty), chưa xong
 * (Chưa làm, Đang làm, Lỗi sửa lại), thuộc quá trình chưa đóng → báo người được giao.
 * Mỗi việc chỉ nhắc một lần cho mỗi hạn chót (chạy lại trong ngày không gửi trùng; đổi hạn thì nhắc lại).
 * Lịch: hằng ngày (routes/console.php).
 */
class RemindDueTasksCommand extends Command
{
    protected $signature = 'gonviec:remind-due';

    protected $description = 'Gửi thông báo cho việc đến hạn vào ngày mai';

    public function handle(): int
    {
        $tomorrow = TaskDue::today()->addDay()->toDateString();

        $tasks = Task::query()
            ->with('process.project')
            ->whereDate('due_date', $tomorrow)
            ->whereIn('status', [TaskStatus::Todo->value, TaskStatus::Doing->value, TaskStatus::Rework->value])
            ->whereNotNull('assignee_id')
            ->whereHas('process', fn ($q) => $q->whereNull('locked_at'))
            ->get();

        $sent = 0;
        foreach ($tasks as $task) {
            $already = DatabaseNotification::query()
                ->where('type', 'task.due_soon')
                ->where('notifiable_id', $task->assignee_id)
                ->where('data->params->task_id', $task->id)
                ->where('data->params->due', $tomorrow)
                ->exists();

            if (! $already) {
                TaskNotifications::toAssignee($task, 'task.due_soon', null, ['task_id' => $task->id]);
                $sent++;
            }
        }

        $this->info(__('console.remind_due', ['count' => $sent, 'date' => $tomorrow]));

        return self::SUCCESS;
    }
}

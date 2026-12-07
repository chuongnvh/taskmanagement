<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Công việc và nhật ký cập nhật tiến độ (docs/database.md mục 5).
| task_progress_logs chỉ thêm, không sửa, không xóa; chỉ có created_at.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->constrained('processes')->restrictOnDelete();
            $table->foreignId('requirement_id')->nullable()->constrained('requirements')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('assignee_id')->constrained('users')->restrictOnDelete();
            $table->string('priority', 20)->default('normal')->comment('urgent · high · normal · low');
            $table->date('start_date');
            $table->date('due_date');
            $table->unsignedSmallInteger('planned_days')->default(1)->comment('Số ngày làm việc, tự tính, tối thiểu 1');
            $table->decimal('weight_override', 6, 2)->nullable()->comment('Sửa tay; rỗng = dùng planned_days');
            $table->unsignedTinyInteger('progress_pct')->default(0);
            $table->string('status', 20)->default('todo')->comment('todo · doing · review · rework · done · cancelled');
            $table->boolean('needs_help')->default(false);
            $table->foreignId('carried_from_task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['assignee_id', 'status']);
            $table->index('process_id');
            $table->index('due_date');
        });

        Schema::create('task_progress_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 20)->comment('progress · submit · confirm · return · cancel · reopen');
            $table->unsignedTinyInteger('pct_before');
            $table->unsignedTinyInteger('pct_after');
            $table->string('status_before', 20);
            $table->string('status_after', 20);
            $table->text('note')->nullable();
            $table->boolean('needs_help')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['task_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_progress_logs');
        Schema::dropIfExists('tasks');
    }
};

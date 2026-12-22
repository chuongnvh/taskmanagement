<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Chi phí nhân sự (docs/database.md mục 3): đơn giá theo giờ của nhân viên và giờ làm việc.
| Tiền lưu BIGINT, giờ lưu DECIMAL(5,2) (KT-09). Cả hai bảng xóa mềm (CLAUDE.md quy tắc 6);
| dòng giờ đã duyệt không sửa, không xóa (quy tắc 5, chặn ở model TimeEntry).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('hourly_rate')->comment('Đơn giá giờ thường, theo company_settings.currency');
            $table->date('effective_from');
            $table->date('effective_to')->nullable()->comment('Rỗng = từ ngày này về sau');
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'effective_from']);
        });

        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->restrictOnDelete();
            $table->foreignId('process_id')->constrained('processes')->restrictOnDelete();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->date('work_date');
            $table->decimal('hours', 5, 2)->comment('0,25 đến 24');
            $table->string('note', 255)->nullable();
            $table->string('day_type', 20)->comment('weekday · weekend · holiday; ngày nghỉ bù xếp vào weekend');
            $table->decimal('regular_hours', 5, 2)->default(0)->comment('Phần giờ × 1');
            $table->decimal('overtime_hours', 5, 2)->default(0)->comment('Phần giờ × hệ số');
            $table->decimal('multiplier', 4, 2)->comment('Hệ số lấy từ company_settings lúc tính');
            $table->foreignId('rate_id')->nullable()->constrained('employee_rates')->nullOnDelete()->comment('Rỗng = chưa có đơn giá');
            $table->unsignedBigInteger('hourly_rate')->default(0);
            $table->unsignedBigInteger('cost_amount')->default(0);
            $table->string('status', 20)->default('submitted')->comment('submitted · approved · rejected');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 255)->nullable();
            $table->foreignId('progress_log_id')->nullable()->constrained('task_progress_logs')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'work_date']);
            $table->index(['user_id', 'work_date']);
            $table->index(['process_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
        Schema::dropIfExists('employee_rates');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Quá trình (giai đoạn) của dự án (docs/database.md mục 2).
| Mỗi quá trình có đúng một trưởng nhóm (lead_id, bắt buộc); không có ngân sách riêng.
| Đã đóng (locked_at có giá trị) thì mọi dữ liệu con chỉ được đọc.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->string('code', 20)->comment('Ví dụ v1.0; duy nhất trong một dự án');
            $table->string('name', 150);
            $table->string('type', 20)->comment('build · edit · request · other');
            $table->string('type_other', 100)->nullable();
            $table->string('change_level', 20)->comment('minor · major · hotfix · other');
            $table->string('change_level_other', 100)->nullable();
            $table->string('source', 20)->comment('customer · management · partner · defect · regulation · other');
            $table->string('source_other', 100)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('lead_id')->constrained('users')->restrictOnDelete()->comment('Trưởng nhóm của quá trình');
            $table->date('start_date');
            $table->date('planned_end_date');
            $table->date('actual_end_date')->nullable();
            $table->string('status', 20)->default('doing')->comment('draft · doing · done');
            $table->timestamp('locked_at')->nullable()->comment('Có giá trị = đã đóng, chỉ được xem');
            $table->foreignId('previous_process_id')->nullable()->constrained('processes')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'code']);
            $table->index('lead_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processes');
    }
};

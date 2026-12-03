<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Nhật ký hoạt động (docs/database.md mục 8): chỉ thêm, không sửa, không xóa.
| Chỉ có created_at (không có updated_at vì không bao giờ sửa).
| Không bị tác vụ dọn dữ liệu 90 ngày xóa.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete()
                ->comment('Người thực hiện; rỗng = hệ thống');
            $table->string('action', 60)->comment('Ví dụ process.open, role.change');
            $table->string('entity_type', 40)->nullable()->comment('Ví dụ task, process');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->json('data')->nullable()->comment('Giá trị trước và sau khi đổi');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['project_id', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};

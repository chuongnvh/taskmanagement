<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Nghiệm thu (F-PRJ-04, database.md mục 4): mỗi quá trình tối đa một dòng, tạo ở lần đóng đầu tiên,
| các lần đóng sau cập nhật chính dòng đó. Mọi ô nghiệm thu đều không bắt buộc.
| Lịch sử đóng / mở lại nằm ở activity_logs (process.close, process.reopen).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->unique()->constrained('processes')->cascadeOnDelete();
            $table->string('result', 20)->nullable();          // pass · conditional · fail
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approver_label', 100)->nullable();  // người duyệt bên ngoài, ví dụ "Khách hàng"
            $table->text('note')->nullable();
            $table->foreignId('minutes_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acceptances');
    }
};

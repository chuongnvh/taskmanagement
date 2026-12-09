<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Tài liệu theo quá trình, nhiều phiên bản (docs/database.md mục 6).
| Mỗi phiên bản là một dòng; bản đầu có root_document_id rỗng, bản sau trỏ về bản đầu.
| question_id: khóa ngoại tới bảng questions được thêm ở migration tạo bảng questions (bước 3c).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('process_id')->constrained('processes')->restrictOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->unsignedBigInteger('question_id')->nullable()->comment('Tệp đính kèm câu hỏi');
            $table->foreignId('root_document_id')->nullable()->constrained('documents')->restrictOnDelete()
                ->comment('Bản đầu của tài liệu; rỗng = chính dòng này là bản đầu');
            $table->unsignedSmallInteger('version_no')->default(1);
            $table->string('name');
            $table->string('kind', 20)->default('other')->comment('requirement · design · change · minutes · other');
            $table->string('disk', 20);
            $table->string('storage_path', 500);
            $table->string('original_name');
            $table->string('extension', 20);
            $table->string('mime_type', 100)->comment('Do máy chủ tự nhận diện');
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('process_id');
            $table->index('question_id');
            $table->index('root_document_id');
            $table->index('task_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};

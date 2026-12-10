<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Hỏi và đáp (docs/database.md mục 7). answers chỉ thêm, không sửa nội dung (chỉ ghi superseded_by một lần
| khi có câu trả lời thay thế). Thêm khóa ngoại documents.question_id (cột đã tạo ở bước 3b).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->constrained('processes')->restrictOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->foreignId('asked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('asked_by_label', 100)->nullable()->comment('Nguồn không phải người dùng, ví dụ "Từ biên bản họp"');
            $table->foreignId('asked_to')->constrained('users')->restrictOnDelete();
            $table->boolean('urgent')->default(false);
            $table->string('status', 20)->default('open')->comment('open · answered');
            $table->foreignId('carried_from_question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['asked_to', 'status']);
            $table->index('process_id');
            $table->index('task_id');
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->foreignId('process_id')->constrained('processes')->restrictOnDelete()->comment('Quá trình lúc trả lời');
            $table->text('body');
            $table->foreignId('answered_by')->constrained('users')->restrictOnDelete();
            $table->string('kind', 20)->comment('first · replace · supplement · followup');
            $table->foreignId('superseded_by')->nullable()->constrained('answers')->restrictOnDelete()
                ->comment('Câu trả lời đã thay nó; rỗng = còn hiệu lực');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['question_id', 'id']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->foreign('question_id')->references('id')->on('questions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['question_id']);
        });
        Schema::dropIfExists('answers');
        Schema::dropIfExists('questions');
    }
};

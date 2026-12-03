<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Dự án và thành viên dự án (docs/database.md mục 1–2).
| Tạo sớm ở giai đoạn 1 (chưa có màn hình) để lời mời chọn được dự án,
| activity_logs.project_id có khóa ngoại và kiểm tra quyền theo dự án thử được ngay.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 10)->unique()->comment('Mã viết tắt, chữ in hoa không dấu, ví dụ WEB');
            $table->text('description')->nullable();
            $table->string('client_name', 150)->nullable()->comment('Khách hàng / bộ phận yêu cầu');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->char('color', 7)->default('#3B82F6')->comment('Màu nhận diện trên menu');
            $table->string('status', 20)->default('active')->comment('active · done · archived');
            $table->date('start_date');
            $table->date('target_date')->comment('Hạn ra mắt theo kế hoạch');
            $table->date('forecast_date')->nullable()->comment('Ngày dự kiến xong');
            $table->bigInteger('budget_amount')->default(0)->comment('Theo company_settings.currency');
            $table->string('status_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('project_role', 20)->comment('view chỉ xem · member thành viên');
            $table->timestamps();

            $table->primary(['project_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('projects');
    }
};

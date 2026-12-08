<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Ngày lễ và ngày nghỉ bù (docs/database.md mục 3). Màn hình Thiết lập ngày lễ làm ở giai đoạn 4;
| giai đoạn 2 chỉ cần dữ liệu để tính số ngày làm việc (trọng số công việc).
| Mỗi năm một dòng riêng: "Lặp lại hằng năm" chỉ là cờ để sao chép sang năm sau.
| Xóa ngày lễ thì xóa luôn ngày nghỉ bù đi kèm (ON DELETE CASCADE) nên bảng này xóa hẳn, không xóa mềm.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name', 100);
            $table->boolean('repeats_yearly')->default(false)->comment('1 = sao chép sang năm sau');
            $table->string('kind', 20)->default('holiday')->comment('holiday ngày lễ · compensatory ngày nghỉ bù');
            $table->foreignId('compensates_holiday_id')->nullable()->unique()
                ->constrained('holidays')->cascadeOnDelete()->comment('Ngày lễ được bù (chỉ khi kind = compensatory)');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};

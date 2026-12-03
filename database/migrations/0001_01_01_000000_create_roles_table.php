<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Bảng roles phải có trước users (users.role_id trỏ tới đây).
| Tên tệp xếp trước "..._create_users_table" theo thứ tự chữ cái nên Laravel chạy tệp này trước.
| Xem docs/database.md mục 1.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('admin · pm · member · guest');
            $table->string('name_key', 60)->comment('Mã chữ để dịch, ví dụ role.pm');
            $table->boolean('is_system')->default(true)->comment('Vai trò có sẵn, không xóa được');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};

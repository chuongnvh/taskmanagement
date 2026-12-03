<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Danh sách quyền và bảng tích "vai trò nào có quyền nào" (docs/database.md mục 1).
| Danh sách quyền cụ thể được nạp ở bước F-USR-01 (ma trận phân quyền).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique()->comment('Ví dụ process.close, task.assign');
            $table->string('group_code', 20)->comment('overview, process, task, document, qa, cost, admin');
            $table->string('name_key', 60)->comment('Mã chữ để dịch');
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['role_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
    }
};

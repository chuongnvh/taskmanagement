<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Lời mời nhân viên (docs/database.md mục 1). Liên kết mời có hiệu lực 7 ngày.
| Chỉ lưu bản băm của mã trong liên kết, không lưu mã gốc.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('email', 191)->index();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->json('project_roles')->nullable()->comment('{"12":"member"}: mã dự án → quyền');
            $table->char('token_hash', 64)->unique()->comment('SHA-256 của mã trong liên kết');
            $table->foreignId('invited_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable()->comment('Rỗng = chưa kích hoạt');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};

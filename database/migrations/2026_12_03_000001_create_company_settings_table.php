<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Cài đặt chung của công ty: chỉ một dòng (docs/database.md mục 1).
| Mỗi bản cài phục vụ một công ty nên không có organization_id.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->comment('Tên công ty');
            $table->string('default_locale', 5)->default('vi')->comment('Ngôn ngữ mặc định cho người mới');
            $table->char('currency', 3)->default('VND')->comment('VND · JPY; chỉ đổi khi chưa có dữ liệu tiền');
            $table->string('timezone', 40)->default('Asia/Ho_Chi_Minh')->comment('Dùng để xác định "hôm nay"');
            $table->decimal('standard_daily_hours', 4, 2)->default(8.00);
            $table->decimal('ot_weekday_multiplier', 4, 2)->default(1.50);
            $table->decimal('ot_weekend_multiplier', 4, 2)->default(2.00);
            $table->decimal('ot_holiday_multiplier', 4, 2)->default(3.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};

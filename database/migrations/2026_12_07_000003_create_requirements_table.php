<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Hạng mục yêu cầu Y1, Y2… của quá trình (docs/database.md mục 4).
| Cũng là nội dung thẻ "Kết quả thay đổi" ở Lịch sử dự án.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->constrained('processes')->cascadeOnDelete();
            $table->unsignedSmallInteger('seq')->comment('Hiện Y1, Y2…; duy nhất trong quá trình');
            $table->string('kind', 20)->comment('add · edit · remove (so với quá trình trước)');
            $table->string('title');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['process_id', 'seq']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requirements');
    }
};

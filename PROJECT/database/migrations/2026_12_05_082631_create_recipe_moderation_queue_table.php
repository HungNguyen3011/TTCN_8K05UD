<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('congvieckiemduyet', function (Blueprint $table): void {
            $table->increments('MACONGVIEC');
            $table->string('LOAICONGVIEC', 30)->default('CONGTHUC');
            $table->unsignedInteger('MAPHIENBAN')->nullable();
            $table->unsignedBigInteger('NGUOIXULY')->nullable();
            $table->string('TRANGTHAI', 20)->default('TRONG_HANG_DOI');
            $table->dateTime('NGAYVAOHANGDOI')->useCurrent();
            $table->dateTime('HANXULY');
            $table->dateTime('NGAYNHAN')->nullable();
            $table->dateTime('NGAYHOANTHANH')->nullable();
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->dateTime('NGAYCAPNHAT')->useCurrent();
            $table->foreign('MAPHIENBAN')->references('MAPHIENBAN')->on('phienban_congthuc')->restrictOnDelete();
            $table->foreign('NGUOIXULY')->references('MANGUOIDUNG')->on('nguoidung')->nullOnDelete();
            $table->index(['TRANGTHAI', 'HANXULY']);
            $table->index(['NGUOIXULY', 'TRANGTHAI']);
        });

        Schema::create('lichsu_congviec', function (Blueprint $table): void {
            $table->increments('MALICHSU');
            $table->unsignedInteger('MACONGVIEC');
            $table->unsignedBigInteger('NGUOITHUCHIEN')->nullable();
            $table->string('LOAISUKIEN', 30);
            $table->text('NOIDUNG')->nullable();
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->foreign('MACONGVIEC')->references('MACONGVIEC')->on('congvieckiemduyet')->cascadeOnDelete();
            $table->foreign('NGUOITHUCHIEN')->references('MANGUOIDUNG')->on('nguoidung')->nullOnDelete();
            $table->index(['MACONGVIEC', 'NGAYTAO']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lichsu_congviec');
        Schema::dropIfExists('congvieckiemduyet');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baocaovipham', function (Blueprint $table): void {
            $table->increments('MABAOCAO');
            $table->unsignedInteger('MACONGTHUC')->nullable();
            $table->unsignedInteger('MABINHLUAN')->nullable();
            $table->unsignedBigInteger('NGUOIBAOCAO');
            $table->unsignedBigInteger('NGUOIXULY')->nullable();
            $table->string('LYDO', 150);
            $table->text('MOTA')->nullable();
            $table->string('TRANGTHAI', 20)->default('MOI');
            $table->dateTime('NGAYXULY')->nullable();
            $table->text('GHICHUXULY')->nullable();
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->dateTime('NGAYCAPNHAT')->useCurrent();
            $table->foreign('MACONGTHUC')->references('MACONGTHUC')->on('congthuc')->restrictOnDelete();
            $table->foreign('MABINHLUAN')->references('MABINHLUAN')->on('binhluan')->restrictOnDelete();
            $table->foreign('NGUOIBAOCAO')->references('MANGUOIDUNG')->on('nguoidung')->restrictOnDelete();
            $table->foreign('NGUOIXULY')->references('MANGUOIDUNG')->on('nguoidung')->nullOnDelete();
        });

        Schema::create('quyetdinhkiemduyet', function (Blueprint $table): void {
            $table->increments('MAQUYETDINH');
            $table->unsignedInteger('MACONGVIEC')->unique();
            $table->unsignedBigInteger('NGUOIXULY');
            $table->string('KETLUAN', 30);
            $table->text('LYDO')->nullable();
            $table->dateTime('NGAYQUYETDINH')->useCurrent();
            $table->foreign('MACONGVIEC')->references('MACONGVIEC')->on('congvieckiemduyet')->restrictOnDelete();
            $table->foreign('NGUOIXULY')->references('MANGUOIDUNG')->on('nguoidung')->restrictOnDelete();
        });

        Schema::create('khangnghi', function (Blueprint $table): void {
            $table->increments('MAKHANGNGHI');
            $table->unsignedInteger('MAQUYETDINH_GOC')->unique();
            $table->unsignedBigInteger('MANGUOIDUNG');
            $table->text('LYDO');
            $table->string('TRANGTHAIHOSO', 30)->default('DANG_XULY');
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->dateTime('NGAYDONG')->nullable();
            $table->foreign('MAQUYETDINH_GOC')->references('MAQUYETDINH')->on('quyetdinhkiemduyet')->restrictOnDelete();
            $table->foreign('MANGUOIDUNG')->references('MANGUOIDUNG')->on('nguoidung')->restrictOnDelete();
        });

        Schema::create('xemxetkhangnghi', function (Blueprint $table): void {
            $table->increments('MAXEMXET');
            $table->unsignedInteger('MAKHANGNGHI')->unique();
            $table->unsignedBigInteger('NGUOIXEMXET');
            $table->string('KETLUAN', 30);
            $table->text('LYDO')->nullable();
            $table->dateTime('NGAYKETLUAN')->useCurrent();
            $table->foreign('MAKHANGNGHI')->references('MAKHANGNGHI')->on('khangnghi')->restrictOnDelete();
            $table->foreign('NGUOIXEMXET')->references('MANGUOIDUNG')->on('nguoidung')->restrictOnDelete();
        });

        Schema::create('phanhoikhangnghi', function (Blueprint $table): void {
            $table->increments('MAPHANHOI');
            $table->unsignedInteger('MAKHANGNGHI')->unique();
            $table->string('TRANGTHAIPHANHOI', 20)->default('CHO_PHAN_HOI');
            $table->dateTime('NGAYTHONGBAO');
            $table->dateTime('HANPHANHOI');
            $table->dateTime('NGAYPHANHOI')->nullable();
            $table->foreign('MAKHANGNGHI')->references('MAKHANGNGHI')->on('khangnghi')->restrictOnDelete();
        });

        Schema::create('yeucautracongviec', function (Blueprint $table): void {
            $table->increments('MAYEUCAU');
            $table->unsignedInteger('MACONGVIEC');
            $table->unsignedBigInteger('NGUOIGUI');
            $table->unsignedBigInteger('NGUOIDUYET')->nullable();
            $table->text('LYDO');
            $table->string('TRANGTHAI', 20)->default('CHO_DUYET');
            $table->dateTime('NGAYGUI')->useCurrent();
            $table->dateTime('NGAYXULY')->nullable();
            $table->text('GHICHUXULY')->nullable();
            $table->foreign('MACONGVIEC')->references('MACONGVIEC')->on('congvieckiemduyet')->restrictOnDelete();
            $table->foreign('NGUOIGUI')->references('MANGUOIDUNG')->on('nguoidung')->restrictOnDelete();
            $table->foreign('NGUOIDUYET')->references('MANGUOIDUNG')->on('nguoidung')->nullOnDelete();
            $table->index(['MACONGVIEC', 'TRANGTHAI']);
        });

        Schema::create('thongbao', function (Blueprint $table): void {
            $table->increments('MATHONGBAO');
            $table->unsignedBigInteger('MANGUOIDUNG');
            $table->string('LOAITHONGBAO', 30);
            $table->string('TIEUDE', 200);
            $table->text('NOIDUNG');
            $table->string('DUONGDAN', 255)->nullable();
            $table->boolean('DADOC')->default(false);
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->dateTime('NGAYDOC')->nullable();
            $table->foreign('MANGUOIDUNG')->references('MANGUOIDUNG')->on('nguoidung')->cascadeOnDelete();
            $table->index(['MANGUOIDUNG', 'DADOC', 'NGAYTAO']);
        });

        Schema::create('otp_email', function (Blueprint $table): void {
            $table->increments('MAOTP');
            $table->string('EMAIL', 150)->index();
            $table->string('MAOTP_HASH', 255);
            $table->string('IP_ADDRESS', 45)->nullable();
            $table->unsignedTinyInteger('SOLANSAI')->default(0);
            $table->dateTime('NGAYGUIGAN')->useCurrent();
            $table->dateTime('NGAYHETHAN');
            $table->string('TRANGTHAI', 20)->default('CHO_XAC_THUC');
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->index(['EMAIL', 'TRANGTHAI', 'NGAYHETHAN']);
        });

        Schema::create('datlaimatkhau', function (Blueprint $table): void {
            $table->increments('MADATLAI');
            $table->unsignedBigInteger('MANGUOIDUNG');
            $table->string('TOKEN_HASH', 255);
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->dateTime('NGAYHETHAN');
            $table->dateTime('NGAYSUDUNG')->nullable();
            $table->foreign('MANGUOIDUNG')->references('MANGUOIDUNG')->on('nguoidung')->cascadeOnDelete();
            $table->index(['MANGUOIDUNG', 'NGAYHETHAN']);
        });

        Schema::table('congvieckiemduyet', function (Blueprint $table): void {
            $table->unsignedInteger('MABAOCAO')->nullable()->unique();
            $table->unsignedInteger('MAKHANGNGHI')->nullable()->unique();
            $table->foreign('MABAOCAO')->references('MABAOCAO')->on('baocaovipham')->restrictOnDelete();
            $table->foreign('MAKHANGNGHI')->references('MAKHANGNGHI')->on('khangnghi')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE baocaovipham ADD CONSTRAINT baocao_target_check CHECK ((MACONGTHUC IS NOT NULL AND MABINHLUAN IS NULL) OR (MACONGTHUC IS NULL AND MABINHLUAN IS NOT NULL))');
        DB::statement('ALTER TABLE congvieckiemduyet ADD CONSTRAINT cong_viec_target_check CHECK ((LOAICONGVIEC = "CONGTHUC" AND MAPHIENBAN IS NOT NULL AND MABAOCAO IS NULL AND MAKHANGNGHI IS NULL) OR (LOAICONGVIEC = "BAOCAO" AND MAPHIENBAN IS NULL AND MABAOCAO IS NOT NULL AND MAKHANGNGHI IS NULL) OR (LOAICONGVIEC = "KHANGNGHI" AND MAPHIENBAN IS NULL AND MABAOCAO IS NULL AND MAKHANGNGHI IS NOT NULL))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE congvieckiemduyet DROP CHECK cong_viec_target_check');
        DB::statement('ALTER TABLE baocaovipham DROP CHECK baocao_target_check');
        Schema::table('congvieckiemduyet', function (Blueprint $table): void {
            $table->dropForeign(['MABAOCAO']);
            $table->dropForeign(['MAKHANGNGHI']);
            $table->dropUnique(['MABAOCAO']);
            $table->dropUnique(['MAKHANGNGHI']);
            $table->dropColumn(['MABAOCAO', 'MAKHANGNGHI']);
        });
        Schema::dropIfExists('datlaimatkhau');
        Schema::dropIfExists('otp_email');
        Schema::dropIfExists('thongbao');
        Schema::dropIfExists('yeucautracongviec');
        Schema::dropIfExists('phanhoikhangnghi');
        Schema::dropIfExists('xemxetkhangnghi');
        Schema::dropIfExists('khangnghi');
        Schema::dropIfExists('quyetdinhkiemduyet');
        Schema::dropIfExists('baocaovipham');
    }
};

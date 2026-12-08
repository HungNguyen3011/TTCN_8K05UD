<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nguoidung', function (Blueprint $table): void {
            $table->dateTime('NGAYXACTHUC')->nullable();
        });

        Schema::create('vaitro', function (Blueprint $table): void {
            $table->increments('MAVAITRO');
            $table->string('TENVAITRO', 30)->unique();
            $table->string('MOTA', 255)->nullable();
        });

        Schema::create('nguoidung_vaitro', function (Blueprint $table): void {
            $table->bigIncrements('MANGANVAITRO');
            $table->unsignedBigInteger('MANGUOIDUNG');
            $table->unsignedInteger('MAVAITRO');
            $table->unsignedBigInteger('NGUOIGAN')->nullable();
            $table->unsignedBigInteger('NGUOIGO')->nullable();
            $table->string('TRANGTHAI', 20)->default('ACTIVE');
            $table->dateTime('NGAYGAN');
            $table->dateTime('NGAYGO')->nullable();
            $table->foreign('MANGUOIDUNG')->references('MANGUOIDUNG')->on('nguoidung')->restrictOnDelete();
            $table->foreign('MAVAITRO')->references('MAVAITRO')->on('vaitro')->restrictOnDelete();
            $table->foreign('NGUOIGAN')->references('MANGUOIDUNG')->on('nguoidung')->nullOnDelete();
            $table->foreign('NGUOIGO')->references('MANGUOIDUNG')->on('nguoidung')->nullOnDelete();
            $table->index(['MANGUOIDUNG', 'TRANGTHAI']);
        });

        DB::table('vaitro')->insert([
            ['TENVAITRO' => 'member', 'MOTA' => 'Thanh vien'],
            ['TENVAITRO' => 'moderator', 'MOTA' => 'Nguoi dieu phoi'],
            ['TENVAITRO' => 'admin', 'MOTA' => 'Quan tri vien'],
        ]);

        DB::table('nguoidung')->orderBy('MANGUOIDUNG')->each(function (object $user): void {
            $role = strtolower((string) ($user->VAITRO ?? 'member'));
            if (! in_array($role, ['member', 'moderator', 'admin'], true)) {
                $role = 'member';
            }
            $roleId = DB::table('vaitro')->where('TENVAITRO', $role)->value('MAVAITRO');
            DB::table('nguoidung_vaitro')->insert([
                'MANGUOIDUNG' => $user->MANGUOIDUNG,
                'MAVAITRO' => $roleId,
                'TRANGTHAI' => 'ACTIVE',
                'NGAYGAN' => now(),
            ]);
        });

        Schema::create('phienban_congthuc', function (Blueprint $table): void {
            $table->increments('MAPHIENBAN');
            $table->unsignedInteger('MACONGTHUC');
            $table->unsignedBigInteger('NGUOISUADOI');
            $table->unsignedInteger('SOVERSION');
            $table->string('TENCONGTHUC', 200);
            $table->unsignedInteger('MADANHMUC');
            $table->text('MOTA')->nullable();
            $table->unsignedInteger('THOIGIANNAU')->nullable();
            $table->string('DOKHO', 20)->nullable();
            $table->string('HINHANH', 255)->nullable();
            $table->string('TRANGTHAI', 20)->default('CHO_DUYET');
            $table->dateTime('NGAYGUI')->useCurrent();
            $table->dateTime('NGAYQUYETDINH')->nullable();
            $table->text('LYDOTUCHOI')->nullable();
            $table->dateTime('NGAYTAO')->useCurrent();
            $table->dateTime('NGAYCAPNHAT')->useCurrent();
            $table->unique(['MACONGTHUC', 'SOVERSION']);
            $table->unique(['MACONGTHUC', 'MAPHIENBAN']);
            $table->foreign('MACONGTHUC')->references('MACONGTHUC')->on('congthuc')->cascadeOnDelete();
            $table->foreign('NGUOISUADOI')->references('MANGUOIDUNG')->on('nguoidung')->restrictOnDelete();
            $table->foreign('MADANHMUC')->references('MADANHMUC')->on('danhmuc')->restrictOnDelete();
            $table->index(['TRANGTHAI', 'NGAYGUI']);
        });

        Schema::create('phienban_nguyenlieu', function (Blueprint $table): void {
            $table->increments('MAPHIENBANNGUYENLIEU');
            $table->unsignedInteger('MAPHIENBAN');
            $table->unsignedInteger('MANGUYENLIEU')->nullable();
            $table->string('TENNGUYENLIEU', 150);
            $table->unsignedInteger('THUTU');
            $table->string('SOLUONG', 50)->nullable();
            $table->string('DONVI', 30)->nullable();
            $table->string('GHICHU', 255)->nullable();
            $table->unique(['MAPHIENBAN', 'THUTU']);
            $table->foreign('MAPHIENBAN')->references('MAPHIENBAN')->on('phienban_congthuc')->cascadeOnDelete();
            $table->foreign('MANGUYENLIEU')->references('MANGUYENLIEU')->on('nguyenlieu')->nullOnDelete();
        });

        Schema::create('phienban_buoc', function (Blueprint $table): void {
            $table->increments('MAPHIENBANBUOC');
            $table->unsignedInteger('MAPHIENBAN');
            $table->unsignedInteger('THUTU');
            $table->text('NOIDUNG');
            $table->unique(['MAPHIENBAN', 'THUTU']);
            $table->foreign('MAPHIENBAN')->references('MAPHIENBAN')->on('phienban_congthuc')->cascadeOnDelete();
        });

        Schema::table('congthuc', function (Blueprint $table): void {
            $table->unsignedInteger('MAPHIENBANCONGKHAI')->nullable();
            $table->foreign(['MACONGTHUC', 'MAPHIENBANCONGKHAI'])->references(['MACONGTHUC', 'MAPHIENBAN'])->on('phienban_congthuc')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('congthuc', function (Blueprint $table): void {
            $table->dropForeign(['MACONGTHUC', 'MAPHIENBANCONGKHAI']);
            $table->dropColumn('MAPHIENBANCONGKHAI');
        });
        Schema::dropIfExists('phienban_buoc');
        Schema::dropIfExists('phienban_nguyenlieu');
        Schema::dropIfExists('phienban_congthuc');
        Schema::dropIfExists('nguoidung_vaitro');
        Schema::dropIfExists('vaitro');
        Schema::table('nguoidung', function (Blueprint $table): void {
            $table->dropColumn('NGAYXACTHUC');
        });
    }
};

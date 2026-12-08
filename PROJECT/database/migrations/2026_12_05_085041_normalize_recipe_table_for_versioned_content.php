<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('congthuc')->orderBy('MACONGTHUC')->get()->each(function (object $recipe): void {
            $status = mb_strtolower(trim((string) $recipe->TRANGTHAI));
            $versionStatus = in_array($status, ['đã duyệt', 'da duyet', 'da_duyet', 'approved'], true)
                ? 'DA_DUYET'
                : (in_array($status, ['từ chối', 'tu choi', 'tu_choi', 'rejected'], true) ? 'TU_CHOI' : 'CHO_DUYET');
            $now = now();
            $versionId = DB::table('phienban_congthuc')->insertGetId([
                'MACONGTHUC' => $recipe->MACONGTHUC,
                'NGUOISUADOI' => $recipe->MANGUOIDUNG,
                'SOVERSION' => 1,
                'TENCONGTHUC' => $recipe->TENCONGTHUC,
                'MADANHMUC' => $recipe->MADANHMUC,
                'MOTA' => $recipe->MOTA,
                'THOIGIANNAU' => $recipe->THOIGIANNAU,
                'DOKHO' => $recipe->DOKHO,
                'HINHANH' => $recipe->HINHANH,
                'TRANGTHAI' => $versionStatus,
                'NGAYGUI' => $recipe->NGAYTAO ?? $now,
                'NGAYQUYETDINH' => $recipe->NGAYDUYET,
                'LYDOTUCHOI' => $recipe->LYDOTUCHOI,
                'NGAYTAO' => $recipe->NGAYTAO ?? $now,
                'NGAYCAPNHAT' => $recipe->NGAYCAPNHAT ?? $now,
            ], 'MAPHIENBAN');

            if ($versionStatus === 'DA_DUYET') {
                DB::table('congthuc')->where('MACONGTHUC', $recipe->MACONGTHUC)
                    ->update(['MAPHIENBANCONGKHAI' => $versionId]);
            }

            $position = 1;
            foreach (DB::table('congthuc_nguyenlieu')->where('MACONGTHUC', $recipe->MACONGTHUC)
                ->orderBy('MACONGTHUC_NGUYENLIEU')->get() as $line) {
                $ingredientName = DB::table('nguyenlieu')->where('MANGUYENLIEU', $line->MANGUYENLIEU)
                    ->value('TENGUYENLIEU') ?? 'Nguyên liệu';
                DB::table('phienban_nguyenlieu')->insert([
                    'MAPHIENBAN' => $versionId,
                    'MANGUYENLIEU' => $line->MANGUYENLIEU,
                    'TENNGUYENLIEU' => $ingredientName,
                    'THUTU' => $position++,
                    'SOLUONG' => $line->SOLUONG,
                    'DONVI' => $line->DONVI,
                    'GHICHU' => $line->GHICHU,
                ]);
            }

            foreach (DB::table('buocchebien')->where('MACONGTHUC', $recipe->MACONGTHUC)->orderBy('THUTU')->get() as $step) {
                DB::table('phienban_buoc')->insert([
                    'MAPHIENBAN' => $versionId,
                    'THUTU' => $step->THUTU,
                    'NOIDUNG' => $step->NOIDUNG,
                ]);
            }
        });

        Schema::dropIfExists('congthuc_nguyenlieu');
        Schema::dropIfExists('buocchebien');

        Schema::table('congthuc', function (Blueprint $table): void {
            $table->dropForeign(['MADANHMUC']);
            $table->dropForeign(['NGUOIDUYET']);
            $table->dropColumn([
                'MADANHMUC', 'NGUOIDUYET', 'TENCONGTHUC', 'MOTA', 'THOIGIANNAU', 'DOKHO',
                'HINHANH', 'TRANGTHAI', 'NGAYDUYET', 'LYDOTUCHOI',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('congthuc', function (Blueprint $table): void {
            $table->unsignedInteger('MADANHMUC')->nullable();
            $table->unsignedBigInteger('NGUOIDUYET')->nullable();
            $table->string('TENCONGTHUC', 200)->nullable();
            $table->text('MOTA')->nullable();
            $table->unsignedInteger('THOIGIANNAU')->nullable();
            $table->string('DOKHO', 20)->nullable();
            $table->string('HINHANH', 255)->nullable();
            $table->string('TRANGTHAI', 20)->default('Chờ duyệt');
            $table->dateTime('NGAYDUYET')->nullable();
            $table->text('LYDOTUCHOI')->nullable();
        });

        Schema::create('congthuc_nguyenlieu', function (Blueprint $table): void {
            $table->increments('MACONGTHUC_NGUYENLIEU');
            $table->unsignedInteger('MACONGTHUC');
            $table->unsignedInteger('MANGUYENLIEU');
            $table->string('SOLUONG', 50)->nullable();
            $table->string('DONVI', 30)->nullable();
            $table->string('GHICHU', 255)->nullable();
            $table->foreign('MACONGTHUC')->references('MACONGTHUC')->on('congthuc')->restrictOnDelete();
            $table->foreign('MANGUYENLIEU')->references('MANGUYENLIEU')->on('nguyenlieu')->restrictOnDelete();
        });

        Schema::create('buocchebien', function (Blueprint $table): void {
            $table->increments('MABUOC');
            $table->unsignedInteger('MACONGTHUC');
            $table->integer('THUTU');
            $table->text('NOIDUNG');
            $table->foreign('MACONGTHUC')->references('MACONGTHUC')->on('congthuc')->restrictOnDelete();
        });

        foreach (DB::table('congthuc')->orderBy('MACONGTHUC')->get() as $recipe) {
            $version = DB::table('phienban_congthuc')
                ->where('MAPHIENBAN', $recipe->MAPHIENBANCONGKHAI)
                ->first()
                ?? DB::table('phienban_congthuc')->where('MACONGTHUC', $recipe->MACONGTHUC)->orderByDesc('SOVERSION')->first();
            if (! $version) {
                continue;
            }

            DB::table('congthuc')->where('MACONGTHUC', $recipe->MACONGTHUC)->update([
                'MADANHMUC' => $version->MADANHMUC,
                'NGUOIDUYET' => null,
                'TENCONGTHUC' => $version->TENCONGTHUC,
                'MOTA' => $version->MOTA,
                'THOIGIANNAU' => $version->THOIGIANNAU,
                'DOKHO' => $version->DOKHO,
                'HINHANH' => $version->HINHANH,
                'TRANGTHAI' => $version->TRANGTHAI === 'DA_DUYET' ? 'Đã duyệt' : ($version->TRANGTHAI === 'TU_CHOI' ? 'Từ chối' : 'Chờ duyệt'),
                'NGAYDUYET' => $version->NGAYQUYETDINH,
                'LYDOTUCHOI' => $version->LYDOTUCHOI,
            ]);
            foreach (DB::table('phienban_nguyenlieu')->where('MAPHIENBAN', $version->MAPHIENBAN)->orderBy('THUTU')->get() as $line) {
                if ($line->MANGUYENLIEU !== null) {
                    DB::table('congthuc_nguyenlieu')->insert([
                        'MACONGTHUC' => $recipe->MACONGTHUC,
                        'MANGUYENLIEU' => $line->MANGUYENLIEU,
                        'SOLUONG' => $line->SOLUONG,
                        'DONVI' => $line->DONVI,
                        'GHICHU' => $line->GHICHU,
                    ]);
                }
            }
            foreach (DB::table('phienban_buoc')->where('MAPHIENBAN', $version->MAPHIENBAN)->orderBy('THUTU')->get() as $step) {
                DB::table('buocchebien')->insert([
                    'MACONGTHUC' => $recipe->MACONGTHUC,
                    'THUTU' => $step->THUTU,
                    'NOIDUNG' => $step->NOIDUNG,
                ]);
            }
        }

        Schema::table('congthuc', function (Blueprint $table): void {
            $table->unsignedInteger('MADANHMUC')->nullable(false)->change();
            $table->string('TENCONGTHUC', 200)->nullable(false)->change();
            $table->unsignedInteger('THOIGIANNAU')->nullable(false)->change();
            $table->string('DOKHO', 20)->nullable(false)->change();
            $table->foreign('MADANHMUC')->references('MADANHMUC')->on('danhmuc')->restrictOnDelete();
            $table->foreign('NGUOIDUYET')->references('MANGUOIDUNG')->on('nguoidung')->nullOnDelete();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('binhluan', 'NGAYCAPNHAP')) {
            Schema::table('binhluan', function (Blueprint $table): void {
                $table->renameColumn('NGAYCAPNHAP', 'NGAYCAPNHAT');
            });
        }

        foreach (['nguoidung', 'danhmuc', 'congthuc', 'binhluan', 'danhgia', 'yeuthich'] as $tableName) {
            DB::table($tableName)->whereNull('NGAYTAO')->update(['NGAYTAO' => now()]);
        }
        foreach (['nguoidung', 'danhmuc', 'congthuc', 'binhluan', 'danhgia'] as $tableName) {
            DB::table($tableName)->whereNull('NGAYCAPNHAT')->update(['NGAYCAPNHAT' => now()]);
        }

        Schema::table('nguoidung', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable(false)->change();
            $table->dateTime('NGAYCAPNHAT')->nullable(false)->change();
        });
        Schema::table('danhmuc', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable(false)->change();
            $table->dateTime('NGAYCAPNHAT')->nullable(false)->change();
        });
        Schema::table('congthuc', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable(false)->change();
            $table->dateTime('NGAYCAPNHAT')->nullable(false)->change();
        });
        Schema::table('binhluan', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable(false)->change();
        });
        Schema::table('danhgia', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable(false)->change();
        });
        Schema::table('yeuthich', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('danhgia', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable()->change();
        });
        Schema::table('yeuthich', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable()->change();
        });
        foreach (['nguoidung', 'danhmuc', 'congthuc'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dateTime('NGAYTAO')->nullable()->change();
                $table->dateTime('NGAYCAPNHAT')->nullable()->change();
            });
        }
        Schema::table('binhluan', function (Blueprint $table): void {
            $table->dateTime('NGAYTAO')->nullable()->change();
            $table->renameColumn('NGAYCAPNHAT', 'NGAYCAPNHAP');
        });
    }
};

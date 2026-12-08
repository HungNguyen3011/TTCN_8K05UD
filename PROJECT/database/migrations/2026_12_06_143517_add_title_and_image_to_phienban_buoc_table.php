<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phienban_buoc', function (Blueprint $table): void {
            $table->string('TIEUDE', 150)->nullable()->after('THUTU');
            $table->string('HINHANH', 255)->nullable()->after('NOIDUNG');
        });

        DB::table('phienban_buoc')->orderBy('MAPHIENBANBUOC')->get()->each(function (object $step): void {
            DB::table('phienban_buoc')->where('MAPHIENBANBUOC', $step->MAPHIENBANBUOC)->update([
                'TIEUDE' => 'Bước '.$step->THUTU,
            ]);
        });

        Schema::table('phienban_buoc', function (Blueprint $table): void {
            $table->string('TIEUDE', 150)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('phienban_buoc', function (Blueprint $table): void {
            $table->dropColumn(['TIEUDE', 'HINHANH']);
        });
    }
};

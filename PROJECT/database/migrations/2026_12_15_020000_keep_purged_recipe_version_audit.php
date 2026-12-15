<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('congvieckiemduyet', function (Blueprint $table): void {
            $table->unsignedInteger('MAPHIENBANDAXOA')->nullable()->unique();
            $table->unsignedInteger('MACONGTHUCDAXOA')->nullable()->index();
            $table->unsignedInteger('SOPHIENBANDAXOA')->nullable();
            $table->string('TENCONGTHUCDAXOA', 255)->nullable();
            $table->dateTime('NGAYXOAPHIENBAN')->nullable();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE congvieckiemduyet
            DROP CHECK cong_viec_target_check,
            ADD CONSTRAINT cong_viec_target_check CHECK (
                (LOAICONGVIEC = 'CONGTHUC' AND MABAOCAO IS NULL AND MAKHANGNGHI IS NULL AND (
                    (MAPHIENBAN IS NOT NULL AND MAPHIENBANDAXOA IS NULL AND NGAYXOAPHIENBAN IS NULL)
                    OR (MAPHIENBAN IS NULL AND MAPHIENBANDAXOA IS NOT NULL
                        AND NGAYXOAPHIENBAN IS NOT NULL AND TRANGTHAI = 'HOAN_THANH')
                ))
                OR (LOAICONGVIEC = 'BAOCAO' AND MAPHIENBAN IS NULL AND MAPHIENBANDAXOA IS NULL
                    AND MABAOCAO IS NOT NULL AND MAKHANGNGHI IS NULL)
                OR (LOAICONGVIEC = 'KHANGNGHI' AND MAPHIENBAN IS NULL AND MAPHIENBANDAXOA IS NULL
                    AND MABAOCAO IS NULL AND MAKHANGNGHI IS NOT NULL)
            )
            SQL);
    }

    public function down(): void
    {
        if (DB::table('congvieckiemduyet')->whereNotNull('MAPHIENBANDAXOA')->exists()) {
            throw new RuntimeException('Restore purged versions from a backup before rolling back this migration.');
        }

        DB::statement(<<<'SQL'
            ALTER TABLE congvieckiemduyet
            DROP CHECK cong_viec_target_check,
            ADD CONSTRAINT cong_viec_target_check CHECK (
                (LOAICONGVIEC = 'CONGTHUC' AND MAPHIENBAN IS NOT NULL AND MABAOCAO IS NULL AND MAKHANGNGHI IS NULL)
                OR (LOAICONGVIEC = 'BAOCAO' AND MAPHIENBAN IS NULL AND MABAOCAO IS NOT NULL AND MAKHANGNGHI IS NULL)
                OR (LOAICONGVIEC = 'KHANGNGHI' AND MAPHIENBAN IS NULL AND MABAOCAO IS NULL AND MAKHANGNGHI IS NOT NULL)
            )
            SQL);

        Schema::table('congvieckiemduyet', function (Blueprint $table): void {
            $table->dropColumn(['MAPHIENBANDAXOA', 'MACONGTHUCDAXOA', 'SOPHIENBANDAXOA', 'TENCONGTHUCDAXOA', 'NGAYXOAPHIENBAN']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('nguoidung', 'VAITRO')) {
            DB::table('nguoidung')->orderBy('MANGUOIDUNG')->each(function (object $user): void {
                $roleName = strtolower(trim((string) ($user->VAITRO ?? 'member')));
                if (! in_array($roleName, ['member', 'moderator', 'admin'], true)) {
                    $roleName = 'member';
                }
                $roleId = DB::table('vaitro')->where('TENVAITRO', $roleName)->value('MAVAITRO');
                if (! $roleId) {
                    return;
                }
                $hasHistory = DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $user->MANGUOIDUNG)
                    ->where('MAVAITRO', $roleId)->exists();
                if (! $hasHistory) {
                    DB::table('nguoidung_vaitro')->insert([
                        'MANGUOIDUNG' => $user->MANGUOIDUNG, 'MAVAITRO' => $roleId,
                        'TRANGTHAI' => 'ACTIVE', 'NGAYGAN' => $user->NGAYTAO ?? now(),
                    ]);
                }
            });
            Schema::table('nguoidung', function (Blueprint $table): void {
                $table->dropColumn('VAITRO');
            });
        }

        if (Schema::hasColumn('otp_email', 'SOLANSAI')) {
            Schema::table('otp_email', function (Blueprint $table): void {
                $table->unsignedInteger('SOLANSAI')->default(0)->change();
            });
        }
        if (Schema::hasColumn('otp_email', 'IP_ADDRESS')) {
            Schema::table('otp_email', function (Blueprint $table): void {
                $table->dropColumn('IP_ADDRESS');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('nguoidung', 'VAITRO')) {
            Schema::table('nguoidung', function (Blueprint $table): void {
                $table->string('VAITRO', 20)->default('member');
            });
            DB::table('nguoidung')->orderBy('MANGUOIDUNG')->each(function (object $user): void {
                $roles = DB::table('nguoidung_vaitro as assignment')
                    ->join('vaitro as role', 'role.MAVAITRO', '=', 'assignment.MAVAITRO')
                    ->where('assignment.MANGUOIDUNG', $user->MANGUOIDUNG)
                    ->where('assignment.TRANGTHAI', 'ACTIVE')->pluck('role.TENVAITRO')->all();
                $legacy = in_array('admin', $roles, true) ? 'admin' : (in_array('moderator', $roles, true) ? 'moderator' : 'member');
                DB::table('nguoidung')->where('MANGUOIDUNG', $user->MANGUOIDUNG)->update(['VAITRO' => $legacy]);
            });
        }
        if (Schema::hasTable('otp_email') && ! Schema::hasColumn('otp_email', 'IP_ADDRESS')) {
            Schema::table('otp_email', function (Blueprint $table): void {
                $table->string('IP_ADDRESS', 45)->nullable();
                $table->unsignedTinyInteger('SOLANSAI')->default(0)->change();
            });
        }
    }
};

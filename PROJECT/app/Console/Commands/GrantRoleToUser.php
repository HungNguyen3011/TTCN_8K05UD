<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:grant-role-to-user {email} {role : member, moderator, or admin}')]
#[Description('Grant an additional system role to an active account.')]
class GrantRoleToUser extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower((string) $this->argument('email'));
        $roleName = mb_strtolower((string) $this->argument('role'));
        if (! in_array($roleName, ['member', 'moderator', 'admin'], true)) {
            $this->error('Role must be member, moderator, or admin.');

            return self::FAILURE;
        }

        $user = User::query()->whereRaw('LOWER(EMAIL) = ?', [$email])->first();
        if (! $user || $user->TRANGTHAI !== 'active') {
            $this->error('No active account was found for that email.');

            return self::FAILURE;
        }
        $role = Role::query()->where('TENVAITRO', $roleName)->first();
        if (! $role) {
            $this->error('The requested role is not configured.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user, $role): void {
            $assignment = DB::table('nguoidung_vaitro')
                ->where('MANGUOIDUNG', $user->MANGUOIDUNG)
                ->where('MAVAITRO', $role->MAVAITRO)
                ->orderByDesc('MANGANVAITRO')
                ->first();
            if ($assignment && $assignment->TRANGTHAI === 'ACTIVE') {
                return;
            }
            DB::table('nguoidung_vaitro')->insert([
                'MANGUOIDUNG' => $user->MANGUOIDUNG,
                'MAVAITRO' => $role->MAVAITRO,
                'TRANGTHAI' => 'ACTIVE',
                'NGAYGAN' => now(),
            ]);
        });

        $this->info("Granted {$roleName} to the active account.");

        return self::SUCCESS;
    }
}

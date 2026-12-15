<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

#[Signature('moderation:purge-rejected-versions {--dry-run}')]
#[Description('Purge rejected recipe versions after a closed, upheld appeal without removing moderation history.')]
class PurgeRejectedRecipeVersions extends Command
{
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        if (! $dryRun && ! config('rejected_recipes.purge_enabled')) {
            $this->info('Automatic purge is disabled.');

            return self::SUCCESS;
        }

        $base = $this->candidates();
        if ($dryRun) {
            $this->info('Candidates: '.$base->distinct()->count('task.MACONGVIEC'));

            return self::SUCCESS;
        }

        $purged = 0;
        $base->select('task.MACONGVIEC')->distinct()->chunkById(100, function ($tasks) use (&$purged): void {
            foreach ($tasks as $task) {
                $purged += (int) DB::transaction(fn () => $this->purge((int) $task->MACONGVIEC), 3);
            }
        }, 'task.MACONGVIEC', 'MACONGVIEC');

        $this->info("Purged {$purged} rejected recipe version(s).");

        return self::SUCCESS;
    }

    private function candidates(): Builder
    {
        return DB::table('congvieckiemduyet as task')
            ->join('phienban_congthuc as version', 'version.MAPHIENBAN', '=', 'task.MAPHIENBAN')
            ->join('congthuc as recipe', 'recipe.MACONGTHUC', '=', 'version.MACONGTHUC')
            ->join('quyetdinhkiemduyet as decision', 'decision.MACONGVIEC', '=', 'task.MACONGVIEC')
            ->join('khangnghi as appeal', 'appeal.MAQUYETDINH_GOC', '=', 'decision.MAQUYETDINH')
            ->join('xemxetkhangnghi as review', 'review.MAKHANGNGHI', '=', 'appeal.MAKHANGNGHI')
            ->where('task.LOAICONGVIEC', 'CONGTHUC')
            ->where('task.TRANGTHAI', 'HOAN_THANH')
            ->where('version.TRANGTHAI', 'TU_CHOI')
            ->where('decision.KETLUAN', 'TU_CHOI')
            ->where('appeal.TRANGTHAIHOSO', 'DA_DONG')
            ->where('review.KETLUAN', 'GIU_QUYET_DINH')
            ->whereNotNull('appeal.NGAYDONG')
            ->where('appeal.NGAYDONG', '<=', now())
            ->where(fn (Builder $query) => $query->whereNull('recipe.MAPHIENBANCONGKHAI')
                ->orWhereColumn('recipe.MAPHIENBANCONGKHAI', '<>', 'version.MAPHIENBAN'))
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')->from('congvieckiemduyet as other')
                    ->whereColumn('other.MAPHIENBAN', 'task.MAPHIENBAN')
                    ->whereColumn('other.MACONGVIEC', '<>', 'task.MACONGVIEC');
            });
    }

    private function purge(int $taskId): bool
    {
        $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
        if (! $task || ! $task->MAPHIENBAN) {
            return false;
        }
        $version = DB::table('phienban_congthuc')->where('MAPHIENBAN', $task->MAPHIENBAN)->lockForUpdate()->first();
        if (! $version) {
            return false;
        }
        DB::table('congthuc')->where('MACONGTHUC', $version->MACONGTHUC)->lockForUpdate()->first();

        if (! $this->candidates()->where('task.MACONGVIEC', $taskId)->lockForUpdate()->first(['task.MACONGVIEC'])) {
            return false;
        }

        $now = now();
        DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->update([
            'MAPHIENBAN' => null,
            'MAPHIENBANDAXOA' => $version->MAPHIENBAN,
            'MACONGTHUCDAXOA' => $version->MACONGTHUC,
            'SOPHIENBANDAXOA' => $version->SOVERSION,
            'TENCONGTHUCDAXOA' => $version->TENCONGTHUC,
            'NGAYXOAPHIENBAN' => $now,
            'NGAYCAPNHAT' => $now,
        ]);
        DB::table('lichsu_congviec')->insert([
            'MACONGVIEC' => $taskId,
            'NGUOITHUCHIEN' => null,
            'LOAISUKIEN' => 'XOA_PHIEN_BAN_TU_CHOI',
            'NOIDUNG' => "Removed rejected version #{$version->MAPHIENBAN} after its appeal was closed and the rejection upheld.",
            'NGAYTAO' => $now,
        ]);
        DB::table('phienban_congthuc')->where('MAPHIENBAN', $version->MAPHIENBAN)->delete();

        return true;
    }
}

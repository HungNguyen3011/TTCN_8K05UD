<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('moderation:release-expired')]
#[Description('Return overdue tasks to the queue, notify administrators, and close unanswered appeals.')]
class ReleaseExpiredModerationTasks extends Command
{
    public function handle(): int
    {
        $taskIds = DB::table('congvieckiemduyet')
            ->whereIn('TRANGTHAI', ['TRONG_HANG_DOI', 'DANG_XU_LY'])
            ->where('HANXULY', '<=', now())
            ->pluck('MACONGVIEC');
        $adminIds = DB::table('nguoidung_vaitro')
            ->join('vaitro', 'vaitro.MAVAITRO', '=', 'nguoidung_vaitro.MAVAITRO')
            ->where('vaitro.TENVAITRO', 'admin')
            ->where('nguoidung_vaitro.TRANGTHAI', 'ACTIVE')
            ->pluck('MANGUOIDUNG');
        $released = 0;

        foreach ($taskIds as $taskId) {
            $released += DB::transaction(function () use ($taskId, $adminIds): int {
                $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
                if (! $task || ! in_array($task->TRANGTHAI, ['TRONG_HANG_DOI', 'DANG_XU_LY'], true) || $task->HANXULY > now()->toDateTimeString()) {
                    return 0;
                }

                $now = now();
                $hours = $task->LOAICONGVIEC === 'CONGTHUC' ? 24 : 48;
                DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->update([
                    'NGUOIXULY' => null,
                    'TRANGTHAI' => 'TRONG_HANG_DOI',
                    'NGAYVAOHANGDOI' => $now,
                    'HANXULY' => $now->copy()->addHours($hours),
                    'NGAYNHAN' => null,
                    'NGAYCAPNHAT' => $now,
                ]);
                DB::table('lichsu_congviec')->insert([
                    'MACONGVIEC' => $taskId,
                    'NGUOITHUCHIEN' => $task->NGUOIXULY,
                    'LOAISUKIEN' => 'QUA_HAN_TRA_HANG_DOI',
                    'NOIDUNG' => 'Công việc quá hạn, đã trả về hàng đợi và mở thời hạn xử lý mới.',
                    'NGAYTAO' => $now,
                ]);
                $taskUrl = match ($task->LOAICONGVIEC) {
                    'CONGTHUC' => route('moderation.recipes'),
                    'BAOCAO' => route('moderation.reports'),
                    default => route('moderation.appeals'),
                };
                foreach ($adminIds as $adminId) {
                    DB::table('thongbao')->insert([
                        'MANGUOIDUNG' => $adminId,
                        'LOAITHONGBAO' => 'CONG_VIEC_QUA_HAN',
                        'TIEUDE' => 'Công việc kiểm duyệt quá hạn',
                        'NOIDUNG' => "Công việc #{$taskId} quá hạn và đã được trả về hàng đợi.",
                        'DUONGDAN' => $taskUrl,
                        'DADOC' => false,
                        'NGAYTAO' => $now,
                    ]);
                }

                return 1;
            });
        }

        $appealIds = DB::table('phanhoikhangnghi')
            ->where('TRANGTHAIPHANHOI', 'CHO_PHAN_HOI')
            ->where('HANPHANHOI', '<=', now())
            ->pluck('MAKHANGNGHI');
        $closed = 0;
        foreach ($appealIds as $appealId) {
            $closed += DB::transaction(function () use ($appealId): int {
                $appeal = DB::table('khangnghi')->where('MAKHANGNGHI', $appealId)->lockForUpdate()->first();
                $response = DB::table('phanhoikhangnghi')->where('MAKHANGNGHI', $appealId)->lockForUpdate()->first();
                if (! $appeal || ! $response || $appeal->TRANGTHAIHOSO !== 'CHO_PHAN_HOI'
                    || $response->TRANGTHAIPHANHOI !== 'CHO_PHAN_HOI' || $response->HANPHANHOI > now()->toDateTimeString()) {
                    return 0;
                }

                $now = now();
                DB::table('phanhoikhangnghi')->where('MAKHANGNGHI', $appealId)->update(['TRANGTHAIPHANHOI' => 'KHONG_PHAN_HOI']);
                DB::table('khangnghi')->where('MAKHANGNGHI', $appealId)->update([
                    'TRANGTHAIHOSO' => 'DA_DONG', 'NGAYDONG' => $now,
                ]);
                $task = DB::table('congvieckiemduyet')->where('MAKHANGNGHI', $appealId)->first();
                if ($task) {
                    DB::table('lichsu_congviec')->insert([
                        'MACONGVIEC' => $task->MACONGVIEC,
                        'NGUOITHUCHIEN' => null,
                        'LOAISUKIEN' => 'KHONG_PHAN_HOI',
                        'NOIDUNG' => 'Hết hạn 3 ngày; ghi nhận không phản hồi và đóng hồ sơ.',
                        'NGAYTAO' => $now,
                    ]);
                }

                return 1;
            });
        }

        $this->info("Returned {$released} overdue task(s); closed {$closed} unanswered appeal(s).");

        return self::SUCCESS;
    }
}

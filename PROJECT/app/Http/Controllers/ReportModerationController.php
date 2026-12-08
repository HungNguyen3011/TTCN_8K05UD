<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportModerationController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureModerator($request);
        $tasks = DB::table('congvieckiemduyet as task')
            ->join('baocaovipham as report', 'report.MABAOCAO', '=', 'task.MABAOCAO')
            ->leftJoin('congthuc as recipe', 'recipe.MACONGTHUC', '=', 'report.MACONGTHUC')
            ->leftJoin('phienban_congthuc as version', 'version.MAPHIENBAN', '=', 'recipe.MAPHIENBANCONGKHAI')
            ->leftJoin('nguoidung as reporter', 'reporter.MANGUOIDUNG', '=', 'report.NGUOIBAOCAO')
            ->leftJoin('binhluan as comment', 'comment.MABINHLUAN', '=', 'report.MABINHLUAN')
            ->leftJoin('nguoidung as comment_author', 'comment_author.MANGUOIDUNG', '=', 'comment.MANGUOIDUNG')
            ->where('task.LOAICONGVIEC', 'BAOCAO')
            ->where(function ($query) use ($request): void {
                $query->where('task.TRANGTHAI', 'TRONG_HANG_DOI')
                    ->orWhere(function ($mine) use ($request): void {
                        $mine->where('task.TRANGTHAI', 'DANG_XU_LY')->where('task.NGUOIXULY', $request->user()->MANGUOIDUNG);
                    });
            })
            ->orderBy('task.NGAYVAOHANGDOI')
            ->select([
                'task.MACONGVIEC', 'task.TRANGTHAI as TRANGTHAICONGVIEC', 'task.NGUOIXULY', 'task.HANXULY',
                'report.MABAOCAO', 'report.MACONGTHUC', 'report.MABINHLUAN', 'report.LYDO', 'report.MOTA as MOTABAOCAO',
                'report.TRANGTHAI as TRANGTHAIBAOCAO', 'report.NGAYTAO', 'version.TENCONGTHUC', 'reporter.HOTEN as NGUOIBAOCAO',
                'comment.NOIDUNG as NOIDUNGBINHLUAN', 'comment_author.HOTEN as TACGIABINHLUAN',
            ])->paginate(10);
        $activeCount = DB::table('congvieckiemduyet')->where('NGUOIXULY', $request->user()->MANGUOIDUNG)
            ->where('TRANGTHAI', 'DANG_XU_LY')->count();

        $queueCount = DB::table('congvieckiemduyet')->where('TRANGTHAI', 'TRONG_HANG_DOI')->count();
        $overdueCount = DB::table('congvieckiemduyet')
            ->whereIn('TRANGTHAI', ['TRONG_HANG_DOI', 'DANG_XU_LY'])
            ->where('HANXULY', '<', now())
            ->count();

        return view('moderation.reports', compact('tasks', 'activeCount', 'queueCount', 'overdueCount'));
    }

    public function claim(Request $request, int $taskId): RedirectResponse
    {
        $this->ensureModerator($request);
        $userId = (int) $request->user()->MANGUOIDUNG;
        $result = DB::transaction(function () use ($taskId, $userId): string {
            DB::table('nguoidung')->where('MANGUOIDUNG', $userId)->lockForUpdate()->first();
            $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
            if (! $task || $task->LOAICONGVIEC !== 'BAOCAO' || $task->TRANGTHAI !== 'TRONG_HANG_DOI') {
                return 'unavailable';
            }
            if ($task->HANXULY <= now()->toDateTimeString()) {
                return 'expired';
            }
            $activeCount = DB::table('congvieckiemduyet')->where('NGUOIXULY', $userId)->where('TRANGTHAI', 'DANG_XU_LY')->count();
            if ($activeCount >= 5) {
                return 'limit';
            }
            DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->update([
                'NGUOIXULY' => $userId, 'TRANGTHAI' => 'DANG_XU_LY', 'NGAYNHAN' => now(), 'NGAYCAPNHAT' => now(),
            ]);
            $this->history($taskId, $userId, 'NHAN_VIEC', 'Moderator tự nhận xử lý báo cáo vi phạm.');

            return 'claimed';
        });

        return match ($result) {
            'claimed' => back()->with('status', 'Đã nhận báo cáo.'),
            'limit' => back()->withErrors(['task' => 'Bạn đã đạt giới hạn 5 công việc đang xử lý.']),
            'expired' => back()->withErrors(['task' => 'Báo cáo quá hạn và đang chờ tác vụ tự trả về hàng đợi.']),
            default => back()->withErrors(['task' => 'Báo cáo vừa được nhận hoặc không còn khả dụng.']),
        };
    }

    public function decide(Request $request, int $taskId): RedirectResponse
    {
        $this->ensureModerator($request);
        $data = $request->validate([
            'decision' => ['required', 'in:AN_NOI_DUNG,KHONG_VI_PHAM'],
            'reason' => ['required', 'string', 'max:5000'],
        ]);
        $userId = (int) $request->user()->MANGUOIDUNG;

        DB::transaction(function () use ($taskId, $userId, $data): void {
            $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
            abort_unless($task && $task->LOAICONGVIEC === 'BAOCAO' && $task->TRANGTHAI === 'DANG_XU_LY' && (int) $task->NGUOIXULY === $userId, 403);
            $report = DB::table('baocaovipham')->where('MABAOCAO', $task->MABAOCAO)->lockForUpdate()->first();
            $now = now();
            DB::table('baocaovipham')->where('MABAOCAO', $task->MABAOCAO)->update([
                'NGUOIXULY' => $userId,
                'TRANGTHAI' => $data['decision'],

                'NGAYCAPNHAT' => $now,

            ]);
            DB::table('quyetdinhkiemduyet')->insert([
                'MACONGVIEC' => $taskId,
                'NGUOIXULY' => $userId,
                'KETLUAN' => $data['decision'],
                'LYDO' => $data['reason'],
                'NGAYQUYETDINH' => $now,
            ]);
            DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->update([
                'TRANGTHAI' => 'HOAN_THANH', 'NGAYHOANTHANH' => $now, 'NGAYCAPNHAT' => $now,
            ]);
            $this->history($taskId, $userId, $data['decision'], $data['reason']);
            $recipientIds = [(int) $report->NGUOIBAOCAO];
            if ($data['decision'] === 'AN_NOI_DUNG') {
                $ownerId = $report->MACONGTHUC
                    ? DB::table('congthuc')->where('MACONGTHUC', $report->MACONGTHUC)->value('MANGUOIDUNG')
                    : DB::table('binhluan')->where('MABINHLUAN', $report->MABINHLUAN)->value('MANGUOIDUNG');
                if ($ownerId && ! in_array((int) $ownerId, $recipientIds, true)) {
                    $recipientIds[] = (int) $ownerId;
                }
            }
            foreach ($recipientIds as $recipientId) {
                DB::table('thongbao')->insert([
                    'MANGUOIDUNG' => $recipientId,
                    'LOAITHONGBAO' => 'KET_QUA_BAO_CAO',
                    'TIEUDE' => 'Báo cáo vi phạm đã được xử lý',
                    'NOIDUNG' => $data['decision'] === 'AN_NOI_DUNG' ? 'Nội dung bị báo cáo đã được ẩn.' : 'Moderator kết luận nội dung không vi phạm.',
                    'DUONGDAN' => route('home'),
                    'DADOC' => false,
                    'NGAYTAO' => $now,
                ]);
            }
        });

        return redirect()->route('moderation.reports')->with('status', 'Đã lưu kết luận xử lý báo cáo.');
    }

    private function ensureModerator(Request $request): void
    {
        abort_unless($request->user()->hasRole('moderator') || $request->user()->hasRole('admin'), 403);
    }

    private function history(int $taskId, ?int $userId, string $event, string $description): void
    {
        DB::table('lichsu_congviec')->insert([
            'MACONGVIEC' => $taskId, 'NGUOITHUCHIEN' => $userId, 'LOAISUKIEN' => $event,
            'NOIDUNG' => $description, 'NGAYTAO' => now(),
        ]);
    }
}

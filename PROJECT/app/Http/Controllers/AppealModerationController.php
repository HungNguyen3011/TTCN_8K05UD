<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppealModerationController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureModerator($request);
        $tasks = DB::table('congvieckiemduyet as task')
            ->join('khangnghi as appeal', 'appeal.MAKHANGNGHI', '=', 'task.MAKHANGNGHI')
            ->join('quyetdinhkiemduyet as original_decision', 'original_decision.MAQUYETDINH', '=', 'appeal.MAQUYETDINH_GOC')
            ->join('congvieckiemduyet as original_task', 'original_task.MACONGVIEC', '=', 'original_decision.MACONGVIEC')
            ->join('nguoidung as appellant', 'appellant.MANGUOIDUNG', '=', 'appeal.MANGUOIDUNG')
            ->leftJoin('phienban_congthuc as version', 'version.MAPHIENBAN', '=', 'original_task.MAPHIENBAN')
            ->leftJoin('baocaovipham as report', 'report.MABAOCAO', '=', 'original_task.MABAOCAO')
            ->leftJoin('congthuc as recipe', 'recipe.MACONGTHUC', '=', 'report.MACONGTHUC')
            ->leftJoin('binhluan as comment', 'comment.MABINHLUAN', '=', 'report.MABINHLUAN')
            ->where('task.LOAICONGVIEC', 'KHANGNGHI')
            ->where(function ($query) use ($request): void {
                $query->where('task.TRANGTHAI', 'TRONG_HANG_DOI')
                    ->orWhere(function ($mine) use ($request): void {
                        $mine->where('task.TRANGTHAI', 'DANG_XU_LY')->where('task.NGUOIXULY', $request->user()->MANGUOIDUNG);
                    });
            })
            ->orderBy('task.NGAYVAOHANGDOI')
            ->select([
                'task.MACONGVIEC', 'task.TRANGTHAI as TRANGTHAICONGVIEC', 'task.NGUOIXULY', 'task.HANXULY',
                'appeal.MAKHANGNGHI', 'appeal.LYDO as LYDOKHANGNGHI', 'appeal.TRANGTHAIHOSO',
                'original_decision.MAQUYETDINH', 'original_decision.KETLUAN as KETLUANBANDAU',
                'original_decision.NGUOIXULY as NGUOIXULYBANDAU', 'appellant.HOTEN as TENNGUOIKHANGNGHI',
                'version.MAPHIENBAN', 'version.TENCONGTHUC', 'report.MABAOCAO', 'report.LYDO as LYDOBAOCAO',
            ])->paginate(10);
        $activeCount = DB::table('congvieckiemduyet')->where('NGUOIXULY', $request->user()->MANGUOIDUNG)
            ->where('TRANGTHAI', 'DANG_XU_LY')->count();

        $queueCount = DB::table('congvieckiemduyet')->where('TRANGTHAI', 'TRONG_HANG_DOI')->count();
        $overdueCount = DB::table('congvieckiemduyet')
            ->whereIn('TRANGTHAI', ['TRONG_HANG_DOI', 'DANG_XU_LY'])
            ->where('HANXULY', '<', now())
            ->count();

        return view('moderation.appeals', compact('tasks', 'activeCount', 'queueCount', 'overdueCount'));
    }

    public function claim(Request $request, int $taskId): RedirectResponse
    {
        $this->ensureModerator($request);
        $userId = (int) $request->user()->MANGUOIDUNG;
        $isAdmin = $request->user()->hasRole('admin');
        $result = DB::transaction(function () use ($taskId, $userId, $isAdmin): string {
            DB::table('nguoidung')->where('MANGUOIDUNG', $userId)->lockForUpdate()->first();
            $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
            if (! $task || $task->LOAICONGVIEC !== 'KHANGNGHI' || $task->TRANGTHAI !== 'TRONG_HANG_DOI') {
                return 'unavailable';
            }
            if ($task->HANXULY <= now()->toDateTimeString()) {
                return 'expired';
            }
            $appeal = DB::table('khangnghi')->where('MAKHANGNGHI', $task->MAKHANGNGHI)->first();
            $original = DB::table('quyetdinhkiemduyet')->where('MAQUYETDINH', $appeal->MAQUYETDINH_GOC)->first();
            if (! $isAdmin && (int) $original->NGUOIXULY === $userId) {
                return 'same_reviewer';
            }
            $active = DB::table('congvieckiemduyet')->where('NGUOIXULY', $userId)
                ->where('TRANGTHAI', 'DANG_XU_LY')->count();
            if ($active >= 5) {
                return 'limit';
            }
            DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->update([
                'NGUOIXULY' => $userId, 'TRANGTHAI' => 'DANG_XU_LY', 'NGAYNHAN' => now(), 'NGAYCAPNHAT' => now(),
            ]);
            $this->history($taskId, $userId, 'NHAN_KHANG_NGHI', 'Moderator tự nhận xem xét lần hai.');

            return 'claimed';
        });

        return match ($result) {
            'claimed' => back()->with('status', 'Đã nhận kháng nghị.'),
            'same_reviewer' => back()->withErrors(['task' => 'Người xử lý lần hai phải khác người xử lý ban đầu; Admin có thể xử lý dự phòng.']),
            'limit' => back()->withErrors(['task' => 'Bạn đã đạt giới hạn 5 công việc đang xử lý.']),
            'expired' => back()->withErrors(['task' => 'Kháng nghị đã quá hạn và cần được đưa lại vào hàng đợi.']),
            default => back()->withErrors(['task' => 'Kháng nghị vừa được nhận hoặc không còn khả dụng.']),
        };
    }

    public function decide(Request $request, int $taskId): RedirectResponse
    {
        $this->ensureModerator($request);
        $data = $request->validate([
            'decision' => ['required', 'in:GIU_QUYET_DINH,THAY_DOI_QUYET_DINH'],
            'reason' => ['required', 'string', 'min:5', 'max:5000'],
        ]);
        $userId = (int) $request->user()->MANGUOIDUNG;
        $isAdmin = $request->user()->hasRole('admin');
        DB::transaction(function () use ($taskId, $data, $userId, $isAdmin): void {
            $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
            abort_unless($task && $task->LOAICONGVIEC === 'KHANGNGHI' && $task->TRANGTHAI === 'DANG_XU_LY'
                && (int) $task->NGUOIXULY === $userId, 403);
            $appeal = DB::table('khangnghi')->where('MAKHANGNGHI', $task->MAKHANGNGHI)->lockForUpdate()->first();
            $original = DB::table('quyetdinhkiemduyet')->where('MAQUYETDINH', $appeal->MAQUYETDINH_GOC)->first();
            abort_unless($isAdmin || (int) $original->NGUOIXULY !== $userId, 403, 'Người xử lý lần hai phải khác người xử lý ban đầu.');
            $originalTask = DB::table('congvieckiemduyet')->where('MACONGVIEC', $original->MACONGVIEC)->first();
            $now = now();
            DB::table('xemxetkhangnghi')->insert([
                'MAKHANGNGHI' => $appeal->MAKHANGNGHI, 'NGUOIXEMXET' => $userId,
                'KETLUAN' => $data['decision'], 'LYDO' => $data['reason'], 'NGAYKETLUAN' => $now,
            ]);
            if ($data['decision'] === 'THAY_DOI_QUYET_DINH') {
                $this->applyChangedDecision($originalTask, $original, $userId, $now);
            }
            DB::table('phanhoikhangnghi')->insert([
                'MAKHANGNGHI' => $appeal->MAKHANGNGHI, 'TRANGTHAIPHANHOI' => 'CHO_PHAN_HOI',
                'NGAYTHONGBAO' => $now, 'HANPHANHOI' => $now->copy()->addDays(3),
            ]);
            DB::table('khangnghi')->where('MAKHANGNGHI', $appeal->MAKHANGNGHI)->update(['TRANGTHAIHOSO' => 'CHO_PHAN_HOI']);
            DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->update([
                'TRANGTHAI' => 'HOAN_THANH', 'NGAYHOANTHANH' => $now, 'NGAYCAPNHAT' => $now,
            ]);
            $this->history($taskId, $userId, $data['decision'], $data['reason']);
            DB::table('thongbao')->insert([
                'MANGUOIDUNG' => $appeal->MANGUOIDUNG, 'LOAITHONGBAO' => 'KET_QUA_KHANG_NGHI',
                'TIEUDE' => 'Đã có kết luận kháng nghị',
                'NOIDUNG' => 'Kết luận lần hai: '.($data['decision'] === 'GIU_QUYET_DINH' ? 'giữ quyết định ban đầu.' : 'thay đổi quyết định ban đầu.').' Bạn có 3 ngày để phản hồi.',
                'DUONGDAN' => route('appeals.response', $appeal->MAKHANGNGHI), 'DADOC' => false, 'NGAYTAO' => $now,
            ]);
        });

        return redirect()->route('moderation.appeals')->with('status', 'Đã lưu kết luận lần hai và mở thời hạn 3 ngày để Member phản hồi.');
    }

    private function applyChangedDecision(object $task, object $decision, int $userId, $now): void
    {
        if ($task->LOAICONGVIEC === 'CONGTHUC') {
            $version = DB::table('phienban_congthuc')->where('MAPHIENBAN', $task->MAPHIENBAN)->lockForUpdate()->first();
            DB::table('phienban_congthuc')->where('MAPHIENBAN', $version->MAPHIENBAN)->update([
                'TRANGTHAI' => 'DA_DUYET', 'NGAYQUYETDINH' => $now, 'LYDOTUCHOI' => null, 'NGAYCAPNHAT' => $now,
            ]);
            DB::table('congthuc')->where('MACONGTHUC', $version->MACONGTHUC)->update([
                'MAPHIENBANCONGKHAI' => $version->MAPHIENBAN, 'NGAYCAPNHAT' => $now,
            ]);
        } elseif ($task->LOAICONGVIEC === 'BAOCAO') {
            $report = DB::table('baocaovipham')->where('MABAOCAO', $task->MABAOCAO)->lockForUpdate()->first();
            $status = $decision->KETLUAN === 'AN_NOI_DUNG' ? 'KHONG_VI_PHAM' : 'AN_NOI_DUNG';
            DB::table('baocaovipham')->where('MABAOCAO', $report->MABAOCAO)->update([
                'TRANGTHAI' => $status, 'NGUOIXULY' => $userId, 'NGAYXULY' => $now, 'NGAYCAPNHAT' => $now,
                'GHICHUXULY' => 'Thay đổi quyết định sau kháng nghị; kết luận ban đầu: '.$decision->KETLUAN,
            ]);
        }
    }

    private function ensureModerator(Request $request): void
    {
        abort_unless($request->user()->hasRole('moderator') || $request->user()->hasRole('admin'), 403);
    }

    private function history(int $taskId, int $userId, string $event, string $description): void
    {
        DB::table('lichsu_congviec')->insert([
            'MACONGVIEC' => $taskId, 'NGUOITHUCHIEN' => $userId, 'LOAISUKIEN' => $event,
            'NOIDUNG' => $description, 'NGAYTAO' => now(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ModerationTaskReturnController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);
        $requests = DB::table('yeucautracongviec as request')
            ->join('congvieckiemduyet as task', 'task.MACONGVIEC', '=', 'request.MACONGVIEC')
            ->join('nguoidung as sender', 'sender.MANGUOIDUNG', '=', 'request.NGUOIGUI')
            ->where('request.TRANGTHAI', 'CHO_DUYET')
            ->orderBy('request.NGAYGUI')
            ->select(['request.*', 'task.LOAICONGVIEC', 'task.TRANGTHAI as TRANGTHAICONGVIEC', 'task.NGUOIXULY', 'sender.HOTEN'])
            ->paginate(15);

        return view('admin.task-returns', compact('requests'));
    }

    public function requestReturn(Request $request, int $taskId): RedirectResponse
    {
        abort_unless($request->user()->hasRole('moderator'), 403);
        $data = $request->validate(['LYDO' => ['required', 'string', 'min:10', 'max:5000']]);
        $userId = (int) $request->user()->MANGUOIDUNG;

        DB::transaction(function () use ($taskId, $userId, $data): void {
            $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
            abort_if(! $task, 404);
            abort_unless($task->TRANGTHAI === 'DANG_XU_LY' && (int) $task->NGUOIXULY === $userId, 403);
            $pending = DB::table('yeucautracongviec')->where('MACONGVIEC', $taskId)->where('TRANGTHAI', 'CHO_DUYET')->exists();
            abort_if($pending, 409, 'Đã có yêu cầu trả việc đang chờ Admin xử lý.');
            $now = now();
            DB::table('yeucautracongviec')->insert([
                'MACONGVIEC' => $taskId,
                'NGUOIGUI' => $userId,
                'LYDO' => $data['LYDO'],
                'TRANGTHAI' => 'CHO_DUYET',
                'NGAYGUI' => $now,
            ]);
            DB::table('lichsu_congviec')->insert([
                'MACONGVIEC' => $taskId,
                'NGUOITHUCHIEN' => $userId,
                'LOAISUKIEN' => 'GUI_YEU_CAU_TRA',
                'NOIDUNG' => $data['LYDO'],
                'NGAYTAO' => $now,
            ]);
            $this->notifyAdmins('YEU_CAU_TRA_VIEC', 'Có yêu cầu trả công việc', 'Moderator đang xin trả một công việc. Admin cần xem xét trước khi giải phóng.', route('admin.task-returns'));
        });

        return back()->with('status', 'Đã gửi yêu cầu; công việc vẫn gắn với bạn cho đến khi Admin quyết định.');
    }

    public function decide(Request $request, int $requestId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'decision' => ['required', 'in:CHAP_NHAN,TU_CHOI'],
            'GHICHUXULY' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($requestId, $request, $data): void {
            $returnRequest = DB::table('yeucautracongviec')->where('MAYEUCAU', $requestId)->lockForUpdate()->first();
            abort_if(! $returnRequest, 404);
            abort_unless($returnRequest->TRANGTHAI === 'CHO_DUYET', 409);
            $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $returnRequest->MACONGVIEC)->lockForUpdate()->first();
            abort_if(! $task, 404);
            abort_unless($task->TRANGTHAI === 'DANG_XU_LY' && (int) $task->NGUOIXULY === (int) $returnRequest->NGUOIGUI, 409);
            $now = now();
            DB::table('yeucautracongviec')->where('MAYEUCAU', $requestId)->update([
                'NGUOIDUYET' => $request->user()->MANGUOIDUNG,
                'TRANGTHAI' => $data['decision'],
                'NGAYXULY' => $now,
                'GHICHUXULY' => $data['GHICHUXULY'] ?? null,
            ]);

            if ($data['decision'] === 'CHAP_NHAN') {
                DB::table('congvieckiemduyet')->where('MACONGVIEC', $task->MACONGVIEC)->update([
                    'NGUOIXULY' => null,
                    'TRANGTHAI' => 'TRONG_HANG_DOI',
                    'NGAYNHAN' => null,
                    'NGAYCAPNHAT' => $now,
                ]);
            }

            DB::table('lichsu_congviec')->insert([
                'MACONGVIEC' => $task->MACONGVIEC,
                'NGUOITHUCHIEN' => $request->user()->MANGUOIDUNG,
                'LOAISUKIEN' => 'ADMIN_'.$data['decision'],
                'NOIDUNG' => $data['GHICHUXULY'] ?? 'Admin xử lý yêu cầu trả công việc.',
                'NGAYTAO' => $now,
            ]);
            DB::table('thongbao')->insert([
                'MANGUOIDUNG' => $returnRequest->NGUOIGUI,
                'LOAITHONGBAO' => 'YEU_CAU_TRA_VIEC',
                'TIEUDE' => $data['decision'] === 'CHAP_NHAN' ? 'Đã chấp thuận trả công việc' : 'Yêu cầu trả công việc bị từ chối',
                'NOIDUNG' => $data['GHICHUXULY'] ?? 'Admin đã xử lý yêu cầu trả công việc của bạn.',
                'DUONGDAN' => route('moderation.recipes'),
                'DADOC' => false,
                'NGAYTAO' => $now,
            ]);
        });

        return back()->with('status', 'Đã lưu quyết định của Admin.');
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin'), 403);
    }

    private function notifyAdmins(string $type, string $title, string $message, string $url): void
    {
        $adminIds = DB::table('nguoidung_vaitro')->join('vaitro', 'vaitro.MAVAITRO', '=', 'nguoidung_vaitro.MAVAITRO')
            ->where('vaitro.TENVAITRO', 'admin')->where('nguoidung_vaitro.TRANGTHAI', 'ACTIVE')->pluck('nguoidung_vaitro.MANGUOIDUNG');
        foreach ($adminIds as $adminId) {
            DB::table('thongbao')->insert([
                'MANGUOIDUNG' => $adminId, 'LOAITHONGBAO' => $type, 'TIEUDE' => $title,
                'NOIDUNG' => $message, 'DUONGDAN' => $url, 'DADOC' => false, 'NGAYTAO' => now(),
            ]);
        }
    }
}

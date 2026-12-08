<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminTaskController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);
        $status = $request->query('status', 'active');
        abort_unless(in_array($status, ['active', 'all'], true), 422);

        $tasks = DB::table('congvieckiemduyet as task')
            ->leftJoin('nguoidung as assigned', 'assigned.MANGUOIDUNG', '=', 'task.NGUOIXULY')
            ->leftJoin('phienban_congthuc as version', 'version.MAPHIENBAN', '=', 'task.MAPHIENBAN')
            ->leftJoin('baocaovipham as report', 'report.MABAOCAO', '=', 'task.MABAOCAO')
            ->leftJoin('khangnghi as appeal', 'appeal.MAKHANGNGHI', '=', 'task.MAKHANGNGHI')
            ->when($status === 'active', fn ($query) => $query->whereIn('task.TRANGTHAI', ['TRONG_HANG_DOI', 'DANG_XU_LY']))
            ->orderByRaw("CASE task.TRANGTHAI WHEN 'DANG_XU_LY' THEN 0 WHEN 'TRONG_HANG_DOI' THEN 1 ELSE 2 END")
            ->orderBy('task.HANXULY')
            ->select([
                'task.*', 'assigned.HOTEN as NGUOIXULY_TEN', 'assigned.EMAIL as NGUOIXULY_EMAIL', 'version.TENCONGTHUC',
                'report.LYDO as LYDO_BAOCAO', 'report.MOTA as MOTA_BAOCAO',
                'appeal.LYDO as LYDO_KHANGNGHI',
            ])->paginate(20)->withQueryString();

        $taskIds = $tasks->getCollection()->pluck('MACONGVIEC');
        $history = DB::table('lichsu_congviec as log')
            ->leftJoin('nguoidung as actor', 'actor.MANGUOIDUNG', '=', 'log.NGUOITHUCHIEN')
            ->whereIn('log.MACONGVIEC', $taskIds)->orderByDesc('log.NGAYTAO')
            ->get(['log.MACONGVIEC', 'log.LOAISUKIEN', 'log.NOIDUNG', 'log.NGAYTAO', 'actor.HOTEN'])
            ->groupBy('MACONGVIEC');
        $moderators = DB::table('nguoidung_vaitro as assignment')
            ->join('nguoidung as user', 'user.MANGUOIDUNG', '=', 'assignment.MANGUOIDUNG')
            ->join('vaitro as role', 'role.MAVAITRO', '=', 'assignment.MAVAITRO')
            ->where('assignment.TRANGTHAI', 'ACTIVE')->where('user.TRANGTHAI', 'active')
            ->whereIn('role.TENVAITRO', ['moderator', 'admin'])
            ->select('user.MANGUOIDUNG', 'user.HOTEN', 'user.EMAIL')->selectRaw('MAX(role.TENVAITRO) as TENVAITRO')
            ->groupBy('user.MANGUOIDUNG', 'user.HOTEN', 'user.EMAIL')->orderBy('user.HOTEN')->get();

        $queueCount = DB::table('congvieckiemduyet')->where('TRANGTHAI', 'TRONG_HANG_DOI')->count();
        $processingCount = DB::table('congvieckiemduyet')->where('TRANGTHAI', 'DANG_XU_LY')->count();
        $overdueCount = DB::table('congvieckiemduyet')
            ->whereIn('TRANGTHAI', ['TRONG_HANG_DOI', 'DANG_XU_LY'])
            ->where('HANXULY', '<', now())
            ->count();

        return view('admin.tasks', compact('tasks', 'history', 'moderators', 'status', 'queueCount', 'processingCount', 'overdueCount'));
    }

    public function assign(Request $request, int $taskId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['MANGUOIDUNG' => ['nullable', 'integer', 'exists:nguoidung,MANGUOIDUNG']]);
        $targetId = isset($data['MANGUOIDUNG']) ? (int) $data['MANGUOIDUNG'] : null;
        $adminId = (int) $request->user()->MANGUOIDUNG;
        $result = DB::transaction(function () use ($taskId, $targetId, $adminId): string {
            if ($targetId !== null) {
                DB::table('nguoidung')->where('MANGUOIDUNG', $targetId)->lockForUpdate()->first();
            }
            $task = DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->lockForUpdate()->first();
            abort_if(! $task, 404);
            abort_unless(in_array($task->TRANGTHAI, ['TRONG_HANG_DOI', 'DANG_XU_LY'], true), 409, 'Chỉ điều phối công việc chưa hoàn tất.');
            if ($task->HANXULY <= now()->toDateTimeString()) {
                return 'expired';
            }
            if ($targetId !== null) {
                $eligible = DB::table('nguoidung_vaitro as assignment')
                    ->join('vaitro as role', 'role.MAVAITRO', '=', 'assignment.MAVAITRO')
                    ->join('nguoidung as user', 'user.MANGUOIDUNG', '=', 'assignment.MANGUOIDUNG')
                    ->where('assignment.MANGUOIDUNG', $targetId)->where('assignment.TRANGTHAI', 'ACTIVE')
                    ->where('user.TRANGTHAI', 'active')->whereIn('role.TENVAITRO', ['moderator', 'admin'])->exists();
                if (! $eligible) {
                    return 'ineligible';
                }
                if ($task->LOAICONGVIEC === 'KHANGNGHI') {
                    $originalReviewer = DB::table('quyetdinhkiemduyet as decision')
                        ->join('khangnghi as appeal', 'appeal.MAQUYETDINH_GOC', '=', 'decision.MAQUYETDINH')
                        ->where('appeal.MAKHANGNGHI', $task->MAKHANGNGHI)->value('decision.NGUOIXULY');
                    $targetIsAdmin = DB::table('nguoidung_vaitro as assignment')
                        ->join('vaitro as role', 'role.MAVAITRO', '=', 'assignment.MAVAITRO')
                        ->where('assignment.MANGUOIDUNG', $targetId)->where('assignment.TRANGTHAI', 'ACTIVE')
                        ->where('role.TENVAITRO', 'admin')->exists();
                    if ((int) $originalReviewer === $targetId && ! $targetIsAdmin) {
                        return 'same_reviewer';
                    }
                }
                if ((int) ($task->NGUOIXULY ?? 0) !== $targetId) {
                    $active = DB::table('congvieckiemduyet')->where('NGUOIXULY', $targetId)
                        ->where('TRANGTHAI', 'DANG_XU_LY')->count();
                    if ($active >= 5) {
                        return 'limit';
                    }
                }
            }

            $now = now();
            DB::table('congvieckiemduyet')->where('MACONGVIEC', $taskId)->update([
                'NGUOIXULY' => $targetId,
                'TRANGTHAI' => $targetId === null ? 'TRONG_HANG_DOI' : 'DANG_XU_LY',
                'NGAYNHAN' => $targetId === null ? null : $now,
                'NGAYCAPNHAT' => $now,
            ]);
            DB::table('lichsu_congviec')->insert([
                'MACONGVIEC' => $taskId, 'NGUOITHUCHIEN' => $adminId,
                'LOAISUKIEN' => $targetId === null ? 'ADMIN_TRA_VIEC' : 'ADMIN_DIEU_PHOI',
                'NOIDUNG' => $targetId === null ? 'Admin đưa công việc về hàng đợi; hạn ban đầu được giữ nguyên.' : 'Admin phân công công việc cho tài khoản #'.$targetId.'; hạn ban đầu được giữ nguyên.',
                'NGAYTAO' => $now,
            ]);
            if ($task->NGUOIXULY && (int) $task->NGUOIXULY !== (int) $targetId) {
                DB::table('thongbao')->insert([
                    'MANGUOIDUNG' => $task->NGUOIXULY, 'LOAITHONGBAO' => 'DIEU_PHOI_CONG_VIEC',
                    'TIEUDE' => 'Công việc đã được Admin điều phối lại',
                    'NOIDUNG' => 'Admin đã cập nhật người phụ trách công việc.', 'DUONGDAN' => route('admin.tasks.index'),
                    'DADOC' => false, 'NGAYTAO' => $now,
                ]);
            }
            if ($targetId !== null) {
                DB::table('thongbao')->insert([
                    'MANGUOIDUNG' => $targetId, 'LOAITHONGBAO' => 'DIEU_PHOI_CONG_VIEC',
                    'TIEUDE' => 'Bạn được giao công việc kiểm duyệt',
                    'NOIDUNG' => 'Admin đã giao một công việc cho bạn. Hạn xử lý ban đầu được giữ nguyên.', 'DUONGDAN' => $this->taskUrl($task),
                    'DADOC' => false, 'NGAYTAO' => $now,
                ]);
            }

            return 'assigned';
        });

        return match ($result) {
            'assigned' => back()->with('status', 'Đã cập nhật người phụ trách; hạn xử lý ban đầu không thay đổi.'),
            'ineligible' => back()->withErrors(['task' => 'Chỉ có thể giao việc cho tài khoản Moderator hoặc Admin đang hoạt động.']),
            'same_reviewer' => back()->withErrors(['task' => 'Người xem xét khiếu nại phải khác người xử lý quyết định ban đầu; Admin là ngoại lệ dự phòng.']),
            'limit' => back()->withErrors(['task' => 'Tài khoản được chọn đã có 5 việc đang xử lý.']),
            'expired' => back()->withErrors(['task' => 'Công việc đã quá hạn; tác vụ tự động sẽ đưa lại vào hàng đợi với hạn mới.']),
        };
    }

    private function taskUrl(object $task): string
    {
        return match ($task->LOAICONGVIEC) {
            'CONGTHUC' => route('moderation.recipes'),
            'BAOCAO' => route('moderation.reports'),
            default => route('moderation.appeals'),
        };
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin'), 403);
    }
}

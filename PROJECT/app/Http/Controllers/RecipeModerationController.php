<?php

namespace App\Http\Controllers;

use App\Models\RecipeModerationTask;
use App\Models\RecipeVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RecipeModerationController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureModerator($request);
        $tasks = RecipeModerationTask::query()
            ->with(['version.recipe.author', 'version.category', 'version.ingredients', 'version.steps'])
            ->where('LOAICONGVIEC', 'CONGTHUC')
            ->where(function ($query) use ($request): void {
                $query->where('TRANGTHAI', 'TRONG_HANG_DOI')
                    ->orWhere(function ($mine) use ($request): void {
                        $mine->where('TRANGTHAI', 'DANG_XU_LY')
                            ->where('NGUOIXULY', $request->user()->MANGUOIDUNG);
                    });
            })
            ->orderBy('NGAYVAOHANGDOI')
            ->paginate(10);

        $activeCount = RecipeModerationTask::query()
            ->where('NGUOIXULY', $request->user()->MANGUOIDUNG)
            ->where('TRANGTHAI', 'DANG_XU_LY')
            ->count();

        $queueCount = DB::table('congvieckiemduyet')->where('TRANGTHAI', 'TRONG_HANG_DOI')->count();
        $overdueCount = DB::table('congvieckiemduyet')
            ->whereIn('TRANGTHAI', ['TRONG_HANG_DOI', 'DANG_XU_LY'])
            ->where('HANXULY', '<', now())
            ->count();

        return view('moderation.recipes', compact('tasks', 'activeCount', 'queueCount', 'overdueCount'));
    }

    public function claim(Request $request, int $taskId): RedirectResponse
    {
        $this->ensureModerator($request);
        $userId = (int) $request->user()->MANGUOIDUNG;

        $result = DB::transaction(function () use ($taskId, $userId): string {
            DB::table('nguoidung')->where('MANGUOIDUNG', $userId)->lockForUpdate()->first();
            $task = RecipeModerationTask::query()->lockForUpdate()->findOrFail($taskId);
            if ($task->TRANGTHAI !== 'TRONG_HANG_DOI' || $task->LOAICONGVIEC !== 'CONGTHUC') {
                return 'unavailable';
            }
            if ($task->HANXULY->isPast()) {
                return 'expired';
            }

            $active = RecipeModerationTask::query()
                ->where('NGUOIXULY', $userId)
                ->where('TRANGTHAI', 'DANG_XU_LY')
                ->lockForUpdate()
                ->count();
            if ($active >= 5) {
                return 'limit';
            }

            $task->update(['NGUOIXULY' => $userId, 'TRANGTHAI' => 'DANG_XU_LY', 'NGAYNHAN' => now()]);
            $this->history($task->MACONGVIEC, $userId, 'NHAN_VIEC', 'Moderator tự nhận việc kiểm duyệt công thức.');

            return 'claimed';
        });

        return match ($result) {
            'claimed' => back()->with('status', 'Đã nhận công việc kiểm duyệt.'),
            'limit' => back()->withErrors(['task' => 'Bạn đã đạt giới hạn 5 công việc đang xử lý.']),
            'expired' => back()->withErrors(['task' => 'Công việc đã quá hạn và cần được đưa lại vào hàng đợi.']),
            default => back()->withErrors(['task' => 'Công việc vừa được người khác nhận hoặc không còn khả dụng.']),
        };
    }

    public function decide(Request $request, int $taskId): RedirectResponse
    {
        $this->ensureModerator($request);
        $data = $request->validate([
            'decision' => ['required', 'in:APPROVE,REJECT'],
            'reason' => ['nullable', 'required_if:decision,REJECT', 'string', 'max:5000'],
        ]);
        $userId = (int) $request->user()->MANGUOIDUNG;

        $message = DB::transaction(function () use ($taskId, $userId, $data): string {
            $task = RecipeModerationTask::query()->lockForUpdate()->findOrFail($taskId);
            abort_unless($task->TRANGTHAI === 'DANG_XU_LY' && (int) $task->NGUOIXULY === $userId, 403);
            $version = RecipeVersion::query()->lockForUpdate()->findOrFail($task->MAPHIENBAN);
            $recipe = $version->recipe()->lockForUpdate()->firstOrFail();
            $now = now();

            if ($data['decision'] === 'APPROVE') {
                $version->update(['TRANGTHAI' => 'DA_DUYET', 'NGAYQUYETDINH' => $now, 'LYDOTUCHOI' => null]);
                $recipe->update(['MAPHIENBANCONGKHAI' => $version->MAPHIENBAN]);
                $decision = 'DA_DUYET';
                $message = 'Công thức đã được duyệt và trở thành phiên bản đang hiển thị.';
            } else {
                $version->update(['TRANGTHAI' => 'TU_CHOI', 'NGAYQUYETDINH' => $now, 'LYDOTUCHOI' => $data['reason']]);
                $decision = 'TU_CHOI';
                $message = 'Đã từ chối phiên bản gửi duyệt. Bản công khai cũ (nếu có) vẫn được giữ nguyên.';
            }

            DB::table('quyetdinhkiemduyet')->insert([
                'MACONGVIEC' => $task->MACONGVIEC,
                'NGUOIXULY' => $userId,
                'KETLUAN' => $decision,
                'LYDO' => $data['reason'] ?? null,
                'NGAYQUYETDINH' => $now,
            ]);
            $task->update(['TRANGTHAI' => 'HOAN_THANH', 'NGAYHOANTHANH' => $now]);
            $this->history($task->MACONGVIEC, $userId, $decision, $data['reason'] ?? $message);

            DB::table('thongbao')->insert([
                'MANGUOIDUNG' => $version->NGUOISUADOI,
                'LOAITHONGBAO' => 'KIEM_DUYET',
                'TIEUDE' => $decision === 'DA_DUYET' ? 'Công thức đã được duyệt' : 'Công thức cần chỉnh sửa',
                'NOIDUNG' => $message.(($data['reason'] ?? null) ? ' Lý do: '.$data['reason'] : ''),
                'DUONGDAN' => route('home'),
                'DADOC' => false,
                'NGAYTAO' => $now,
            ]);

            return $message;
        });

        return redirect()->route('moderation.recipes')->with('status', $message);
    }

    private function ensureModerator(Request $request): void
    {
        abort_unless($request->user()->hasRole('moderator') || $request->user()->hasRole('admin'), 403);
    }

    private function history(int $taskId, ?int $userId, string $event, string $description): void
    {
        DB::table('lichsu_congviec')->insert([
            'MACONGVIEC' => $taskId,
            'NGUOITHUCHIEN' => $userId,
            'LOAISUKIEN' => $event,
            'NOIDUNG' => $description,
            'NGAYTAO' => now(),
        ]);
    }
}

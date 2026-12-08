<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeReportController extends Controller
{
    public function store(Request $request, Recipe $recipe): RedirectResponse
    {
        $this->ensureMember($request);
        abort_unless($recipe->publicVersion()->where('TRANGTHAI', 'DA_DUYET')->exists(), 404);
        abort_if((int) $recipe->MANGUOIDUNG === (int) $request->user()->MANGUOIDUNG, 403, 'Bạn không thể báo cáo công thức của chính mình.');
        abort_if(DB::table('baocaovipham')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('TRANGTHAI', 'AN_NOI_DUNG')->exists(), 404);
        $data = $request->validate([
            'LYDO' => ['required', 'string', 'max:150'],
            'MOTA' => ['nullable', 'string', 'max:5000'],
        ]);
        $this->createReport($request, $data, ['MACONGTHUC' => $recipe->MACONGTHUC]);

        return back()->with('status', 'Báo cáo đã được gửi. Nội dung sẽ được đội ngũ kiểm duyệt xem xét.');
    }

    public function storeComment(Request $request, int $commentId): RedirectResponse
    {
        $this->ensureMember($request);
        $comment = DB::table('binhluan as comment')
            ->join('congthuc as recipe', 'recipe.MACONGTHUC', '=', 'comment.MACONGTHUC')
            ->where('comment.MABINHLUAN', $commentId)
            ->where('comment.MANGUOIDUNG', '<>', $request->user()->MANGUOIDUNG)
            ->whereExists(function ($query): void {
                $query->selectRaw('1')->from('phienban_congthuc as version')
                    ->whereColumn('version.MAPHIENBAN', 'recipe.MAPHIENBANCONGKHAI')
                    ->where('version.TRANGTHAI', 'DA_DUYET');
            })
            ->whereNotExists(function ($query) use ($commentId): void {
                $query->selectRaw('1')->from('baocaovipham as hidden')
                    ->where('hidden.MABINHLUAN', $commentId)
                    ->where('hidden.TRANGTHAI', 'AN_NOI_DUNG');
            })
            ->select('comment.MABINHLUAN')
            ->first();
        abort_if(! $comment, 404);
        $data = $request->validate([
            'LYDO' => ['required', 'string', 'max:150'],
            'MOTA' => ['nullable', 'string', 'max:5000'],
        ]);
        $this->createReport($request, $data, ['MABINHLUAN' => $commentId]);

        return back()->with('status', 'Báo cáo bình luận đã được gửi. Nội dung sẽ được đội ngũ kiểm duyệt xem xét.');
    }

    private function createReport(Request $request, array $data, array $target): void
    {
        DB::transaction(function () use ($request, $data, $target): void {
            $now = now();
            $reportId = DB::table('baocaovipham')->insertGetId($target + [
                'NGUOIBAOCAO' => $request->user()->MANGUOIDUNG,
                'LYDO' => $data['LYDO'], 'MOTA' => $data['MOTA'] ?? null, 'TRANGTHAI' => 'MOI',
                'NGAYTAO' => $now, 'NGAYCAPNHAT' => $now,
            ], 'MABAOCAO');
            $taskId = DB::table('congvieckiemduyet')->insertGetId([
                'LOAICONGVIEC' => 'BAOCAO', 'MABAOCAO' => $reportId, 'TRANGTHAI' => 'TRONG_HANG_DOI',
                'NGAYVAOHANGDOI' => $now, 'HANXULY' => $now->copy()->addHours(48),
                'NGAYTAO' => $now, 'NGAYCAPNHAT' => $now,
            ], 'MACONGVIEC');
            DB::table('lichsu_congviec')->insert([
                'MACONGVIEC' => $taskId, 'NGUOITHUCHIEN' => $request->user()->MANGUOIDUNG,
                'LOAISUKIEN' => 'TAO_BAO_CAO', 'NOIDUNG' => 'Báo cáo vi phạm đã được gửi.', 'NGAYTAO' => $now,
            ]);
        });
    }

    private function ensureMember(Request $request): void
    {
        abort_unless($request->user()->hasRole('member') || $request->user()->hasRole('admin'), 403);
    }
}

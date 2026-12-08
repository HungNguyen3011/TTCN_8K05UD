<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppealController extends Controller
{
    public function create(Request $request, int $decisionId): View
    {
        $decision = $this->decision($decisionId);
        abort_unless($this->claimantId($decision) === (int) $request->user()->MANGUOIDUNG, 403);
        abort_if(DB::table('khangnghi')->where('MAQUYETDINH_GOC', $decisionId)->exists(), 409, 'Quyết định này đã có kháng nghị.');

        return view('appeals.create', compact('decision'));
    }

    public function store(Request $request, int $decisionId): RedirectResponse
    {
        $decision = $this->decision($decisionId);
        abort_unless($this->claimantId($decision) === (int) $request->user()->MANGUOIDUNG, 403);
        abort_if(DB::table('khangnghi')->where('MAQUYETDINH_GOC', $decisionId)->exists(), 409, 'Quyết định này đã có kháng nghị.');
        $data = $request->validate(['LYDO' => ['required', 'string', 'min:10', 'max:5000']]);

        DB::transaction(function () use ($decisionId, $request, $data): void {
            $now = now();
            $appealId = DB::table('khangnghi')->insertGetId([
                'MAQUYETDINH_GOC' => $decisionId,
                'MANGUOIDUNG' => $request->user()->MANGUOIDUNG,
                'LYDO' => $data['LYDO'],
                'TRANGTHAIHOSO' => 'DANG_XULY',
                'NGAYTAO' => $now,
            ], 'MAKHANGNGHI');
            $taskId = DB::table('congvieckiemduyet')->insertGetId([
                'LOAICONGVIEC' => 'KHANGNGHI',
                'MAKHANGNGHI' => $appealId,
                'TRANGTHAI' => 'TRONG_HANG_DOI',
                'NGAYVAOHANGDOI' => $now,
                'HANXULY' => $now->copy()->addHours(48),
                'NGAYTAO' => $now,
                'NGAYCAPNHAT' => $now,
            ], 'MACONGVIEC');
            DB::table('lichsu_congviec')->insert([
                'MACONGVIEC' => $taskId,
                'NGUOITHUCHIEN' => $request->user()->MANGUOIDUNG,
                'LOAISUKIEN' => 'TAO_KHANG_NGHI',
                'NOIDUNG' => 'Member gửi kháng nghị một lần cho quyết định kiểm duyệt.',
                'NGAYTAO' => $now,
            ]);
        });

        return redirect()->route('home')->with('status', 'Khiếu nại đã được gửi và đang chờ xem xét.');
    }

    public function responseForm(Request $request, int $appealId): View
    {
        $appeal = DB::table('khangnghi')->where('MAKHANGNGHI', $appealId)->first();
        abort_if(! $appeal, 404);
        abort_unless((int) $appeal->MANGUOIDUNG === (int) $request->user()->MANGUOIDUNG, 403);
        $review = DB::table('xemxetkhangnghi')->where('MAKHANGNGHI', $appealId)->first();
        abort_if(! $review, 404);
        $reply = DB::table('phanhoikhangnghi')->where('MAKHANGNGHI', $appealId)->first();
        abort_if(! $reply, 404);

        return view('appeals.response', compact('appeal', 'review', 'reply'));
    }

    public function respond(Request $request, int $appealId): RedirectResponse
    {
        $appeal = DB::table('khangnghi')->where('MAKHANGNGHI', $appealId)->first();
        abort_if(! $appeal, 404);
        abort_unless((int) $appeal->MANGUOIDUNG === (int) $request->user()->MANGUOIDUNG, 403);
        $data = $request->validate(['response' => ['required', 'in:DONG_Y,KHONG_DONG_Y']]);

        DB::transaction(function () use ($appealId, $data): void {
            $locked = DB::table('khangnghi')->where('MAKHANGNGHI', $appealId)->lockForUpdate()->first();
            $reply = DB::table('phanhoikhangnghi')->where('MAKHANGNGHI', $appealId)->lockForUpdate()->first();
            abort_unless($locked && $reply && $locked->TRANGTHAIHOSO === 'CHO_PHAN_HOI', 409);
            abort_if(now()->greaterThan($reply->HANPHANHOI), 409, 'Đã hết thời hạn phản hồi 3 ngày.');
            $now = now();
            DB::table('phanhoikhangnghi')->where('MAKHANGNGHI', $appealId)->update([
                'TRANGTHAIPHANHOI' => $data['response'],
                'NGAYPHANHOI' => $now,
            ]);
            DB::table('khangnghi')->where('MAKHANGNGHI', $appealId)->update([
                'TRANGTHAIHOSO' => 'DA_DONG',
                'NGAYDONG' => $now,
            ]);
        });

        return back()->with('status', 'Phản hồi đã được ghi nhận. Hồ sơ khiếu nại đã đóng.');
    }

    private function decision(int $decisionId): object
    {
        $decision = DB::table('quyetdinhkiemduyet as decision')
            ->join('congvieckiemduyet as task', 'task.MACONGVIEC', '=', 'decision.MACONGVIEC')
            ->leftJoin('phienban_congthuc as version', 'version.MAPHIENBAN', '=', 'task.MAPHIENBAN')
            ->leftJoin('baocaovipham as report', 'report.MABAOCAO', '=', 'task.MABAOCAO')
            ->leftJoin('congthuc as recipe', 'recipe.MACONGTHUC', '=', 'report.MACONGTHUC')
            ->leftJoin('binhluan as comment', 'comment.MABINHLUAN', '=', 'report.MABINHLUAN')
            ->where('decision.MAQUYETDINH', $decisionId)
            ->select([
                'decision.*', 'task.LOAICONGVIEC', 'task.MAPHIENBAN', 'task.MABAOCAO',
                'version.TENCONGTHUC', 'report.NGUOIBAOCAO', 'recipe.MANGUOIDUNG as CHUSOHUUCONGTHUC',
                'comment.MANGUOIDUNG as CHUSOHUUBINHLUAN',
            ])->first();
        abort_if(! $decision, 404);

        return $decision;
    }

    private function claimantId(object $decision): int
    {
        if ($decision->LOAICONGVIEC === 'CONGTHUC' && $decision->KETLUAN === 'TU_CHOI') {
            return (int) DB::table('phienban_congthuc')->where('MAPHIENBAN', $decision->MAPHIENBAN)->value('NGUOISUADOI');
        }
        if ($decision->LOAICONGVIEC === 'BAOCAO') {
            if ($decision->KETLUAN === 'KHONG_VI_PHAM') {
                return (int) $decision->NGUOIBAOCAO;
            }

            return (int) ($decision->CHUSOHUUCONGTHUC ?? $decision->CHUSOHUUBINHLUAN ?? 0);
        }

        return 0;
    }
}

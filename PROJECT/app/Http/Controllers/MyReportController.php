<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MyReportController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->MANGUOIDUNG;
        $reports = DB::table('baocaovipham as report')
            ->leftJoin('congthuc as recipe', 'recipe.MACONGTHUC', '=', 'report.MACONGTHUC')
            ->leftJoin('phienban_congthuc as version', 'version.MAPHIENBAN', '=', 'recipe.MAPHIENBANCONGKHAI')
            ->leftJoin('binhluan as comment', 'comment.MABINHLUAN', '=', 'report.MABINHLUAN')
            ->leftJoin('congvieckiemduyet as task', 'task.MABAOCAO', '=', 'report.MABAOCAO')
            ->leftJoin('quyetdinhkiemduyet as decision', 'decision.MACONGVIEC', '=', 'task.MACONGVIEC')
            ->leftJoin('khangnghi as appeal', 'appeal.MAQUYETDINH_GOC', '=', 'decision.MAQUYETDINH')
            ->where(function ($query) use ($userId): void {
                $query->where('report.NGUOIBAOCAO', $userId)
                    ->orWhere('recipe.MANGUOIDUNG', $userId)
                    ->orWhere('comment.MANGUOIDUNG', $userId);
            })
            ->orderByDesc('report.NGAYTAO')
            ->select([
                'report.MABAOCAO', 'report.MACONGTHUC', 'report.MABINHLUAN', 'report.LYDO',
                'report.NGUOIBAOCAO', 'report.TRANGTHAI as TRANGTHAIBAOCAO', 'report.NGAYTAO',
                'decision.MAQUYETDINH', 'decision.KETLUAN', 'task.LOAICONGVIEC',
                'recipe.MANGUOIDUNG as CHUSOHUUCONGTHUC', 'comment.MANGUOIDUNG as CHUSOHUUBINHLUAN',
                'appeal.MAKHANGNGHI', 'appeal.TRANGTHAIHOSO', 'version.TENCONGTHUC',
            ])->paginate(15);

        $reports->getCollection()->transform(function (object $report) use ($userId): object {
            $ownerId = (int) ($report->CHUSOHUUCONGTHUC ?? $report->CHUSOHUUBINHLUAN ?? 0);
            $isSelfReport = $ownerId > 0 && $ownerId === (int) $report->NGUOIBAOCAO;
            $report->CAN_KHANGNGHI = ! $isSelfReport
                && $report->LOAICONGVIEC === 'BAOCAO'
                && (($report->KETLUAN === 'KHONG_VI_PHAM' && (int) $report->NGUOIBAOCAO === $userId)
                    || ($report->KETLUAN === 'AN_NOI_DUNG' && $ownerId === $userId))
                && ! $report->MAKHANGNGHI;

            return $report;
        });

        return view('reports.mine', compact('reports'));
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function markAllRead(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->MANGUOIDUNG;
        $updated = DB::table('thongbao')->where('MANGUOIDUNG', $userId)->where('DADOC', false)
            ->update(['DADOC' => true, 'NGAYDOC' => now()]);

        return response()->json(['ok' => true, 'updated' => $updated]);
    }
}

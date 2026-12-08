<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeWithdrawalController extends Controller
{
    public function destroy(Request $request, Recipe $recipe): RedirectResponse
    {
        abort_unless((int) $recipe->MANGUOIDUNG === (int) $request->user()->MANGUOIDUNG, 403);
        $userId = (int) $request->user()->MANGUOIDUNG;

        DB::transaction(function () use ($recipe, $userId): void {
            $locked = Recipe::query()->lockForUpdate()->findOrFail($recipe->MACONGTHUC);
            abort_if(! $locked->MAPHIENBANCONGKHAI, 409, 'Công thức này hiện không có bản công khai.');
            $publicVersionId = (int) $locked->MAPHIENBANCONGKHAI;
            $now = now();
            $locked->update(['MAPHIENBANCONGKHAI' => null]);

            $taskId = DB::table('congvieckiemduyet')->where('MAPHIENBAN', $publicVersionId)
                ->where('LOAICONGVIEC', 'CONGTHUC')->value('MACONGVIEC');
            if ($taskId) {
                DB::table('lichsu_congviec')->insert([
                    'MACONGVIEC' => $taskId, 'NGUOITHUCHIEN' => $userId,
                    'LOAISUKIEN' => 'THU_HOI_CONG_THUC',
                    'NOIDUNG' => 'Tác giả gỡ phiên bản khỏi danh sách công khai. Nội dung và lịch sử được lưu giữ.',
                    'NGAYTAO' => $now,
                ]);
            }
        });

        return redirect()->route('recipes.mine')->with('status', 'Đã ẩn công thức khỏi trang công khai. Nội dung và lịch sử chỉnh sửa vẫn được lưu.');
    }
}

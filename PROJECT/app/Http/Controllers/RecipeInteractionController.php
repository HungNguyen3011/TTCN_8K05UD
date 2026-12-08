<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeInteractionController extends Controller
{
    public function favorite(Request $request, Recipe $recipe): RedirectResponse
    {
        $this->ensureMember($request);
        $this->ensurePublished($recipe);
        $userId = (int) $request->user()->MANGUOIDUNG;
        $favorite = DB::table('yeuthich')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('MANGUOIDUNG', $userId)->first();

        if ($favorite) {
            DB::table('yeuthich')->where('MAYEUTHICH', $favorite->MAYEUTHICH)->delete();
            $message = 'Đã bỏ lưu công thức.';
        } else {
            DB::table('yeuthich')->insert([
                'MACONGTHUC' => $recipe->MACONGTHUC,
                'MANGUOIDUNG' => $userId,
                'NGAYTAO' => now(),
            ]);
            $message = 'Đã lưu công thức.';
        }

        return back()->with('status', $message);
    }

    public function comment(Request $request, Recipe $recipe): RedirectResponse
    {
        $this->ensureMember($request);
        $this->ensurePublished($recipe);
        $data = $request->validate(['NOIDUNG' => ['required', 'string', 'min:2', 'max:5000']]);
        DB::table('binhluan')->insert([
            'MACONGTHUC' => $recipe->MACONGTHUC,
            'MANGUOIDUNG' => $request->user()->MANGUOIDUNG,
            'NOIDUNG' => trim($data['NOIDUNG']),
            'NGAYTAO' => now(),
        ]);

        return back()->with('status', 'Bình luận đã được gửi.');
    }

    public function rate(Request $request, Recipe $recipe): RedirectResponse
    {
        $this->ensureMember($request);
        $this->ensurePublished($recipe);
        $data = $request->validate(['SODIEM' => ['required', 'integer', 'between:1,5']]);
        $keys = ['MACONGTHUC' => $recipe->MACONGTHUC, 'MANGUOIDUNG' => $request->user()->MANGUOIDUNG];
        $existing = DB::table('danhgia')->where($keys)->first();

        if ($existing) {
            DB::table('danhgia')->where('MADANHGIA', $existing->MADANHGIA)->update([
                'SODIEM' => $data['SODIEM'],
                'NGAYCAPNHAT' => now(),
            ]);
        } else {
            DB::table('danhgia')->insert($keys + [
                'SODIEM' => $data['SODIEM'],
                'NGAYTAO' => now(),
                'NGAYCAPNHAT' => now(),
            ]);
        }

        return back()->with('status', 'Đánh giá đã được gửi.');
    }

    private function ensureMember(Request $request): void
    {
        abort_unless($request->user()->hasRole('member') || $request->user()->hasRole('admin'), 403);
    }

    private function ensurePublished(Recipe $recipe): void
    {
        abort_unless($recipe->publicVersion()->where('TRANGTHAI', 'DA_DUYET')->exists(), 404);
        abort_if(DB::table('baocaovipham')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('TRANGTHAI', 'AN_NOI_DUNG')->exists(), 404);
    }
}

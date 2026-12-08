<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->MANGUOIDUNG;
        $recipes = Recipe::query()
            ->with('publicVersion.category')
            ->whereIn('MACONGTHUC', DB::table('yeuthich')->select('MACONGTHUC')->where('MANGUOIDUNG', $userId))
            ->whereHas('publicVersion', fn ($query) => $query->where('TRANGTHAI', 'DA_DUYET'))
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('baocaovipham as hidden_report')
                    ->whereColumn('hidden_report.MACONGTHUC', 'congthuc.MACONGTHUC')
                    ->where('hidden_report.TRANGTHAI', 'AN_NOI_DUNG');
            })
            ->orderByDesc('NGAYTAO')->paginate(9);

        foreach ($recipes as $recipe) {
            $version = $recipe->publicVersion;
            $recipe->setRelation('category', $version?->category);
            foreach (['TENCONGTHUC', 'MOTA', 'THOIGIANAU', 'DOKHO', 'HINHANH'] as $attribute) {
                $recipe->setAttribute($attribute, $version?->{$attribute});
            }
        }

        return view('favorites.index', compact('recipes'));
    }
}

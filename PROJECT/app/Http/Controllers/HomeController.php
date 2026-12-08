<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Recipe;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'integer', 'min:1', 'exists:danhmuc,MADANHMUC'],
            'max_time' => ['nullable', 'integer', 'min:1'],
            'difficulty' => ['nullable', 'string', 'max:20'],
            'all' => ['sometimes', 'boolean'],
        ]);

        $showAll = (bool) ($filters['all'] ?? false);
        $hasFilters = (bool) (($filters['q'] ?? '') || ($filters['category'] ?? '') || ($filters['max_time'] ?? '') || ($filters['difficulty'] ?? ''));

        $recipes = Recipe::query()
            ->with(['publicVersion.category', 'author'])
            ->whereHas('publicVersion', fn ($query) => $query->where('TRANGTHAI', 'DA_DUYET'))
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')->from('baocaovipham as hidden_report')
                    ->whereColumn('hidden_report.MACONGTHUC', 'congthuc.MACONGTHUC')
                    ->where('hidden_report.TRANGTHAI', 'AN_NOI_DUNG');
            })
            ->when($filters['q'] ?? null, function ($query, string $term): void {
                $query->where(function ($search) use ($term): void {
                    $search->whereHas('publicVersion', fn ($versionQuery) => $versionQuery->where('TENCONGTHUC', 'like', '%'.$term.'%'))
                        ->orWhereHas('publicVersion.ingredients', fn ($ingredientQuery) => $ingredientQuery->where('TENNGUYENLIEU', 'like', '%'.$term.'%'));
                });
            })
            ->when($filters['category'] ?? null, function ($query, int $categoryId): void {
                $query->whereHas('publicVersion', fn ($versionQuery) => $versionQuery->where('MADANHMUC', $categoryId));
            })
            ->when($filters['max_time'] ?? null, function ($query, int $minutes): void {
                $query->whereHas('publicVersion', fn ($versionQuery) => $versionQuery->where('THOIGIANAU', '<=', $minutes));
            })
            ->when($filters['difficulty'] ?? null, function ($query, string $difficulty): void {
                $query->whereHas('publicVersion', fn ($versionQuery) => $versionQuery->where('DOKHO', $difficulty));
            })
            ->orderByDesc('NGAYTAO')
            ->paginate($showAll || $hasFilters ? 9 : 12)
            ->withQueryString();

        foreach ($recipes as $recipe) {
            $version = $recipe->publicVersion;
            $recipe->setRelation('category', $version?->category);
            foreach (['TENCONGTHUC', 'MOTA', 'THOIGIANAU', 'DOKHO', 'HINHANH'] as $attribute) {
                $recipe->setAttribute($attribute, $version?->{$attribute});
            }
        }

        $recipeIds = $recipes->getCollection()->pluck('MACONGTHUC');
        $savedCounts = DB::table('yeuthich')->whereIn('MACONGTHUC', $recipeIds)
            ->select('MACONGTHUC')->selectRaw('COUNT(*) as TOTAL')->groupBy('MACONGTHUC')->pluck('TOTAL', 'MACONGTHUC');
        $ratings = DB::table('danhgia')->whereIn('MACONGTHUC', $recipeIds)
            ->select('MACONGTHUC')->selectRaw('AVG(SODIEM) as AVERAGE, COUNT(*) as TOTAL')->groupBy('MACONGTHUC')->get()->keyBy('MACONGTHUC');
        $favoriteIds = auth()->check()
            ? DB::table('yeuthich')->where('MANGUOIDUNG', auth()->user()->MANGUOIDUNG)->whereIn('MACONGTHUC', $recipeIds)->pluck('MACONGTHUC')->all()
            : [];
        foreach ($recipes as $recipe) {
            $recipe->setAttribute('LUOTLUU', (int) $savedCounts->get($recipe->MACONGTHUC, 0));
            $rating = $ratings->get($recipe->MACONGTHUC);
            $recipe->setAttribute('DIEMTRUNGBINH', (float) ($rating->AVERAGE ?? 0));
            $recipe->setAttribute('LUOTDANHGIA', (int) ($rating->TOTAL ?? 0));
            $recipe->setAttribute('DADANHDAU', in_array($recipe->MACONGTHUC, $favoriteIds));
        }

        $categories = Category::query()->orderBy('TENDANHMUC')->get(['MADANHMUC', 'TENDANHMUC', 'MOTA']);

        return view('welcome', compact('recipes', 'categories', 'filters', 'showAll', 'hasFilters'));
    }
}

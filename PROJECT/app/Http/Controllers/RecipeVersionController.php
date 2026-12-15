<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeVersion;
use App\Models\RecipeVersionIngredient;
use App\Models\RecipeVersionStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class RecipeVersionController extends Controller
{
    public function show(Recipe $recipe): View
    {
        $recipe->load(['author', 'publicVersion.category', 'publicVersion.ingredients', 'publicVersion.steps']);
        abort_unless($recipe->publicVersion?->TRANGTHAI === 'DA_DUYET', 404);
        abort_unless(! DB::table('baocaovipham')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('TRANGTHAI', 'AN_NOI_DUNG')->exists(), 404);

        $version = $recipe->publicVersion;
        $averageRating = DB::table('danhgia')->where('MACONGTHUC', $recipe->MACONGTHUC)->avg('SODIEM');
        $ratingCount = DB::table('danhgia')->where('MACONGTHUC', $recipe->MACONGTHUC)->count();
        $comments = DB::table('binhluan')->join('nguoidung', 'nguoidung.MANGUOIDUNG', '=', 'binhluan.MANGUOIDUNG')
            ->where('binhluan.MACONGTHUC', $recipe->MACONGTHUC)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('baocaovipham as hidden_comment')
                    ->whereColumn('hidden_comment.MABINHLUAN', 'binhluan.MABINHLUAN')
                    ->where('hidden_comment.TRANGTHAI', 'AN_NOI_DUNG');
            })
            ->orderByDesc('binhluan.NGAYTAO')
            ->get(['binhluan.*', 'nguoidung.HOTEN', 'nguoidung.ANHDAIDIEN']);
        $userRating = auth()->check()
            ? DB::table('danhgia')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('MANGUOIDUNG', auth()->id())->value('SODIEM')
            : null;
        $isFavorite = auth()->check()
            && DB::table('yeuthich')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('MANGUOIDUNG', auth()->id())->exists();

        return view('recipes.show', compact('recipe', 'version', 'comments', 'averageRating', 'ratingCount', 'userRating', 'isFavorite'));
    }

    public function edit(Request $request, Recipe $recipe): View|RedirectResponse
    {
        abort_unless((int) $recipe->MANGUOIDUNG === (int) $request->user()->MANGUOIDUNG, 403);
        abort_unless(! DB::table('baocaovipham')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('TRANGTHAI', 'AN_NOI_DUNG')->exists(), 404);

        if ($recipe->versions()->where('TRANGTHAI', 'CHO_DUYET')->exists()) {
            return redirect()->route('recipes.show', $recipe)->withErrors(['recipe' => 'Bạn đang có một phiên bản chờ duyệt. Vui lòng chờ kết quả trước khi gửi bản cập nhật mới.']);
        }

        $version = $recipe->versions()->with(['ingredients', 'steps'])->orderByDesc('SOVERSION')->firstOrFail();
        abort_unless($version->TRANGTHAI === 'TU_CHOI' || ($version->TRANGTHAI === 'DA_DUYET' && (int) $recipe->MAPHIENBANCONGKHAI === (int) $version->MAPHIENBAN), 404);
        $ingredientRows = $version->ingredients->map(fn (RecipeVersionIngredient $item): array => [
            'name' => $item->TENNGUYENLIEU,
            'quantity' => $item->SOLUONG,
            'unit' => $item->DONVI,
            'note' => $item->GHICHU,
        ])->all();
        $stepRows = $version->steps->map(fn (RecipeVersionStep $step): array => [
            'source_id' => $step->MAPHIENBANBUOC,
            'title' => $step->TIEUDE,
            'content' => $step->NOIDUNG,
            'image' => $step->HINHANH,
        ])->all();

        return view('recipes.create', [
            'categories' => Category::query()->orderBy('TENDANHMUC')->get(),
            'recipe' => $recipe,
            'version' => $version,
            'ingredientRows' => $this->padIngredientRows($ingredientRows),
            'stepRows' => $this->padStepRows($stepRows),
        ]);
    }

    public function update(Request $request, Recipe $recipe): RedirectResponse
    {
        abort_unless((int) $recipe->MANGUOIDUNG === (int) $request->user()->MANGUOIDUNG, 403);
        abort_unless(! DB::table('baocaovipham')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('TRANGTHAI', 'AN_NOI_DUNG')->exists(), 404);
        if ($recipe->versions()->where('TRANGTHAI', 'CHO_DUYET')->exists()) {
            return redirect()->route('recipes.show', $recipe)->withErrors(['recipe' => 'Bạn đang có một phiên bản chờ duyệt.']);
        }
        $baseVersion = $recipe->versions()->with('steps')->orderByDesc('SOVERSION')->firstOrFail();
        abort_unless($baseVersion->TRANGTHAI === 'TU_CHOI' || ($baseVersion->TRANGTHAI === 'DA_DUYET' && (int) $recipe->MAPHIENBANCONGKHAI === (int) $baseVersion->MAPHIENBAN), 404);

        $data = $this->validatedInput($request);
        $imagePath = $request->file('HINHANH')?->store('recipes', 'public');
        $image = $imagePath ? 'storage/'.$imagePath : $baseVersion->HINHANH;
        $baseStepImages = $baseVersion->steps->keyBy('MAPHIENBANBUOC');
        $stepImagePaths = [];
        foreach ($data['steps'] as &$step) {
            $storedStepImage = ($step['image'] ?? null)?->store('recipe-steps', 'public');
            if ($storedStepImage) {
                $stepImagePaths[] = $storedStepImage;
                $step['image_path'] = 'storage/'.$storedStepImage;
            } else {
                $existingStep = $baseStepImages->get((int) ($step['source_id'] ?? 0));
                $step['image_path'] = $existingStep?->HINHANH;
            }
        }
        unset($step);

        try {
            DB::transaction(function () use ($data, $request, $recipe, $image): void {
                $lockedRecipe = Recipe::query()->lockForUpdate()->findOrFail($recipe->MACONGTHUC);
                $lastPurgedVersion = DB::table('congvieckiemduyet')
                ->where('MACONGTHUCDAXOA', $lockedRecipe->MACONGTHUC)->max('SOPHIENBANDAXOA');
            $versionNumber = max((int) $lockedRecipe->versions()->max('SOVERSION'), (int) $lastPurgedVersion) + 1;
                $version = $lockedRecipe->versions()->create([
                    'NGUOISUADOI' => $request->user()->MANGUOIDUNG,
                    'SOVERSION' => $versionNumber,
                    'TENCONGTHUC' => $data['TENCONGTHUC'],
                    'MADANHMUC' => $data['MADANHMUC'],
                    'MOTA' => $data['MOTA'] ?? null,
                    'THOIGIANAU' => $data['THOIGIANAU'] ?? null,
                    'DOKHO' => $data['DOKHO'] ?? null,
                    'HINHANH' => $image,
                    'TRANGTHAI' => 'CHO_DUYET',
                    'NGAYGUI' => now(),
                ]);
                $this->saveChildren($version, $data);
                $this->queueVersion($version, (int) $request->user()->MANGUOIDUNG);
            });
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            foreach ($stepImagePaths as $storedStepImage) {
                Storage::disk('public')->delete($storedStepImage);
            }
            throw $exception;
        }

        return redirect()->route('recipes.show', $recipe)->with('status', 'Bản cập nhật đã được gửi và đang chờ duyệt. Công thức hiện tại vẫn được giữ nguyên.');
    }

    private function ensureMember(Request $request): void
    {
        abort_unless($request->user()->hasRole('member') || $request->user()->hasRole('admin'), 403);
    }

    private function validatedInput(Request $request): array
    {
        $ingredients = collect($request->input('ingredients', []))
            ->filter(fn ($row) => trim((string) ($row['name'] ?? '')) !== '')
            ->values()->all();
        $stepFiles = $request->file('steps', []);
        $steps = collect($request->input('steps', []))
            ->map(function ($step, int $index) use ($stepFiles): array {
                $step = is_array($step) ? $step : [];

                return [
                    'source_id' => $step['source_id'] ?? null,
                    'title' => trim((string) ($step['title'] ?? '')),
                    'content' => trim((string) ($step['content'] ?? '')),
                    'image' => $stepFiles[$index]['image'] ?? null,
                ];
            })
            ->filter(fn (array $step) => $step['title'] !== '' || $step['content'] !== '' || $step['image'] !== null)
            ->values()->all();
        $request->merge(['ingredients' => $ingredients, 'steps' => $steps]);

        return $request->validate([
            'TENCONGTHUC' => ['required', 'string', 'max:200'],
            'MADANHMUC' => ['required', 'integer', 'exists:danhmuc,MADANHMUC'],
            'MOTA' => ['nullable', 'string'],
            'THOIGIANAU' => ['nullable', 'integer', 'min:1'],
            'DOKHO' => ['nullable', Rule::in(['Dễ', 'Trung bình', 'Khó'])],
            'HINHANH' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.name' => ['required', 'string', 'max:150'],
            'ingredients.*.quantity' => ['nullable', 'string', 'max:50'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:30'],
            'ingredients.*.note' => ['nullable', 'string', 'max:255'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.source_id' => ['nullable', 'integer', 'min:1'],
            'steps.*.title' => ['required', 'string', 'max:150'],
            'steps.*.content' => ['required', 'string', 'max:5000'],
            'steps.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
    }

    private function saveChildren(RecipeVersion $version, array $data): void
    {
        foreach ($data['ingredients'] as $index => $ingredient) {
            $name = trim($ingredient['name']);
            $shared = Ingredient::query()->firstOrCreate(['TENNGUYENLIEU' => $name]);
            RecipeVersionIngredient::query()->create([
                'MAPHIENBAN' => $version->MAPHIENBAN,
                'MANGUYENLIEU' => $shared->MANGUYENLIEU,
                'TENNGUYENLIEU' => $name,
                'THUTU' => $index + 1,
                'SOLUONG' => ($ingredient['quantity'] ?? null) ?: null,
                'DONVI' => ($ingredient['unit'] ?? null) ?: null,
                'GHICHU' => ($ingredient['note'] ?? null) ?: null,
            ]);
        }

        foreach ($data['steps'] as $index => $step) {
            RecipeVersionStep::query()->create([
                'MAPHIENBAN' => $version->MAPHIENBAN,
                'THUTU' => $index + 1,
                'TIEUDE' => $step['title'],
                'NOIDUNG' => $step['content'],
                'HINHANH' => $step['image_path'] ?? null,
            ]);
        }
    }

    private function queueVersion(RecipeVersion $version, int $userId): void
    {
        $now = now();
        $taskId = DB::table('congvieckiemduyet')->insertGetId([
            'LOAICONGVIEC' => 'CONGTHUC',
            'MAPHIENBAN' => $version->MAPHIENBAN,
            'TRANGTHAI' => 'TRONG_HANG_DOI',
            'NGAYVAOHANGDOI' => $now,
            'HANXULY' => $now->copy()->addHours(24),
            'NGAYTAO' => $now,
            'NGAYCAPNHAT' => $now,
        ], 'MACONGVIEC');
        DB::table('lichsu_congviec')->insert([
            'MACONGVIEC' => $taskId,
            'NGUOITHUCHIEN' => $userId,
            'LOAISUKIEN' => 'TAO_CONG_VIEC',
            'NOIDUNG' => 'Phiên bản công thức được gửi kiểm duyệt.',
            'NGAYTAO' => $now,
        ]);
    }

    private function padIngredientRows(array $rows): array
    {
        while (count($rows) < 1) {
            $rows[] = ['name' => '', 'quantity' => '', 'unit' => '', 'note' => ''];
        }

        return $rows;
    }

    private function padStepRows(array $rows): array
    {
        while (count($rows) < 1) {
            $rows[] = ['title' => '', 'content' => '', 'image' => null];
        }

        return $rows;
    }
}

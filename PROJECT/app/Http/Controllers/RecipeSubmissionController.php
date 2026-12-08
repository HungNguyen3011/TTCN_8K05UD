<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\RecipeVersionIngredient;
use App\Models\RecipeVersionStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class RecipeSubmissionController extends Controller
{
    public function create(): View
    {
        return view('recipes.create', [
            'categories' => Category::query()->orderBy('TENDANHMUC')->get(),
            'ingredientRows' => array_fill(0, 1, ['name' => '', 'quantity' => '', 'unit' => '', 'note' => '']),
            'stepRows' => array_fill(0, 1, ['title' => '', 'content' => '', 'image' => null]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ingredients = collect($request->input('ingredients', []))
            ->filter(fn ($row) => trim((string) ($row['name'] ?? '')) !== '')
            ->values()
            ->all();
        $stepFiles = $request->file('steps', []);
        $steps = collect($request->input('steps', []))
            ->map(function ($step, int $index) use ($stepFiles): array {
                $step = is_array($step) ? $step : [];

                return [
                    'title' => trim((string) ($step['title'] ?? '')),
                    'content' => trim((string) ($step['content'] ?? '')),
                    'image' => $stepFiles[$index]['image'] ?? null,
                ];
            })
            ->filter(fn (array $step) => $step['title'] !== '' || $step['content'] !== '' || $step['image'] !== null)
            ->values()
            ->all();
        $request->merge(['ingredients' => $ingredients, 'steps' => $steps]);

        $data = $request->validate([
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
            'steps.*.title' => ['required', 'string', 'max:150'],
            'steps.*.content' => ['required', 'string', 'max:5000'],
            'steps.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $imagePath = $request->file('HINHANH')?->store('recipes', 'public');
        $stepImagePaths = [];
        foreach ($data['steps'] as &$step) {
            $storedStepImage = ($step['image'] ?? null)?->store('recipe-steps', 'public');
            $step['image_path'] = $storedStepImage ? 'storage/'.$storedStepImage : null;
            if ($storedStepImage) {
                $stepImagePaths[] = $storedStepImage;
            }
        }
        unset($step);

        try {
            DB::transaction(function () use ($data, $request, $imagePath): void {
                $now = now();
                $recipe = Recipe::query()->create(['MANGUOIDUNG' => $request->user()->MANGUOIDUNG]);
                $version = $recipe->versions()->create([
                    'NGUOISUADOI' => $request->user()->MANGUOIDUNG,
                    'SOVERSION' => 1,
                    'TENCONGTHUC' => $data['TENCONGTHUC'],
                    'MADANHMUC' => $data['MADANHMUC'],
                    'MOTA' => $data['MOTA'] ?? null,
                    'THOIGIANAU' => $data['THOIGIANAU'] ?? null,
                    'DOKHO' => $data['DOKHO'] ?? null,
                    'HINHANH' => $imagePath ? 'storage/'.$imagePath : null,
                    'TRANGTHAI' => 'CHO_DUYET',
                    'NGAYGUI' => $now,
                ]);

                foreach ($data['ingredients'] as $index => $ingredient) {
                    $ingredientName = trim($ingredient['name']);
                    $sharedIngredient = Ingredient::query()->firstOrCreate(['TENNGUYENLIEU' => $ingredientName]);
                    RecipeVersionIngredient::query()->create([
                        'MAPHIENBAN' => $version->MAPHIENBAN,
                        'MANGUYENLIEU' => $sharedIngredient->MANGUYENLIEU,
                        'TENNGUYENLIEU' => $ingredientName,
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
                        'HINHANH' => $step['image_path'],
                    ]);
                }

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
                    'NGUOITHUCHIEN' => $request->user()->MANGUOIDUNG,
                    'LOAISUKIEN' => 'TAO_CONG_VIEC',
                    'NOIDUNG' => 'Công thức mới được gửi kiểm duyệt.',
                    'NGAYTAO' => $now,
                ]);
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

        return redirect()->route('home')->with('status', 'Công thức đã được gửi và đang chờ duyệt. Bài viết sẽ xuất hiện sau khi được duyệt.');
    }
}

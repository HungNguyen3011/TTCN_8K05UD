<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);
        $categories = Category::query()->withCount('versions')->orderBy('TENDANHMUC')->paginate(20);

        return view('admin.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'TENDANHMUC' => ['required', 'string', 'max:100', 'unique:danhmuc,TENDANHMUC'],
            'MOTA' => ['nullable', 'string'],
        ]);
        Category::query()->create($data);

        return back()->with('status', 'Đã tạo danh mục.');
    }

    public function update(Request $request, int $categoryId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $category = Category::query()->findOrFail($categoryId);
        $data = $request->validate([
            'TENDANHMUC' => ['required', 'string', 'max:100', Rule::unique('danhmuc', 'TENDANHMUC')->ignore($category->MADANHMUC, 'MADANHMUC')],
            'MOTA' => ['nullable', 'string'],
        ]);
        $category->update($data);

        return back()->with('status', 'Đã cập nhật danh mục.');
    }

    public function destroy(Request $request, int $categoryId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $category = Category::query()->findOrFail($categoryId);
        try {
            $category->delete();
        } catch (QueryException) {
            return back()->withErrors(['category' => 'Danh mục đang được phiên bản công thức sử dụng nên không thể xóa.']);
        }

        return back()->with('status', 'Đã xóa danh mục trống.');
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin'), 403);
    }
}

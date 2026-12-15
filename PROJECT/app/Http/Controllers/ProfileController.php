<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $activeTab = $request->query('tab', 'recipes');
        abort_unless(in_array($activeTab, ['recipes', 'info'], true), 404);

        $status = $request->query('status', 'all');
        abort_unless(in_array($status, ['all', 'DA_DUYET', 'CHO_DUYET', 'TU_CHOI'], true), 404);

        $latestVersions = DB::table('phienban_congthuc')
            ->select('MACONGTHUC', DB::raw('MAX(SOVERSION) as LATEST_VERSION'))
            ->groupBy('MACONGTHUC');
        $savedCounts = DB::table('yeuthich')
            ->select('MACONGTHUC', DB::raw('COUNT(*) as SAVE_COUNT'))
            ->groupBy('MACONGTHUC');
        $baseQuery = DB::table('congthuc as recipe')
            ->leftJoinSub($latestVersions, 'latest', function ($join): void {
                $join->on('latest.MACONGTHUC', '=', 'recipe.MACONGTHUC');
            })
            ->leftJoin('phienban_congthuc as version', function ($join): void {
                $join->on('version.MACONGTHUC', '=', 'recipe.MACONGTHUC')
                    ->on('version.SOVERSION', '=', 'latest.LATEST_VERSION');
            })
            ->leftJoinSub($savedCounts, 'saved', function ($join): void {
                $join->on('saved.MACONGTHUC', '=', 'recipe.MACONGTHUC');
            })
            ->where('recipe.MANGUOIDUNG', $user->MANGUOIDUNG)
            ->whereNotNull('version.MAPHIENBAN');

        $statusCounts = (clone $baseQuery)
            ->select('version.TRANGTHAI')
            ->selectRaw('COUNT(*) as TOTAL')
            ->groupBy('version.TRANGTHAI')
            ->pluck('TOTAL', 'TRANGTHAI');
        $recipeCounts = [
            'all' => (int) $statusCounts->sum(),
            'DA_DUYET' => (int) $statusCounts->get('DA_DUYET', 0),
            'CHO_DUYET' => (int) $statusCounts->get('CHO_DUYET', 0),
            'TU_CHOI' => (int) $statusCounts->get('TU_CHOI', 0),
        ];

        $recipesQuery = clone $baseQuery;
        if ($status !== 'all') {
            $recipesQuery->where('version.TRANGTHAI', $status);
        }
        $recipes = $recipesQuery->orderByDesc('recipe.NGAYTAO')
            ->select([
                'recipe.MACONGTHUC', 'recipe.MAPHIENBANCONGKHAI', 'recipe.NGAYTAO as NGAYTAOCONGTHUC',
                'version.MAPHIENBAN', 'version.SOVERSION', 'version.TENCONGTHUC', 'version.HINHANH',
                'version.TRANGTHAI as TRANGTHAIPHIENBAN', 'version.NGAYGUI', 'version.LYDOTUCHOI',
                DB::raw('COALESCE(saved.SAVE_COUNT, 0) as LUOTLUU'),
            ])->paginate(10)->withQueryString();

        return view('profile.edit', compact('user', 'activeTab', 'status', 'recipes', 'recipeCounts'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'HOTEN' => ['required', 'string', 'max:100'],
            'ANHDAIDIEN' => ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'ANHDAIDIEN.image' => 'Ảnh đại diện phải là tệp JPG, PNG hoặc WebP.',
            'ANHDAIDIEN.mimes' => 'Ảnh đại diện phải là tệp JPG, PNG hoặc WebP.',
            'ANHDAIDIEN.max' => 'Ảnh đại diện không được vượt quá 8 MB.',
            'ANHDAIDIEN.uploaded' => 'Không thể tải ảnh đại diện lên. Vui lòng chọn ảnh JPG, PNG hoặc WebP không quá 8 MB.',
        ]);
        $user = $request->user();
        $oldAvatar = $user->ANHDAIDIEN;
        $newPath = $request->file('ANHDAIDIEN')?->store('avatars', 'public');

        try {
            $user->update([
                'HOTEN' => $data['HOTEN'],
                'ANHDAIDIEN' => $newPath ? 'storage/'.$newPath : $oldAvatar,
            ]);
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }

        if ($newPath && $oldAvatar && str_starts_with($oldAvatar, 'storage/avatars/')) {
            Storage::disk('public')->delete(substr($oldAvatar, strlen('storage/')));
        }

        return redirect()->route('profile.edit', ['tab' => 'info'])->with('status', 'Thông tin hồ sơ đã được cập nhật.');
    }
}

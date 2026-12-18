<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\RecipeVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecipeImageController extends Controller
{
    public function published(Recipe $recipe, ?int $stepId = null): StreamedResponse
    {
        $version = $recipe->publicVersion;
        abort_unless($version?->TRANGTHAI === 'DA_DUYET' && (int) $version->MACONGTHUC === (int) $recipe->MACONGTHUC, 404);
        abort_if(DB::table('baocaovipham')->where('MACONGTHUC', $recipe->MACONGTHUC)->where('TRANGTHAI', 'AN_NOI_DUNG')->exists(), 404);

        return $this->image($version, $stepId);
    }

    public function owned(Request $request, Recipe $recipe, ?int $stepId = null): StreamedResponse
    {
        abort_unless((int) $recipe->MANGUOIDUNG === (int) $request->user()->MANGUOIDUNG, 404);

        return $this->image($recipe->versions()->orderByDesc('SOVERSION')->firstOrFail(), $stepId);
    }

    private function image(RecipeVersion $version, ?int $stepId): StreamedResponse
    {
        $storedPath = $stepId === null ? $version->HINHANH : $version->steps()->findOrFail($stepId)->HINHANH;
        $directory = $stepId === null ? 'recipes' : 'recipe-steps';
        abort_unless(is_string($storedPath)
            && preg_match("~\Astorage/{$directory}/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)\z~i", $storedPath), 404);

        $path = substr($storedPath, strlen('storage/'));
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);
        $mimeType = $disk->mimeType($path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, null, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

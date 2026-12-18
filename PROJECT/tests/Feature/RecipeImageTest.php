<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RecipeImageTest extends TestCase
{
    public function test_public_images_follow_the_published_version_and_owners_can_preview_only_their_latest_version(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');
        DB::unprepared(<<<'SQL'
            CREATE TABLE nguoidung (MANGUOIDUNG INTEGER PRIMARY KEY, TRANGTHAI TEXT);
            CREATE TABLE congthuc (MACONGTHUC INTEGER PRIMARY KEY, MANGUOIDUNG INTEGER, MAPHIENBANCONGKHAI INTEGER);
            CREATE TABLE phienban_congthuc (MAPHIENBAN INTEGER PRIMARY KEY, MACONGTHUC INTEGER, SOVERSION INTEGER, TRANGTHAI TEXT, HINHANH TEXT);
            CREATE TABLE phienban_buoc (MAPHIENBANBUOC INTEGER PRIMARY KEY, MAPHIENBAN INTEGER, THUTU INTEGER, HINHANH TEXT);
            CREATE TABLE baocaovipham (MACONGTHUC INTEGER, TRANGTHAI TEXT);
            INSERT INTO nguoidung VALUES (1, 'active'), (2, 'active');
            INSERT INTO congthuc VALUES (15, 1, 10), (16, 1, NULL);
            INSERT INTO phienban_congthuc VALUES
                (10, 15, 1, 'DA_DUYET', 'storage/recipes/approved.png'),
                (11, 15, 2, 'CHO_DUYET', 'storage/recipes/pending.png'),
                (12, 16, 1, 'CHO_DUYET', 'storage/recipes/pending.png');
            INSERT INTO phienban_buoc VALUES
                (21, 10, 1, 'storage/recipe-steps/approved.png'),
                (22, 11, 1, 'storage/recipe-steps/pending.png');
            SQL);
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aHsQAAAAASUVORK5CYII=');
        $published = $png.'published';
        $pending = $png.'pending';
        foreach (['recipes', 'recipe-steps'] as $folder) {
            Storage::disk('public')->put($folder.'/approved.png', $published);
            Storage::disk('public')->put($folder.'/pending.png', $pending);
        }

        $public = route('recipes.image', 15);
        $owned = route('recipes.owned-image', 15);
        $this->get($public)->assertOk()->assertHeader('Content-Type', 'image/png')->assertStreamedContent($published);
        $this->get(route('recipes.image', [15, 21]))->assertOk()->assertStreamedContent($published);
        $this->get(route('recipes.image', [15, 22]))->assertNotFound();
        $this->get(route('recipes.image', 16))->assertNotFound();
        $this->get($owned)->assertRedirect(route('login'));
        $this->actingAs(User::findOrFail(2))->get($owned)->assertNotFound();
        $this->actingAs(User::findOrFail(1))->get($owned)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertStreamedContent($pending);
        $this->get(route('recipes.owned-image', [15, 22]))->assertOk()->assertStreamedContent($pending);
        $this->get(route('recipes.owned-image', [15, 21]))->assertNotFound();

        DB::table('baocaovipham')->insert(['MACONGTHUC' => 15, 'TRANGTHAI' => 'AN_NOI_DUNG']);
        $this->get($public)->assertNotFound();
        Storage::disk('public')->delete('recipes/pending.png');
        $this->get($owned)->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RecipeModerationDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');
        DB::unprepared(<<<'SQL'
            CREATE TABLE nguoidung (MANGUOIDUNG INTEGER PRIMARY KEY, HOTEN TEXT, TRANGTHAI TEXT);
            CREATE TABLE vaitro (MAVAITRO INTEGER PRIMARY KEY, TENVAITRO TEXT);
            CREATE TABLE nguoidung_vaitro (MANGUOIDUNG INTEGER, MAVAITRO INTEGER, TRANGTHAI TEXT,
                MANGANVAITRO INTEGER, NGUOIGAN INTEGER, NGUOIGO INTEGER, NGAYGAN TEXT, NGAYGO TEXT);
            CREATE TABLE danhmuc (MADANHMUC INTEGER PRIMARY KEY, TENDANHMUC TEXT);
            CREATE TABLE congthuc (MACONGTHUC INTEGER PRIMARY KEY, MANGUOIDUNG INTEGER);
            CREATE TABLE phienban_congthuc (MAPHIENBAN INTEGER PRIMARY KEY, MACONGTHUC INTEGER, NGUOISUADOI INTEGER,
                MADANHMUC INTEGER, TENCONGTHUC TEXT, HINHANH TEXT, MOTA TEXT, DOKHO TEXT, THOIGIANAU INTEGER);
            CREATE TABLE phienban_nguyenlieu (MAPHIENBAN INTEGER, THUTU INTEGER);
            CREATE TABLE phienban_buoc (MAPHIENBANBUOC INTEGER PRIMARY KEY, MAPHIENBAN INTEGER,
                THUTU INTEGER, TIEUDE TEXT, NOIDUNG TEXT, HINHANH TEXT);
            CREATE TABLE congvieckiemduyet (MACONGVIEC INTEGER PRIMARY KEY, MAPHIENBAN INTEGER, LOAICONGVIEC TEXT,
                TRANGTHAI TEXT, NGUOIXULY INTEGER, MAKHANGNGHI INTEGER, NGAYVAOHANGDOI TEXT, HANXULY TEXT, NGAYNHAN TEXT, NGAYCAPNHAT TEXT);
            CREATE TABLE lichsu_congviec (MACONGVIEC INTEGER, NGUOITHUCHIEN INTEGER, LOAISUKIEN TEXT, NOIDUNG TEXT, NGAYTAO TEXT);
            CREATE TABLE thongbao (MANGUOIDUNG INTEGER, DADOC INTEGER, NGAYTAO TEXT);
            CREATE TABLE khangnghi (MAKHANGNGHI INTEGER PRIMARY KEY, MAQUYETDINH_GOC INTEGER);
            CREATE TABLE quyetdinhkiemduyet (MAQUYETDINH INTEGER PRIMARY KEY, NGUOIXULY INTEGER);
            CREATE TABLE yeucautracongviec (MAYEUCAU INTEGER PRIMARY KEY, MACONGVIEC INTEGER, NGUOIGUI INTEGER, TRANGTHAI TEXT);
            INSERT INTO nguoidung VALUES (1, 'Moderator', 'active'), (2, 'Other moderator', 'active'), (3, 'Member', 'active'), (4, 'Administrator', 'active');
            INSERT INTO vaitro VALUES (1, 'moderator'), (2, 'admin');
            INSERT INTO nguoidung_vaitro (MANGUOIDUNG, MAVAITRO, TRANGTHAI) VALUES (1, 1, 'ACTIVE'), (2, 1, 'ACTIVE'), (4, 2, 'ACTIVE');
            SQL);
    }

    public function test_dashboard_filters_only_visible_recipe_tasks_and_keeps_filter_on_pagination(): void
    {
        $this->task(1, 'Waiting recipe');
        $this->task(2, 'My active recipe', owner: 1);
        $this->task(3, 'Other active recipe', owner: 2, overdue: true);
        $this->task(4, 'Overdue waiting recipe', overdue: true);
        $this->task(5, 'Overdue owned recipe', owner: 1, overdue: true);
        $this->task(6, 'Nonrecipe report', type: 'BAOCAO', owner: 1, overdue: true);
        $this->task(7, 'Waiting report', type: 'BAOCAO', overdue: true);

        $this->actingAs(User::findOrFail(1));
        $this->get(route('moderation.recipes'))->assertOk()
            ->assertSee('Waiting recipe')->assertSee('Overdue waiting recipe')
            ->assertDontSee('My active recipe')->assertDontSee('Other active recipe')
            ->assertDontSee('Overdue owned recipe')->assertDontSee('Waiting report')
            ->assertViewHas('queueCount', 2)->assertViewHas('activeCount', 3)
            ->assertViewHas('activeRecipeCount', 2)->assertViewHas('overdueCount', 1)
            ->assertSee(route('moderation.recipes', ['status' => 'active']))
            ->assertSee(route('moderation.recipes', ['status' => 'overdue']));
        $this->get(route('moderation.recipes', ['status' => 'active']))->assertOk()
            ->assertSee('My active recipe')->assertSee('Overdue owned recipe')
            ->assertDontSee('Waiting recipe')->assertDontSee('Other active recipe')->assertDontSee('Nonrecipe report');
        $this->get(route('moderation.recipes', ['status' => 'overdue']))->assertOk()
            ->assertSee('Overdue waiting recipe')->assertDontSee('Overdue owned recipe')
            ->assertDontSee('My active recipe')->assertDontSee('Other active recipe')->assertDontSee('Waiting report');
        $this->get(route('moderation.recipes', ['status' => 'active', 'late' => 1]))->assertOk()
            ->assertSee('Overdue owned recipe')->assertDontSee('My active recipe')->assertDontSee('Overdue waiting recipe');
        $this->get(route('moderation.recipes', ['status' => 'unknown']))->assertOk()->assertViewHas('filter', 'waiting');
        foreach (range(10, 20) as $id) {
            $this->task($id, "Extra owned recipe {$id}", owner: 1);
        }
        $this->get(route('moderation.recipes', ['status' => 'active']))->assertOk()
            ->assertSee(route('moderation.recipes', ['status' => 'active', 'page' => 2]));
    }

    public function test_successful_claim_leaves_waiting_and_moves_to_the_reviewers_active_view(): void
    {
        $this->task(1, 'Claimable recipe');
        $this->actingAs(User::findOrFail(1))
            ->post(route('moderation.recipes.claim', 1))
            ->assertRedirect(route('moderation.recipes', ['status' => 'active']));
        $this->assertDatabaseHas('congvieckiemduyet', ['MACONGVIEC' => 1, 'NGUOIXULY' => 1, 'TRANGTHAI' => 'DANG_XU_LY']);
        $this->get(route('moderation.recipes'))->assertOk()->assertDontSee('Claimable recipe');
        $this->get(route('moderation.recipes', ['status' => 'active']))->assertOk()->assertSee('Claimable recipe');
        $this->actingAs(User::findOrFail(2))->get(route('moderation.recipes'))->assertOk()->assertDontSee('Claimable recipe');
    }

    public function test_pending_details_and_images_are_visible_only_after_the_reviewer_claims(): void
    {
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aHsQAAAAASUVORK5CYII=');
        Storage::disk('public')->put('recipes/cover.png', $png);
        Storage::disk('public')->put('recipe-steps/step.png', $png);
        $this->task(1, 'Pending version');
        $this->task(2, 'Other version', owner: 2);
        $this->task(3, 'Expired pending version', overdue: true);
        DB::table('danhmuc')->insert(['MADANHMUC' => 1, 'TENDANHMUC' => 'Private category']);
        DB::table('phienban_congthuc')->update([
            'HINHANH' => 'storage/recipes/cover.png', 'MOTA' => 'Private recipe description', 'MADANHMUC' => 1,
        ]);
        DB::table('phienban_buoc')->insert([
            ['MAPHIENBANBUOC' => 11, 'MAPHIENBAN' => 1, 'THUTU' => 1, 'HINHANH' => 'storage/recipe-steps/step.png'],
            ['MAPHIENBANBUOC' => 22, 'MAPHIENBAN' => 2, 'THUTU' => 1, 'HINHANH' => 'storage/recipe-steps/step.png'],
        ]);
        $cover = route('moderation.recipes.image', 1);
        $step = route('moderation.recipes.image', [1, 11]);

        $this->get($cover)->assertRedirect(route('login'));
        $this->actingAs(User::findOrFail(3))->get($cover)->assertForbidden();
        $this->actingAs(User::findOrFail(1))->get(route('moderation.recipes'))->assertOk()
            ->assertSee('Pending version')->assertSee('Member')
            ->assertDontSee('Danh mục: Private category')->assertDontSee('Private recipe description')
            ->assertDontSee($cover)->assertDontSee($step);
        $this->get(route('moderation.recipes', ['status' => 'overdue']))->assertOk()
            ->assertSee('Expired pending version')->assertDontSee('Private recipe description')
            ->assertDontSee(route('moderation.recipes.claim', 3));
        $this->get($cover)->assertNotFound();
        $this->get($step)->assertNotFound();
        $this->post(route('moderation.recipes.claim', 1))->assertRedirect(route('moderation.recipes', ['status' => 'active']));
        $this->get(route('moderation.recipes', ['status' => 'active']))->assertOk()
            ->assertSee('Danh mục: Private category')->assertSee('Private recipe description')
            ->assertSee($cover)->assertSee($step)->assertDontSee('storage/recipes/cover.png');
        foreach ([$cover, $step] as $url) {
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')
                ->assertHeader('Cache-Control', 'no-store, private')->assertStreamedContent($png);
        }
        $this->get(route('moderation.recipes.image', 2))->assertNotFound();
        $this->get(route('moderation.recipes.image', [1, 22]))->assertNotFound();
        Storage::disk('public')->delete('recipes/cover.png');
        $this->get($cover)->assertNotFound();
    }

    public function test_only_admin_sees_return_request_dot_until_last_actionable_request_is_resolved(): void
    {
        $this->task(1, 'First assigned recipe', owner: 1);
        $this->task(2, 'Second assigned recipe', owner: 1);
        $this->task(3, 'Already reassigned recipe', owner: 2);
        $url = route('moderation.recipes');
        $dot = 'data-pending-work="RETURN"';
        $this->actingAs(User::findOrFail(4))->get($url)->assertOk()
            ->assertSee('Yêu cầu trả việc')->assertDontSee($dot, false);

        foreach ([1, 2, 3] as $id) {
            DB::table('yeucautracongviec')->insert([
                'MAYEUCAU' => $id, 'MACONGVIEC' => $id, 'NGUOIGUI' => 1, 'TRANGTHAI' => 'CHO_DUYET',
            ]);
        }

        $this->get($url)->assertOk()->assertSee($dot, false)->assertSee('Có công việc chưa xử lý xong');
        $this->actingAs(User::findOrFail(1))->get($url)->assertOk()
            ->assertDontSee('Yêu cầu trả việc')->assertDontSee($dot, false);

        DB::table('yeucautracongviec')->where('MAYEUCAU', 1)->update(['TRANGTHAI' => 'CHAP_NHAN']);
        $this->actingAs(User::findOrFail(4))->get($url)->assertOk()->assertSee($dot, false);
        DB::table('yeucautracongviec')->where('MAYEUCAU', 2)->update(['TRANGTHAI' => 'TU_CHOI']);
        $this->get($url)->assertOk()->assertDontSee($dot, false);
    }

    public function test_work_rows_show_independent_dots_for_claimable_or_owned_work(): void
    {
        $this->task(1, 'Recipe');
        $this->task(2, 'Expired report', type: 'BAOCAO', overdue: true);
        $this->task(3, 'Someone else report', type: 'BAOCAO', owner: 2);
        $this->task(4, 'My original appeal', type: 'KHANGNGHI');
        DB::table('quyetdinhkiemduyet')->insert(['MAQUYETDINH' => 1, 'NGUOIXULY' => 1]);
        DB::table('khangnghi')->insert(['MAKHANGNGHI' => 1, 'MAQUYETDINH_GOC' => 1]);
        DB::table('congvieckiemduyet')->where('MACONGVIEC', 4)->update(['MAKHANGNGHI' => 1]);
        $url = route('moderation.recipes');
        $recipeDot = 'data-pending-work="CONGTHUC"';
        $reportDot = 'data-pending-work="BAOCAO"';
        $appealDot = 'data-pending-work="KHANGNGHI"';

        $this->actingAs(User::findOrFail(4))->get($url)->assertOk()->assertSee($appealDot, false);
        $this->actingAs(User::findOrFail(1))->get($url)->assertOk()
            ->assertSee($recipeDot, false)->assertDontSee($reportDot, false)->assertDontSee($appealDot, false);
        $this->post(route('moderation.recipes.claim', 1))->assertRedirect();
        $this->get($url)->assertOk()->assertSee($recipeDot, false);

        $this->task(5, 'Available report', type: 'BAOCAO');
        DB::table('congvieckiemduyet')->where('MACONGVIEC', 1)->update(['TRANGTHAI' => 'HOAN_THANH']);
        $this->get($url)->assertOk()->assertDontSee($recipeDot, false)->assertSee($reportDot, false);

        foreach (range(10, 14) as $id) {
            $this->task($id, "Owned recipe {$id}", owner: 1);
        }
        $this->get($url)->assertOk()->assertSee($recipeDot, false)->assertDontSee($reportDot, false);
    }

    private function task(int $id, string $name, ?int $owner = null, bool $overdue = false, string $type = 'CONGTHUC'): void
    {
        DB::table('congthuc')->insert(['MACONGTHUC' => $id, 'MANGUOIDUNG' => 3]);
        DB::table('phienban_congthuc')->insert([
            'MAPHIENBAN' => $id, 'MACONGTHUC' => $id, 'NGUOISUADOI' => 3, 'TENCONGTHUC' => $name,
        ]);
        DB::table('congvieckiemduyet')->insert([
            'MACONGVIEC' => $id, 'MAPHIENBAN' => $id, 'LOAICONGVIEC' => $type, 'NGUOIXULY' => $owner,
            'TRANGTHAI' => $owner ? 'DANG_XU_LY' : 'TRONG_HANG_DOI', 'NGAYVAOHANGDOI' => now()->subDay(),
            'HANXULY' => $overdue ? now()->subHour() : now()->addHour(),
        ]);
    }
}

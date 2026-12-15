<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class PurgeRejectedRecipeVersionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.foreign_key_constraints' => true,
            'rejected_recipes.purge_enabled' => false,
        ]);
        DB::purge('sqlite');

        DB::unprepared(<<<'SQL'
            CREATE TABLE danhmuc (MADANHMUC INTEGER PRIMARY KEY);
            CREATE TABLE congthuc (MACONGTHUC INTEGER PRIMARY KEY, MAPHIENBANCONGKHAI INTEGER);
            CREATE TABLE phienban_congthuc (
                MAPHIENBAN INTEGER PRIMARY KEY, MACONGTHUC INTEGER NOT NULL, MADANHMUC INTEGER NOT NULL,
                SOVERSION INTEGER NOT NULL, TENCONGTHUC TEXT NOT NULL, TRANGTHAI TEXT NOT NULL,
                FOREIGN KEY (MADANHMUC) REFERENCES danhmuc(MADANHMUC) ON DELETE RESTRICT
            );
            CREATE TABLE buoc (
                MAPHIENBAN INTEGER REFERENCES phienban_congthuc(MAPHIENBAN) ON DELETE CASCADE
            );
            CREATE TABLE congvieckiemduyet (
                MACONGVIEC INTEGER PRIMARY KEY, LOAICONGVIEC TEXT NOT NULL, TRANGTHAI TEXT NOT NULL,
                MAPHIENBAN INTEGER REFERENCES phienban_congthuc(MAPHIENBAN) ON DELETE RESTRICT,
                MAPHIENBANDAXOA INTEGER UNIQUE, MACONGTHUCDAXOA INTEGER, SOPHIENBANDAXOA INTEGER,
                TENCONGTHUCDAXOA TEXT, NGAYXOAPHIENBAN TEXT, NGAYCAPNHAT TEXT,
                CHECK (MAPHIENBAN IS NOT NULL OR (MAPHIENBANDAXOA IS NOT NULL
                    AND NGAYXOAPHIENBAN IS NOT NULL AND TRANGTHAI = 'HOAN_THANH'))
            );
            CREATE TABLE quyetdinhkiemduyet (
                MAQUYETDINH INTEGER PRIMARY KEY,
                MACONGVIEC INTEGER REFERENCES congvieckiemduyet(MACONGVIEC) ON DELETE RESTRICT,
                KETLUAN TEXT, LYDO TEXT
            );
            CREATE TABLE khangnghi (
                MAKHANGNGHI INTEGER PRIMARY KEY,
                MAQUYETDINH_GOC INTEGER REFERENCES quyetdinhkiemduyet(MAQUYETDINH) ON DELETE RESTRICT,
                TRANGTHAIHOSO TEXT, NGAYDONG TEXT
            );
            CREATE TABLE xemxetkhangnghi (
                MAKHANGNGHI INTEGER REFERENCES khangnghi(MAKHANGNGHI) ON DELETE RESTRICT, KETLUAN TEXT
            );
            CREATE TABLE lichsu_congviec (
                MACONGVIEC INTEGER REFERENCES congvieckiemduyet(MACONGVIEC) ON DELETE RESTRICT,
                NGUOITHUCHIEN INTEGER, LOAISUKIEN TEXT, NOIDUNG TEXT, NGAYTAO TEXT
            );
            SQL);
    }

    public function test_disabled_and_preview_modes_never_delete(): void
    {
        $this->seedVersion(1);
        $this->artisan('moderation:purge-rejected-versions')->expectsOutput('Automatic purge is disabled.')->assertSuccessful();
        $this->artisan('moderation:purge-rejected-versions', ['--dry-run' => true])->expectsOutput('Candidates: 1')->assertSuccessful();
        $this->assertDatabaseHas('phienban_congthuc', ['MAPHIENBAN' => 1]);
        $this->assertDatabaseCount('lichsu_congviec', 0);
    }

    public function test_only_final_upheld_rejections_are_purged_and_history_survives(): void
    {
        config(['rejected_recipes.purge_enabled' => true]);
        $this->seedVersion(1);
        $this->seedVersion(2, appealState: 'CHO_PHAN_HOI');
        $this->seedVersion(3, review: 'THAY_DOI_QUYET_DINH');
        $this->seedVersion(4, published: true);
        $this->seedVersion(5, appealState: null);
        $this->seedVersion(6, versionState: 'DA_DUYET');
        $this->seedVersion(7);
        $this->seedVersion(8);
        DB::table('congvieckiemduyet')->insert([
            'MACONGVIEC' => 70, 'LOAICONGVIEC' => 'CONGTHUC', 'TRANGTHAI' => 'HOAN_THANH', 'MAPHIENBAN' => 7,
        ]);
        DB::table('khangnghi')->where('MAKHANGNGHI', 8)->update(['NGAYDONG' => now()->addDay()]);

        $this->artisan('moderation:purge-rejected-versions')->expectsOutput('Purged 1 rejected recipe version(s).')->assertSuccessful();
        $this->assertDatabaseMissing('phienban_congthuc', ['MAPHIENBAN' => 1]);
        $this->assertDatabaseMissing('buoc', ['MAPHIENBAN' => 1]);
        foreach (range(2, 8) as $id) {
            $this->assertDatabaseHas('phienban_congthuc', ['MAPHIENBAN' => $id]);
        }
        $this->assertDatabaseHas('congvieckiemduyet', ['MACONGVIEC' => 1, 'MAPHIENBAN' => null, 'MAPHIENBANDAXOA' => 1, 'TENCONGTHUCDAXOA' => 'QA 1']);
        $this->assertDatabaseHas('quyetdinhkiemduyet', ['MAQUYETDINH' => 1, 'LYDO' => 'Test']);
        $this->assertDatabaseHas('xemxetkhangnghi', ['MAKHANGNGHI' => 1, 'KETLUAN' => 'GIU_QUYET_DINH']);
        $this->assertDatabaseHas('lichsu_congviec', ['MACONGVIEC' => 1, 'LOAISUKIEN' => 'XOA_PHIEN_BAN_TU_CHOI']);
        $this->assertDatabaseHas('danhmuc', ['MADANHMUC' => 1]);
        $this->assertSame(1, DB::table('danhmuc')->where('MADANHMUC', 1)->delete());
        $this->artisan('moderation:purge-rejected-versions')->expectsOutput('Purged 0 rejected recipe version(s).')->assertSuccessful();
        $this->assertDatabaseCount('lichsu_congviec', 1);
    }

    private function seedVersion(
        int $id,
        ?string $appealState = 'DA_DONG',
        string $review = 'GIU_QUYET_DINH',
        bool $published = false,
        string $versionState = 'TU_CHOI',
    ): void {
        DB::table('danhmuc')->insert(['MADANHMUC' => $id]);
        DB::table('congthuc')->insert(['MACONGTHUC' => $id, 'MAPHIENBANCONGKHAI' => $published ? $id : null]);
        DB::table('phienban_congthuc')->insert([
            'MAPHIENBAN' => $id, 'MACONGTHUC' => $id, 'MADANHMUC' => $id,
            'SOVERSION' => 1, 'TENCONGTHUC' => "QA {$id}", 'TRANGTHAI' => $versionState,
        ]);
        DB::table('buoc')->insert(['MAPHIENBAN' => $id]);
        DB::table('congvieckiemduyet')->insert([
            'MACONGVIEC' => $id, 'LOAICONGVIEC' => 'CONGTHUC', 'TRANGTHAI' => 'HOAN_THANH', 'MAPHIENBAN' => $id,
        ]);
        DB::table('quyetdinhkiemduyet')->insert([
            'MAQUYETDINH' => $id, 'MACONGVIEC' => $id, 'KETLUAN' => 'TU_CHOI', 'LYDO' => 'Test',
        ]);

        if ($appealState !== null) {
            DB::table('khangnghi')->insert([
                'MAKHANGNGHI' => $id, 'MAQUYETDINH_GOC' => $id, 'TRANGTHAIHOSO' => $appealState,
                'NGAYDONG' => $appealState === 'DA_DONG' ? now()->subHour() : null,
            ]);
            DB::table('xemxetkhangnghi')->insert(['MAKHANGNGHI' => $id, 'KETLUAN' => $review]);
        }
    }
}
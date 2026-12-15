<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminStatisticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createStatisticsSchema();
    }

    public function test_admin_sees_system_totals_without_double_counting_recipe_versions(): void
    {
        $adminId = $this->createUser('Admin Test', 'admin');
        $memberId = $this->createUser('Member Test', 'member');
        $this->createUser('Moderator Test', 'moderator');
        $this->createUser('Locked Test', 'member', 'inactive');

        $publicRecipeId = $this->createRecipe($memberId);
        $publicVersionId = $this->createVersion($publicRecipeId, 1, 'DA_DUYET');
        DB::table('congthuc')->where('MACONGTHUC', $publicRecipeId)
            ->update(['MAPHIENBANCONGKHAI' => $publicVersionId]);
        $this->createVersion($publicRecipeId, 2, 'CHO_DUYET');
        $this->createVersion($publicRecipeId, 3, 'CHO_DUYET');

        $secondPublicRecipeId = $this->createRecipe($memberId);
        $secondPublicVersionId = $this->createVersion($secondPublicRecipeId, 1, 'DA_DUYET');
        DB::table('congthuc')->where('MACONGTHUC', $secondPublicRecipeId)
            ->update(['MAPHIENBANCONGKHAI' => $secondPublicVersionId]);

        $rejectedRecipeId = $this->createRecipe($memberId);
        $this->createVersion($rejectedRecipeId, 1, 'TU_CHOI');
        $this->createVersion($rejectedRecipeId, 2, 'TU_CHOI');

        DB::table('baocaovipham')->insert([
            ['TRANGTHAI' => 'MOI'],
            ['TRANGTHAI' => 'AN_NOI_DUNG'],
            ['TRANGTHAI' => 'KHONG_VI_PHAM'],
            ['TRANGTHAI' => 'KHONG_VI_PHAM'],
        ]);

        $response = $this->actingAs($this->findUser($adminId))->get(route('admin.roles.index'));

        $response->assertOk();
        $html = $response->getContent();
        $artifactPath = getenv('FR11_TEST_HTML_OUTPUT');
        if ($artifactPath !== false) {
            file_put_contents($artifactPath, $html);
        }

        $this->assertStat($html, 'Tổng tài khoản', 4);
        $this->assertStat($html, 'Đang hoạt động', 3);
        $this->assertStat($html, 'Đang khóa', 1);
        $this->assertStat($html, 'Tổng công thức', 3);
        $this->assertStat($html, 'Đang công khai', 2);
        $this->assertStat($html, 'Bản mới nhất chờ duyệt', 1);
        $this->assertStat($html, 'Bản mới nhất bị từ chối', 1);
        $this->assertStat($html, 'Tổng báo cáo', 4);
        $this->assertStat($html, 'Mới', 1);
        $this->assertStat($html, 'Đã ẩn', 1);
        $this->assertStat($html, 'Không vi phạm', 2);
    }

    public function test_empty_recipe_and_report_statistics_render_as_zero(): void
    {
        $adminId = $this->createUser('Admin Test', 'admin');

        $response = $this->actingAs($this->findUser($adminId))->get(route('admin.roles.index'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStat($html, 'Tổng công thức', 0);
        $this->assertStat($html, 'Đang công khai', 0);
        $this->assertStat($html, 'Bản mới nhất chờ duyệt', 0);
        $this->assertStat($html, 'Bản mới nhất bị từ chối', 0);
        $this->assertStat($html, 'Tổng báo cáo', 0);
        $this->assertStat($html, 'Mới', 0);
        $this->assertStat($html, 'Đã ẩn', 0);
        $this->assertStat($html, 'Không vi phạm', 0);
    }

    public function test_guest_member_and_moderator_cannot_open_system_statistics(): void
    {
        $url = route('admin.roles.index', ['history_moderator' => 1]);
        $this->get($url)->assertRedirect(route('login'));

        $member = $this->findUser($this->createUser('Member Test', 'member'));
        $this->actingAs($member)->get($url)->assertForbidden();

        $moderator = $this->findUser($this->createUser('Moderator Test', 'moderator'));
        $this->actingAs($moderator)->get($url)->assertForbidden();
    }

    public function test_admin_filters_moderation_decisions_by_handler_and_inclusive_dates(): void
    {
        $this->createModerationHistorySchema();
        $admin = $this->createUser('Admin Test', 'admin');
        $moderator = $this->createUser('Former Moderator Test', 'moderator');
        $other = $this->createUser('Other Moderator Test', 'moderator');
        DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $moderator)->update(['TRANGTHAI' => 'INACTIVE']);

        DB::table('congvieckiemduyet')->insert([
            ['MACONGVIEC' => 1, 'LOAICONGVIEC' => 'CONGTHUC', 'MAPHIENBAN' => null, 'MABAOCAO' => null, 'MAKHANGNGHI' => null, 'NGUOIXULY' => $other],
            ['MACONGVIEC' => 2, 'LOAICONGVIEC' => 'BAOCAO', 'MAPHIENBAN' => null, 'MABAOCAO' => 211, 'MAKHANGNGHI' => null, 'NGUOIXULY' => $other],
            ['MACONGVIEC' => 3, 'LOAICONGVIEC' => 'KHANGNGHI', 'MAPHIENBAN' => null, 'MABAOCAO' => null, 'MAKHANGNGHI' => 311, 'NGUOIXULY' => $other],
            ['MACONGVIEC' => 4, 'LOAICONGVIEC' => 'BAOCAO', 'MAPHIENBAN' => null, 'MABAOCAO' => 911, 'MAKHANGNGHI' => null, 'NGUOIXULY' => $moderator],
            ['MACONGVIEC' => 6, 'LOAICONGVIEC' => 'BAOCAO', 'MAPHIENBAN' => null, 'MABAOCAO' => 913, 'MAKHANGNGHI' => null, 'NGUOIXULY' => $moderator],
            ['MACONGVIEC' => 5, 'LOAICONGVIEC' => 'BAOCAO', 'MAPHIENBAN' => null, 'MABAOCAO' => 912, 'MAKHANGNGHI' => null, 'NGUOIXULY' => $moderator],
        ]);
        $recipe = $this->createRecipe($moderator);
        $version = $this->createVersion($recipe, 1, 'DA_DUYET');
        DB::table('phienban_congthuc')->where('MAPHIENBAN', $version)->update(['TENCONGTHUC' => 'Canh demo']);
        DB::table('congvieckiemduyet')->where('MACONGVIEC', 1)->update(['MAPHIENBAN' => $version]);
        DB::table('quyetdinhkiemduyet')->insert([
            ['MACONGVIEC' => 1, 'NGUOIXULY' => $moderator, 'KETLUAN' => 'DA_DUYET', 'NGAYQUYETDINH' => '2026-12-04 17:00:00'],
            ['MACONGVIEC' => 2, 'NGUOIXULY' => $moderator, 'KETLUAN' => 'AN_NOI_DUNG', 'NGAYQUYETDINH' => '2026-12-06 16:59:59'],
            ['MACONGVIEC' => 4, 'NGUOIXULY' => $other, 'KETLUAN' => 'KHONG_VI_PHAM', 'NGAYQUYETDINH' => '2026-12-06 03:00:00'],
            ['MACONGVIEC' => 5, 'NGUOIXULY' => $moderator, 'KETLUAN' => 'KHONG_VI_PHAM', 'NGAYQUYETDINH' => '2026-12-06 17:00:00'],
        ]);
        DB::table('xemxetkhangnghi')->insert([
            'MAKHANGNGHI' => 311, 'NGUOIXEMXET' => $moderator,
            'KETLUAN' => 'GIU_QUYET_DINH', 'NGAYKETLUAN' => '2026-12-06 05:00:00',
        ]);

        $url = route('admin.roles.index', [
            'history_moderator' => $moderator, 'history_from' => '2026-12-05', 'history_to' => '2026-12-06',
        ]);
        $this->actingAs($this->findUser($admin))->get($url)->assertOk()
            ->assertSeeInOrder(['Báo cáo #211', 'Ẩn nội dung', '06/12/2026 23:59', 'Kháng nghị #311', 'Giữ quyết định ban đầu', 'Canh demo', '05/12/2026 00:00'])
            ->assertDontSee('Báo cáo #911')->assertDontSee('Báo cáo #912')->assertDontSee('Báo cáo #913')
            ->assertSee(route('admin.roles.index').'#lich-su-xu-ly')->assertSee('Xóa bộ lọc');

        $this->get(route('admin.roles.index', [
            'history_moderator' => $other, 'history_from' => '2026-12-06', 'history_to' => '2026-12-06',
        ]))->assertOk()->assertSee('Báo cáo #911')->assertDontSee('Báo cáo #211');

        $this->get(route('admin.roles.index'))->assertOk()
            ->assertSee('Chọn Moderator để xem lịch sử xử lý.')->assertDontSee('Xóa bộ lọc');

        $this->get(route('admin.roles.index', ['history_moderator' => $moderator, 'history_to' => '2026-12-04']))
            ->assertOk()->assertSee('Không có quyết định xử lý trong khoảng đã chọn.');

        $this->getJson(route('admin.roles.index', [
            'history_moderator' => $moderator, 'history_from' => '2026-12-06', 'history_to' => '2026-12-05',
        ]))->assertUnprocessable()->assertJsonValidationErrors('history_to');
    }

    private function createModerationHistorySchema(): void
    {
        Schema::table('phienban_congthuc', function (Blueprint $table): void {
            $table->string('TENCONGTHUC')->nullable();
        });

        Schema::create('congvieckiemduyet', function (Blueprint $table): void {
            $table->increments('MACONGVIEC');
            $table->string('LOAICONGVIEC');
            $table->unsignedInteger('MAPHIENBAN')->nullable();
            $table->string('TENCONGTHUCDAXOA')->nullable();
            $table->unsignedInteger('MABAOCAO')->nullable();
            $table->unsignedInteger('MAKHANGNGHI')->nullable()->unique();
            $table->unsignedBigInteger('NGUOIXULY')->nullable();
        });

        Schema::create('quyetdinhkiemduyet', function (Blueprint $table): void {
            $table->unsignedInteger('MACONGVIEC')->unique();
            $table->unsignedBigInteger('NGUOIXULY');
            $table->string('KETLUAN');
            $table->dateTime('NGAYQUYETDINH');
        });

        Schema::create('xemxetkhangnghi', function (Blueprint $table): void {
            $table->unsignedInteger('MAKHANGNGHI')->unique();
            $table->unsignedBigInteger('NGUOIXEMXET');
            $table->string('KETLUAN');
            $table->dateTime('NGAYKETLUAN');
        });
    }

    private function createStatisticsSchema(): void
    {
        Schema::create('danhmuc', function (Blueprint $table): void {
            $table->increments('MADANHMUC');
            $table->string('TENDANHMUC');
        });

        Schema::create('nguoidung', function (Blueprint $table): void {
            $table->bigIncrements('MANGUOIDUNG');
            $table->string('HOTEN', 100);
            $table->string('EMAIL', 150)->unique();
            $table->string('MATKHAU', 255);
            $table->dateTime('NGAYTAO')->nullable();
            $table->dateTime('NGAYCAPNHAT')->nullable();
            $table->string('ANHDAIDIEN', 255)->nullable();
            $table->string('TRANGTHAI', 20)->default('active');
            $table->dateTime('NGAYXACTHUC')->nullable();
        });

        Schema::create('vaitro', function (Blueprint $table): void {
            $table->increments('MAVAITRO');
            $table->string('TENVAITRO', 30)->unique();
            $table->string('MOTA', 255)->nullable();
        });

        Schema::create('nguoidung_vaitro', function (Blueprint $table): void {
            $table->bigIncrements('MANGANVAITRO');
            $table->unsignedBigInteger('MANGUOIDUNG');
            $table->unsignedInteger('MAVAITRO');
            $table->unsignedBigInteger('NGUOIGAN')->nullable();
            $table->unsignedBigInteger('NGUOIGO')->nullable();
            $table->string('TRANGTHAI', 20)->default('ACTIVE');
            $table->dateTime('NGAYGAN');
            $table->dateTime('NGAYGO')->nullable();
        });

        Schema::create('congthuc', function (Blueprint $table): void {
            $table->increments('MACONGTHUC');
            $table->unsignedBigInteger('MANGUOIDUNG');
            $table->unsignedInteger('MAPHIENBANCONGKHAI')->nullable();
        });

        Schema::create('phienban_congthuc', function (Blueprint $table): void {
            $table->increments('MAPHIENBAN');
            $table->unsignedInteger('MACONGTHUC');
            $table->unsignedInteger('SOVERSION');
            $table->string('TRANGTHAI', 20);
        });

        Schema::create('baocaovipham', function (Blueprint $table): void {
            $table->increments('MABAOCAO');
            $table->string('TRANGTHAI', 20)->default('MOI');
        });

        Schema::create('thongbao', function (Blueprint $table): void {
            $table->increments('MATHONGBAO');
            $table->unsignedBigInteger('MANGUOIDUNG');
            $table->string('TIEUDE', 255)->nullable();
            $table->text('NOIDUNG')->nullable();
            $table->string('DUONGDAN', 255)->nullable();
            $table->boolean('DADOC')->default(false);
            $table->dateTime('NGAYTAO')->nullable();
        });

        DB::table('vaitro')->insert([
            ['TENVAITRO' => 'member', 'MOTA' => 'Member'],
            ['TENVAITRO' => 'moderator', 'MOTA' => 'Moderator'],
            ['TENVAITRO' => 'admin', 'MOTA' => 'Admin'],
        ]);
    }

    private function createUser(string $name, string $role, string $status = 'active'): int
    {
        $userId = (int) DB::table('nguoidung')->insertGetId([
            'HOTEN' => $name,
            'EMAIL' => strtolower(str_replace(' ', '.', $name)).'@example.test',
            'MATKHAU' => 'test-hash',
            'TRANGTHAI' => $status,
            'NGAYTAO' => now(),
            'NGAYCAPNHAT' => now(),
        ], 'MANGUOIDUNG');

        $roleId = DB::table('vaitro')->where('TENVAITRO', $role)->value('MAVAITRO');
        DB::table('nguoidung_vaitro')->insert([
            'MANGUOIDUNG' => $userId,
            'MAVAITRO' => $roleId,
            'TRANGTHAI' => 'ACTIVE',
            'NGAYGAN' => now(),
        ]);

        return $userId;
    }

    private function findUser(int $userId): User
    {
        return User::query()->findOrFail($userId);
    }

    private function createRecipe(int $ownerId): int
    {
        return (int) DB::table('congthuc')->insertGetId([
            'MANGUOIDUNG' => $ownerId,
        ], 'MACONGTHUC');
    }

    private function createVersion(int $recipeId, int $version, string $status): int
    {
        return (int) DB::table('phienban_congthuc')->insertGetId([
            'MACONGTHUC' => $recipeId,
            'SOVERSION' => $version,
            'TRANGTHAI' => $status,
        ], 'MAPHIENBAN');
    }

    private function assertStat(string $html, string $label, int $expected): void
    {
        $pattern = '/<span>'.preg_quote($label, '/').'<\/span>\s*<strong>'
            .preg_quote(number_format($expected), '/').'<\/strong>/';
        $this->assertMatchesRegularExpression($pattern, $html, "Expected {$label} to equal {$expected}.");
    }
}

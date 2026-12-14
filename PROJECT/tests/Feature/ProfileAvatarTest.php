<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

class ProfileAvatarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        Schema::create('nguoidung', function (Blueprint $table): void {
            $table->id('MANGUOIDUNG');
            $table->string('HOTEN');
            $table->string('TRANGTHAI');
            $table->string('ANHDAIDIEN')->nullable();
            $table->dateTime('NGAYTAO');
            $table->dateTime('NGAYCAPNHAT');
        });
    }

    public static function validSizes(): array
    {
        return [
            'small' => ['avatar.png', 3111],
            'TN02E' => ['avatar.png', 2642861],
            '8 MiB' => ['avatar.png', 8388608],
            'JPEG' => ['avatar.jpg', 10240],
            'WebP' => ['avatar.webp', 10240],
        ];
    }

    #[DataProvider('validSizes')]
    public function test_member_can_replace_avatar_up_to_eight_mib(string $name, int $bytes): void
    {
        $user = $this->memberWithAvatar();
        $file = UploadedFile::fake()->image($name)->size($bytes / 1024);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'HOTEN' => $user->HOTEN, 'ANHDAIDIEN' => $file,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('profile.edit', ['tab' => 'info']));
        $this->assertSame('storage/avatars/'.$file->hashName(), $user->refresh()->ANHDAIDIEN);
        Storage::disk('public')->assertExists('avatars/'.$file->hashName());
        Storage::disk('public')->assertMissing('avatars/old.png');
    }

    public function test_oversized_avatar_is_rejected_without_replacing_the_previous_file(): void
    {
        $this->assertRejected(UploadedFile::fake()->image('large.png')->size(8388609 / 1024), 'Ảnh đại diện không được vượt quá 8 MB.');
    }

    public function test_unsupported_image_format_is_rejected(): void
    {
        $this->assertRejected(UploadedFile::fake()->image('avatar.gif'), 'Ảnh đại diện phải là tệp JPG, PNG hoặc WebP.');
    }

    public function test_non_image_is_rejected(): void
    {
        $this->assertRejected(UploadedFile::fake()->createWithContent('notes.txt', 'test'), 'Ảnh đại diện phải là tệp JPG, PNG hoặc WebP.');
    }

    public function test_updating_name_without_an_upload_keeps_the_avatar(): void
    {
        $user = $this->memberWithAvatar();

        $this->actingAs($user)->put(route('profile.update'), ['HOTEN' => 'Tên mới'])->assertSessionHasNoErrors();

        $this->assertSame('Tên mới', $user->refresh()->HOTEN);
        $this->assertSame('storage/avatars/old.png', $user->ANHDAIDIEN);
        Storage::disk('public')->assertExists('avatars/old.png');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->put(route('profile.update'))->assertRedirect(route('login'));
    }

    public function test_locked_member_cannot_replace_an_avatar(): void
    {
        $user = $this->memberWithAvatar();
        $user->update(['TRANGTHAI' => 'inactive']);

        $this->actingAs($user)->put(route('profile.update'), [
            'HOTEN' => $user->HOTEN, 'ANHDAIDIEN' => UploadedFile::fake()->image('avatar.png'),
        ])->assertRedirect(route('home'));

        $this->assertSame('storage/avatars/old.png', $user->refresh()->ANHDAIDIEN);
        $this->assertSame(['avatars/old.png'], Storage::disk('public')->allFiles('avatars'));
    }

    private function memberWithAvatar(): User
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/old.png', 'previous');

        return User::create(['HOTEN' => 'Thành viên', 'TRANGTHAI' => 'active', 'ANHDAIDIEN' => 'storage/avatars/old.png']);
    }

    private function assertRejected(UploadedFile $file, string $message): void
    {
        $user = $this->memberWithAvatar();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'HOTEN' => $user->HOTEN, 'ANHDAIDIEN' => $file,
        ]);

        $response->assertSessionHasErrors(['ANHDAIDIEN' => $message]);
        $this->assertSame('storage/avatars/old.png', $user->refresh()->ANHDAIDIEN);
        $this->assertSame(['avatars/old.png'], Storage::disk('public')->allFiles('avatars'));
        $this->assertSame('previous', Storage::disk('public')->get('avatars/old.png'));
    }
}

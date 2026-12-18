<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordResetPageTest extends TestCase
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
            CREATE TABLE nguoidung (MANGUOIDUNG INTEGER PRIMARY KEY, EMAIL TEXT, MATKHAU TEXT, TRANGTHAI TEXT, NGAYCAPNHAT TEXT);
            CREATE TABLE datlaimatkhau (MADATLAI INTEGER PRIMARY KEY, MANGUOIDUNG INTEGER, TOKEN_HASH TEXT, NGAYHETHAN TEXT, NGAYSUDUNG TEXT);
            SQL);
        $original = Hash::make('OldPwd2026!');
        DB::table('nguoidung')->insert([
            ['MANGUOIDUNG' => 1, 'EMAIL' => 'member@example.com', 'MATKHAU' => $original, 'TRANGTHAI' => 'active'],
            ['MANGUOIDUNG' => 2, 'EMAIL' => 'other@example.com', 'MATKHAU' => $original, 'TRANGTHAI' => 'active'],
        ]);
    }

    public function test_reset_form_has_only_password_inputs_and_request_form_still_accepts_email(): void
    {
        $token = $this->seedToken();
        $response = $this->get(route('password.reset.form', ['token' => $token, 'email' => 'member@example.com']));
        $response->assertOk()
            ->assertSee('type="hidden" name="EMAIL" value="member@example.com"', false)
            ->assertDontSee('type="email"', false)
            ->assertSee('type="password" name="MATKHAU"', false)
            ->assertSee('type="password" name="MATKHAU_confirmation"', false);
        $this->get(route('password.request'))->assertOk()->assertSee('type="email" name="EMAIL"', false);
    }

    public function test_valid_token_resets_only_its_account_and_cannot_be_reused(): void
    {
        $token = $this->seedToken();
        $payload = [
            'EMAIL' => 'member@example.com', 'TOKEN' => $token,
            'MATKHAU' => 'NewPwd2026!', 'MATKHAU_confirmation' => 'NewPwd2026!',
        ];
        $this->post(route('password.reset'), $payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewPwd2026!', User::findOrFail(1)->MATKHAU));
        $this->assertTrue(Hash::check('OldPwd2026!', User::findOrFail(2)->MATKHAU));
        $this->assertNotNull(DB::table('datlaimatkhau')->where('MANGUOIDUNG', 1)->value('NGAYSUDUNG'));
        $this->post(route('password.reset'), $payload)->assertRedirect(route('password.request'))->assertSessionHasErrors('TOKEN');
    }

    public function test_wrong_account_expired_token_or_incomplete_link_does_not_reset_a_password(): void
    {
        $token = $this->seedToken();
        foreach (['other@example.com', null, ['member@example.com']] as $email) {
            $this->get(route('password.reset.form', ['token' => $token, 'email' => $email]))
                ->assertRedirect(route('password.request'))->assertSessionHasErrors('TOKEN');
        }
        $payload = [
            'EMAIL' => 'other@example.com', 'TOKEN' => $token,
            'MATKHAU' => 'NewPwd2026!', 'MATKHAU_confirmation' => 'NewPwd2026!',
        ];
        $this->post(route('password.reset'), $payload)->assertRedirect(route('password.request'))->assertSessionHasErrors('TOKEN');
        DB::table('datlaimatkhau')->update(['NGAYHETHAN' => now()->subMinute()]);
        $this->get(route('password.reset.form', ['token' => $token, 'email' => 'member@example.com']))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('TOKEN');
        $this->post(route('password.reset'), [...$payload, 'EMAIL' => 'member@example.com'])
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('TOKEN');
        $this->assertTrue(Hash::check('OldPwd2026!', User::findOrFail(1)->MATKHAU));
        $this->assertTrue(Hash::check('OldPwd2026!', User::findOrFail(2)->MATKHAU));
    }

    public function test_mismatched_confirmation_returns_to_valid_form_without_flashing_password(): void
    {
        $token = $this->seedToken();
        $email = 'member@example.com';
        $this->post(route('password.reset'), [
            'EMAIL' => $email, 'TOKEN' => $token, 'MATKHAU' => 'NewPwd2026!', 'MATKHAU_confirmation' => 'Different2026!',
        ])->assertRedirect(route('password.reset.form', ['token' => $token, 'email' => $email]))
            ->assertSessionHasErrors('MATKHAU')->assertSessionMissing('_old_input.MATKHAU');
        $this->assertNull(DB::table('datlaimatkhau')->where('MANGUOIDUNG', 1)->value('NGAYSUDUNG'));
    }

    private function seedToken(): string
    {
        $token = str_repeat('a', 64);
        DB::table('datlaimatkhau')->insert([
            'MANGUOIDUNG' => 1, 'TOKEN_HASH' => Hash::make($token), 'NGAYHETHAN' => now()->addMinutes(15),
        ]);

        return $token;
    }
}

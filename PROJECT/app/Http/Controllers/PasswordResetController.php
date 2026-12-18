<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthMail;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        if (! AuthMail::available()) {
            return back()->withErrors(['EMAIL' => 'Hiện chưa thể gửi hướng dẫn đặt lại mật khẩu. Vui lòng thử lại sau.'])->withInput($request->only('EMAIL'));
        }
        $data = $request->validate(['EMAIL' => ['required', 'email', 'max:150']]);
        $email = mb_strtolower($data['EMAIL']);
        $user = User::query()->where('EMAIL', $email)->where('TRANGTHAI', 'active')->first();
        if ($user) {
            try {
                DB::transaction(function () use ($user, $email): void {
                    $lockedUser = User::query()->whereKey($user->getKey())->where('TRANGTHAI', 'active')->lockForUpdate()->first();
                    if (! $lockedUser) {
                        return;
                    }

                    $token = bin2hex(random_bytes(32));
                    $now = now();
                    DB::table('datlaimatkhau')->where('MANGUOIDUNG', $lockedUser->MANGUOIDUNG)->whereNull('NGAYSUDUNG')
                        ->update(['NGAYSUDUNG' => $now]);
                    DB::table('datlaimatkhau')->insert([
                        'MANGUOIDUNG' => $lockedUser->MANGUOIDUNG,
                        'TOKEN_HASH' => Hash::make($token),
                        'NGAYTAO' => $now,
                        'NGAYHETHAN' => $now->copy()->addMinutes(15),
                    ]);
                    $url = route('password.reset.form', ['token' => $token, 'email' => $email]);
                    AuthMail::send($email, 'Đặt lại mật khẩu Bếp Nhà', "Dùng liên kết sau trong 15 phút để đặt lại mật khẩu: {$url}");
                });
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return back()->with('status', 'Nếu email thuộc tài khoản đang hoạt động, hướng dẫn đặt lại mật khẩu sẽ được gửi.');
    }

    public function resetForm(Request $request, string $token): View|RedirectResponse
    {
        $credentials = $this->resetCredentials($request->query('email'), $token);
        if (! $credentials) {
            return $this->invalidLink();
        }

        $user = User::query()->where('EMAIL', $credentials['EMAIL'])->where('TRANGTHAI', 'active')->first();
        if (! $user || ! $this->isValidReset($this->latestUnusedReset((int) $user->MANGUOIDUNG)->first(), $token)) {
            return $this->invalidLink();
        }

        return view('auth.reset-password', ['token' => $token, 'email' => $credentials['EMAIL']]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $credentials = $this->resetCredentials($request->input('EMAIL'), $request->input('TOKEN'));
        if (! $credentials) {
            return $this->invalidLink();
        }

        $password = Validator::make($request->only('MATKHAU', 'MATKHAU_confirmation'), [
            'MATKHAU' => ['required', 'confirmed', Password::min(8)],
        ]);
        if ($password->fails()) {
            return redirect()->route('password.reset.form', [
                'token' => $credentials['TOKEN'],
                'email' => $credentials['EMAIL'],
            ])->withErrors($password);
        }

        $updated = DB::transaction(function () use ($credentials, $password): bool {
            $user = User::query()->where('EMAIL', $credentials['EMAIL'])->where('TRANGTHAI', 'active')->lockForUpdate()->first();
            if (! $user) {
                return false;
            }

            $reset = $this->latestUnusedReset((int) $user->MANGUOIDUNG)->lockForUpdate()->first();
            if (! $this->isValidReset($reset, $credentials['TOKEN'])) {
                return false;
            }

            $user->update(['MATKHAU' => $password->validated()['MATKHAU']]);
            DB::table('datlaimatkhau')->where('MADATLAI', $reset->MADATLAI)->update(['NGAYSUDUNG' => now()]);

            return true;
        });

        if (! $updated) {
            return $this->invalidLink();
        }

        return redirect()->route('login')->with('status', 'Mật khẩu đã được cập nhật. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }

    /** @return array{EMAIL: string, TOKEN: string}|null */
    private function resetCredentials(mixed $email, mixed $token): ?array
    {
        $validator = Validator::make(['EMAIL' => $email, 'TOKEN' => $token], [
            'EMAIL' => ['required', 'email', 'max:150'],
            'TOKEN' => ['required', 'string', 'size:64'],
        ]);

        if ($validator->fails()) {
            return null;
        }

        return ['EMAIL' => mb_strtolower($email), 'TOKEN' => $token];
    }

    private function latestUnusedReset(int $userId): Builder
    {
        return DB::table('datlaimatkhau')->where('MANGUOIDUNG', $userId)
            ->whereNull('NGAYSUDUNG')->orderByDesc('MADATLAI');
    }

    private function isValidReset(?object $reset, string $token): bool
    {
        return $reset !== null && now()->lessThan($reset->NGAYHETHAN) && Hash::check($token, $reset->TOKEN_HASH);
    }

    private function invalidLink(): RedirectResponse
    {
        return redirect()->route('password.request')
            ->withErrors(['TOKEN' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.']);
    }
}

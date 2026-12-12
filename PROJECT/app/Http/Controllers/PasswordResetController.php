<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => mb_strtolower((string) $request->query('email'))]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'EMAIL' => ['required', 'email', 'max:150'],
            'TOKEN' => ['required', 'string', 'size:64'],
            'MATKHAU' => ['required', 'confirmed', Password::min(8)],
        ]);
        $email = mb_strtolower($data['EMAIL']);
        $user = User::query()->where('EMAIL', $email)->where('TRANGTHAI', 'active')->firstOrFail();

        $updated = DB::transaction(function () use ($data, $user): bool {
            $reset = DB::table('datlaimatkhau')->where('MANGUOIDUNG', $user->MANGUOIDUNG)
                ->whereNull('NGAYSUDUNG')->orderByDesc('MADATLAI')->lockForUpdate()->first();
            if (! $reset || now()->greaterThan($reset->NGAYHETHAN) || ! Hash::check($data['TOKEN'], $reset->TOKEN_HASH)) {
                return false;
            }
            $user->update(['MATKHAU' => $data['MATKHAU']]);
            DB::table('datlaimatkhau')->where('MADATLAI', $reset->MADATLAI)->update(['NGAYSUDUNG' => now()]);

            return true;
        });

        if (! $updated) {
            return back()->withErrors(['TOKEN' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.']);
        }

        return redirect()->route('login')->with('status', 'Mật khẩu đã được cập nhật. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}

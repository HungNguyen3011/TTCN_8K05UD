<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.verify-email', ['email' => mb_strtolower((string) $request->query('email'))]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'EMAIL' => ['required', 'email', 'max:150'],
            'OTP' => ['required', 'digits:6'],
        ]);
        $email = mb_strtolower($data['EMAIL']);

        $result = DB::transaction(function () use ($email, $data): string {
            $otp = DB::table('otp_email')->where('EMAIL', $email)->where('TRANGTHAI', 'CHO_XAC_THUC')
                ->orderByDesc('MAOTP')->lockForUpdate()->first();
            if (! $otp || now()->greaterThan($otp->NGAYHETHAN)) {
                if ($otp) {
                    DB::table('otp_email')->where('MAOTP', $otp->MAOTP)->update(['TRANGTHAI' => 'HET_HAN']);
                }

                return 'expired';
            }
            if ((int) $otp->SOLANSAI >= 5) {
                DB::table('otp_email')->where('MAOTP', $otp->MAOTP)->update(['TRANGTHAI' => 'KHOA']);

                return 'locked';
            }
            if (! Hash::check($data['OTP'], $otp->MAOTP_HASH)) {
                $attempts = (int) $otp->SOLANSAI + 1;
                DB::table('otp_email')->where('MAOTP', $otp->MAOTP)->update([
                    'SOLANSAI' => $attempts,
                    'TRANGTHAI' => $attempts >= 5 ? 'KHOA' : 'CHO_XAC_THUC',
                ]);

                return $attempts >= 5 ? 'locked' : 'invalid';
            }

            $user = User::query()->where('EMAIL', $email)->lockForUpdate()->first();
            if (! $user) {
                return 'missing';
            }
            DB::table('otp_email')->where('MAOTP', $otp->MAOTP)->update(['TRANGTHAI' => 'DA_XAC_THUC']);
            $user->update(['NGAYXACTHUC' => now(), 'TRANGTHAI' => 'active']);

            return 'verified';
        });

        if ($result !== 'verified') {
            $message = match ($result) {
                'locked' => 'Mã OTP đã bị khóa sau 5 lần nhập sai. Hãy gửi mã mới.',
                'invalid' => 'Mã OTP không đúng. Bạn còn số lần thử trước khi mã bị khóa.',
                'missing' => 'Không tìm thấy tài khoản cần xác minh.',
                default => 'Mã OTP đã hết hạn hoặc không còn hiệu lực. Hãy gửi mã mới.',
            };

            return back()->withErrors(['OTP' => $message])->withInput($request->only('EMAIL'));
        }

        $user = User::query()->where('EMAIL', $email)->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'Email đã được xác minh. Tài khoản của bạn đã được kích hoạt.');
    }

    public function resend(Request $request): RedirectResponse
    {
        if (config('mail.default') !== 'smtp') {
            return back()->withErrors(['OTP' => 'Hiện chưa thể gửi mã xác minh. Vui lòng thử lại sau.'])->withInput($request->only('EMAIL'));
        }
        $data = $request->validate(['EMAIL' => ['required', 'email', 'max:150']]);
        $email = mb_strtolower($data['EMAIL']);
        $user = User::query()->where('EMAIL', $email)->where('TRANGTHAI', 'pending')->first();
        if (! $user) {
            return back()->with('status', 'Nếu tài khoản đang chờ xác minh, mã mới sẽ được gửi đến email đã đăng ký.');
        }
        $lastSent = DB::table('otp_email')->where('EMAIL', $email)->max('NGAYGUIGAN');
        if ($lastSent && now()->diffInSeconds($lastSent) < 60) {
            return back()->withErrors(['OTP' => 'Vui lòng chờ 60 giây trước khi yêu cầu gửi mã mới.']);
        }
        try {
            $code = (string) random_int(100000, 999999);
            $now = now();
            DB::table('otp_email')->where('EMAIL', $email)->where('TRANGTHAI', 'CHO_XAC_THUC')->update(['TRANGTHAI' => 'HET_HAN']);
            DB::table('otp_email')->insert([
                'EMAIL' => $email, 'MAOTP_HASH' => Hash::make($code),
                'SOLANSAI' => 0, 'NGAYGUIGAN' => $now, 'NGAYHETHAN' => $now->copy()->addMinutes(5),
                'TRANGTHAI' => 'CHO_XAC_THUC', 'NGAYTAO' => $now,
            ]);
            Mail::raw("Mã xác minh Bếp Nhà của bạn là {$code}. Mã có hiệu lực trong 5 phút.", function ($message) use ($email): void {
                $message->to($email)->subject('Mã xác minh tài khoản Bếp Nhà');
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['OTP' => 'Chưa thể gửi email xác minh. Vui lòng thử lại sau.']);
        }

        return back()->with('status', 'Mã xác minh mới đã được gửi. Mã trước đó không còn hiệu lực.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'HOTEN' => ['required', 'string', 'max:100'],
            'EMAIL' => ['required', 'email', 'max:150', 'unique:nguoidung,EMAIL'],
            'MATKHAU' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);
        $email = mb_strtolower($data['EMAIL']);

        $user = DB::transaction(function () use ($data, $email): User {
            $user = User::query()->create([
                'HOTEN' => $data['HOTEN'],
                'EMAIL' => $email,
                'MATKHAU' => $data['MATKHAU'],
                'TRANGTHAI' => 'pending',
            ]);
            $memberRole = Role::query()->where('TENVAITRO', 'member')->firstOrFail();
            $user->roles()->attach($memberRole->MAVAITRO, ['TRANGTHAI' => 'ACTIVE', 'NGAYGAN' => now()]);

            return $user;
        });

        try {
            $this->sendOtp($email, $request);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('verification.notice', ['email' => $email])
                ->withErrors(['EMAIL' => 'Tài khoản đã được tạo nhưng email xác minh chưa gửi được. Vui lòng thử gửi lại mã sau.']);
        }

        return redirect()->route('verification.notice', ['email' => $email])
            ->with('status', 'Tài khoản đã được tạo. Nhập mã xác minh gửi đến email để hoàn tất đăng ký.');
    }

    private function sendOtp(string $email, Request $request): void
    {
        if (config('mail.default') !== 'smtp') {
            throw new \RuntimeException('SMTP delivery is not enabled.');
        }
        $code = (string) random_int(100000, 999999);
        $now = now();
        DB::table('otp_email')->where('EMAIL', $email)->where('TRANGTHAI', 'CHO_XAC_THUC')->update(['TRANGTHAI' => 'HET_HAN']);
        DB::table('otp_email')->insert([
            'EMAIL' => $email,
            'MAOTP_HASH' => Hash::make($code),
            'SOLANSAI' => 0,
            'NGAYGUIGAN' => $now,
            'NGAYHETHAN' => $now->copy()->addMinutes(5),
            'TRANGTHAI' => 'CHO_XAC_THUC',
            'NGAYTAO' => $now,
        ]);
        Mail::raw("Mã xác minh Bếp Nhà của bạn là {$code}. Mã có hiệu lực trong 5 phút.", function ($message) use ($email): void {
            $message->to($email)->subject('Mã xác minh tài khoản Bếp Nhà');
        });
    }
}

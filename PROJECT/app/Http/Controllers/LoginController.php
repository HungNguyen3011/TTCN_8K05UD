<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function create()
    {
        return view('login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'EMAIL' => ['required', 'email', 'max:150'],
            'MATKHAU' => ['required', 'string'],
        ], [
            'EMAIL.required' => 'Vui lòng nhập email',
            'EMAIL.email' => 'Email không hợp lệ',
            'MATKHAU.required' => 'Vui lòng nhập mật khẩu',
        ]);

        $credentials['EMAIL'] = mb_strtolower($credentials['EMAIL']);

        $loggedIn = auth()->attempt([
            'EMAIL' => $credentials['EMAIL'],
            'password' => $credentials['MATKHAU'],
        ]);
        if (! $loggedIn) {
            return back()
                ->withErrors(['EMAIL' => 'Thông tin đăng nhập không chính xác.'])
                ->onlyInput('EMAIL');
        }

        $accountStatus = auth()->user()->TRANGTHAI;
        if (! in_array($accountStatus, ['active', 'inactive'], true)) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($accountStatus === 'pending') {
                $request->session()->put('pending_email_verification', $credentials['EMAIL']);

                return redirect()->route('verification.notice', ['email' => $credentials['EMAIL']])
                    ->with('status', 'Tài khoản đang chờ xác minh. Bạn có thể yêu cầu gửi lại mã.');
            }

            return back()
                ->withErrors(['EMAIL' => 'Tài khoản chưa hoàn tất xác minh email.'])
                ->onlyInput('EMAIL');
        }

        $request->session()->regenerate();

        $redirect = redirect()->intended(route('home'));
        if ($accountStatus === 'inactive') {
            return $redirect->with('account_locked_notice', 'Tài khoản đang bị khóa. Bạn chỉ có thể xem công thức cho đến khi Admin mở khóa.');
        }

        return $redirect;
    }

    public function destroy(Request $request)
    {
        auth()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

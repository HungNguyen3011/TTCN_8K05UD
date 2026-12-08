<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Xác minh email | Bếp Nhà</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="auth-page"><main class="auth-card auth-card-compact auth-otp-card">
    <a class="brand auth-brand" href="{{ route('home') }}"><span class="brand-mark">B</span><span>BẾP NHÀ</span></a>
    <p class="eyebrow">BẢO MẬT TÀI KHOẢN</p><h1>Xác minh email</h1>
    <p class="auth-description">Nhập mã 6 chữ số đã gửi đến email để hoàn tất đăng ký.</p>
    @if(session('status'))<div class="auth-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif
    <form class="auth-form" method="POST" action="{{ route('verification.verify') }}">@csrf<label for="verify-email">Email</label><input id="verify-email" type="email" name="EMAIL" value="{{ old('EMAIL', $email) }}" required autocomplete="email"><label for="OTP">Mã xác minh</label><input id="OTP" name="OTP" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Nhập mã 6 số" required><button type="submit">Xác minh email</button></form>
    <div class="auth-form-divider"><span>Chưa nhận được mã?</span></div>
    <form class="auth-form auth-resend-form" method="POST" action="{{ route('verification.resend') }}">@csrf<label for="resend-email">Email đăng ký</label><input id="resend-email" type="email" name="EMAIL" value="{{ old('EMAIL', $email) }}" required autocomplete="email"><button class="button-secondary" type="submit">Gửi lại mã xác minh</button></form>
    <p class="auth-card-footer"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
</main></body></html>

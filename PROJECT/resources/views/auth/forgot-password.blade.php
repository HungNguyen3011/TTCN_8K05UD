<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Quên mật khẩu | Bếp Nhà</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="auth-page"><main class="auth-card auth-card-compact">
    <a class="brand auth-brand" href="{{ route('home') }}"><span class="brand-mark">B</span><span>BẾP NHÀ</span></a>
    <p class="eyebrow">KHÔI PHỤC TÀI KHOẢN</p><h1>Quên mật khẩu?</h1>
    <p class="auth-description">Nhập email tài khoản. Chúng tôi sẽ gửi liên kết để bạn đặt mật khẩu mới.</p>
    @if(session('status'))<div class="auth-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif
    <form class="auth-form" method="POST" action="{{ route('password.email') }}">@csrf<label for="EMAIL">Email tài khoản</label><input id="EMAIL" type="email" name="EMAIL" value="{{ old('EMAIL') }}" required maxlength="150" autocomplete="email" placeholder="email@example.com"><button type="submit">Gửi liên kết đặt lại mật khẩu</button></form>
    <p class="auth-card-footer"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
</main></body></html>

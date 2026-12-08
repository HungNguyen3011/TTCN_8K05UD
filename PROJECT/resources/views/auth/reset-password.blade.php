<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đặt lại mật khẩu | Bếp Nhà</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="auth-page"><main class="auth-card auth-card-compact">
    <a class="brand auth-brand" href="{{ route('home') }}"><span class="brand-mark">B</span><span>BẾP NHÀ</span></a>
    <p class="eyebrow">KHÔI PHỤC TÀI KHOẢN</p><h1>Đặt mật khẩu mới</h1>
    <p class="auth-description">Chọn mật khẩu mới để tiếp tục sử dụng tài khoản.</p>
    @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif
    <form class="auth-form" method="POST" action="{{ route('password.reset') }}">@csrf<input type="hidden" name="TOKEN" value="{{ $token }}"><label for="EMAIL">Email</label><input id="EMAIL" type="email" name="EMAIL" value="{{ old('EMAIL', $email) }}" required autocomplete="email"><label for="MATKHAU">Mật khẩu mới</label><input id="MATKHAU" type="password" name="MATKHAU" required minlength="8" autocomplete="new-password"><label for="MATKHAU_confirmation">Nhập lại mật khẩu mới</label><input id="MATKHAU_confirmation" type="password" name="MATKHAU_confirmation" required minlength="8" autocomplete="new-password"><button type="submit">Cập nhật mật khẩu</button></form>
    <p class="auth-card-footer"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
</main></body></html>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page auth-login-page">
    <main class="auth-login-layout">
        <section class="auth-card auth-login-card">
            <a class="brand auth-brand" href="{{ route('home') }}"><span class="brand-mark">B</span><span>BẾP NHÀ</span></a>
            <p class="eyebrow">CHÀO MỪNG BẠN TRỞ LẠI</p>
            <h2>Đăng nhập</h2>
            <p class="auth-description">Đăng nhập để lưu món yêu thích và chia sẻ công thức.</p>
            @if(session('status'))<div class="auth-success" role="status">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="auth-error" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login.store') }}" class="auth-form">
                @csrf
                <label for="EMAIL">Email</label><input id="EMAIL" type="email" name="EMAIL" value="{{ old('EMAIL') }}" placeholder="email@example.com" autocomplete="username" required>
                <label for="MATKHAU">Mật khẩu</label><input id="MATKHAU" type="password" name="MATKHAU" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                <a class="auth-forgot-link" href="{{ route('password.request') }}">Quên mật khẩu?</a>
                <button type="submit">Đăng nhập</button>
            </form>
            <p class="auth-register-prompt">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
        </section>

        <section class="auth-story-card">
            <img src="{{ asset('images/auth/family-cooking.png') }}" loading="lazy" alt="Hai thế hệ trong gia đình cùng chuẩn bị bữa ăn">
            <div class="auth-story-copy">
                <p class="eyebrow">BẾP NHÀ · GÓC BẾP CỘNG ĐỒNG</p>
                <h1>Cùng nhau làm nên những bữa ăn ngon</h1>
                <p>Đăng nhập để lưu món yêu thích, chia sẻ công thức và khám phá cùng cộng đồng BẾP NHÀ.</p>
            </div>
        </section>
    </main>
</body>
</html>

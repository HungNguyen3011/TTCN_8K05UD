<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Công thức đã lưu | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('partials.header')
    <main class="container recipe-section admin-page">
        <div class="page-heading"><p class="eyebrow">TÀI KHOẢN</p><h1>Công thức đã lưu</h1><p class="admin-page-description">Những món bạn đánh dấu để tìm lại sau.</p></div>
        <div class="recipe-grid">
            @forelse ($recipes as $recipe)
                <article class="recipe-card">
                    <a href="{{ route('recipes.show', $recipe) }}">
                        @if ($recipe->HINHANH)<img class="recipe-image" src="{{ asset($recipe->HINHANH) }}" alt="Ảnh {{ $recipe->TENCONGTHUC }}">@else<div class="recipe-image-placeholder">Chưa có ảnh</div>@endif
                        <div class="recipe-content"><p>{{ $recipe->category?->TENDANHMUC }}</p><h2>{{ $recipe->TENCONGTHUC }}</h2><p>{{ $recipe->MOTA ?: 'Chưa có mô tả.' }}</p><p>{{ $recipe->THOIGIANAU ?? '—' }} phút · {{ $recipe->DOKHO ?? 'Chưa cập nhật độ khó' }}</p></div>
                    </a>
                </article>
            @empty
                <p class="empty-state">Danh sách đã lưu đang trống.</p>
            @endforelse
        </div>
        {{ $recipes->links() }}
    </main>
</body>
</html>

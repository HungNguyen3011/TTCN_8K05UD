<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bếp Nhà | Công thức ngon mỗi ngày</title>
    @include('partials.recipe-morph')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="home-page">
    @include('partials.header', ['navigationCategories' => $categories])
    <main class="home-main">
        @if (session('status'))<p class="container home-flash" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <div class="container home-flash is-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <section class="container home-hero">
            <div class="home-hero-copy">
                <p class="eyebrow">GÓC BẾP CỘNG ĐỒNG</p>
                <h1>Nấu ngon mỗi ngày, cùng nhau chia sẻ.</h1>
                <p class="home-hero-description">Tìm công thức theo tên món hoặc nguyên liệu bạn có sẵn.</p>
                <strong class="home-search-label">Hôm nay bạn muốn nấu gì?</strong>
                <form id="bo-loc" class="home-search-form" action="{{ route('home') }}#cong-thuc" method="GET">
                    @if ($showAll)<input type="hidden" name="all" value="1">@endif
                    <label class="home-search-input"><svg class="home-search-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tên món hoặc nguyên liệu..." aria-label="Tên món hoặc nguyên liệu"></label>
                    <label class="home-category-select"><span class="sr-only">Danh mục</span><select name="category"><option value="">Tất cả danh mục</option>@foreach ($categories as $category)<option value="{{ $category->MADANHMUC }}" @selected(($filters['category'] ?? '') == $category->MADANHMUC)>{{ $category->TENDANHMUC }}</option>@endforeach</select></label>
                    <button type="submit">Tìm công thức</button>
                    <details class="home-more-filters" @if (($filters['max_time'] ?? '') || ($filters['difficulty'] ?? '')) open @endif>
                        <summary>Bộ lọc nâng cao</summary>
                        <div>
                            <label>Thời gian tối đa (phút)<input type="number" name="max_time" min="1" value="{{ $filters['max_time'] ?? '' }}" placeholder="Ví dụ: 30"></label>
                            <label>Độ khó<select name="difficulty"><option value="">Tất cả</option><option value="Dễ" @selected(($filters['difficulty'] ?? '') === 'Dễ')>Dễ</option><option value="Trung bình" @selected(($filters['difficulty'] ?? '') === 'Trung bình')>Trung bình</option><option value="Khó" @selected(($filters['difficulty'] ?? '') === 'Khó')>Khó</option></select></label>
                        </div>
                    </details>
                    @if (($filters['q'] ?? '') || ($filters['category'] ?? '') || ($filters['max_time'] ?? '') || ($filters['difficulty'] ?? ''))
                        <a class="home-clear-filters" href="{{ route('home') }}">Xóa lọc</a>
                    @endif
                </form>
            </div>
            <img class="home-hero-image" src="{{ asset('images/recipes/canh-rau-cu-tom.png') }}" alt="Bát canh rau củ nấu tôm trên bàn ăn gia đình">
        </section>

        <section class="container home-section" id="cong-thuc">
            <div class="home-section-heading">
                <h2>{{ $showAll ? 'Tất cả công thức' : ($hasFilters ? 'Kết quả công thức' : 'Gợi ý hôm nay') }}</h2>
                @if ($showAll)
                    <a href="{{ route('home') }}">Gợi ý hôm nay</a>
                @elseif (!$hasFilters)
                    <a href="{{ route('home', array_merge(request()->query(), ['all' => 1])) }}#cong-thuc">Xem tất cả</a>
                @else
                    <span class="home-result-count">{{ $recipes->total() }} công thức</span>
                @endif
            </div>
            <div class="{{ !$showAll && !$hasFilters ? 'home-recipe-carousel' : 'home-recipe-results' }}" @if (!$showAll && !$hasFilters) data-recipe-carousel @endif>
                @if (!$showAll && !$hasFilters)
                    <button class="home-carousel-arrow" type="button" data-carousel-prev aria-label="Xem công thức trước" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
                @endif
                <div class="home-recipe-grid" data-recipe-track>
                    @forelse ($recipes as $recipe)
                        <article class="home-recipe-card">
                            <div class="home-recipe-image-wrap">
                                <a href="{{ route('recipes.show', $recipe) }}" aria-label="Xem {{ $recipe->TENCONGTHUC }}">
                                    @if ($recipe->HINHANH)<img class="home-recipe-image" data-recipe-morph-image="{{ route('recipes.show', $recipe, false) }}" src="{{ str_starts_with($recipe->HINHANH, 'storage/') ? route('recipes.image', $recipe->MACONGTHUC, false) : asset($recipe->HINHANH) }}" alt="{{ $recipe->TENCONGTHUC }}" loading="lazy">@else<div class="home-recipe-image home-recipe-image-empty">Chưa có ảnh</div>@endif
                                </a>
                                <span class="home-recipe-tag">{{ $recipe->category?->TENDANHMUC ?? 'Công thức' }}</span>
                                @auth
                                    @if (auth()->user()->TRANGTHAI === 'active')
                                        <form class="home-favorite-form" method="POST" action="{{ route('recipes.favorite', $recipe) }}">@csrf<button type="submit" class="home-favorite-button {{ $recipe->DADANHDAU ? 'is-active' : '' }}" aria-label="{{ $recipe->DADANHDAU ? 'Bỏ lưu '.$recipe->TENCONGTHUC : 'Lưu '.$recipe->TENCONGTHUC }}" title="{{ $recipe->DADANHDAU ? 'Bỏ lưu' : 'Lưu công thức' }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg></button></form>
                                    @endif
                                @else
                                    <a class="home-favorite-button home-favorite-link" href="{{ route('login') }}" aria-label="Đăng nhập để lưu {{ $recipe->TENCONGTHUC }}" title="Đăng nhập để lưu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg></a>
                                @endauth
                            </div>
                            <div class="home-recipe-copy">
                                <h3><a href="{{ route('recipes.show', $recipe) }}">{{ $recipe->TENCONGTHUC }}</a></h3>
                                <p class="home-recipe-meta">Bởi {{ $recipe->author?->HOTEN ?? 'Thành viên Bếp Nhà' }} · {{ $recipe->THOIGIANAU ?? '—' }} phút</p>
                                <p class="home-recipe-rating">
                                    @if ($recipe->LUOTDANHGIA)<span aria-label="{{ number_format($recipe->DIEMTRUNGBINH, 1) }} trên 5 sao">{{ str_repeat('★', (int) round($recipe->DIEMTRUNGBINH)) }} {{ number_format($recipe->DIEMTRUNGBINH, 1) }} · {{ $recipe->LUOTDANHGIA }}</span>@else<span class="home-no-rating">Chưa có đánh giá</span>@endif
                                </p>
                            </div>
                        </article>
                    @empty
                        <p class="empty-state">Không tìm thấy công thức phù hợp. Thử đổi từ khóa hoặc bộ lọc.</p>
                    @endforelse
                </div>
                @if (!$showAll && !$hasFilters)
                    <button class="home-carousel-arrow" type="button" data-carousel-next aria-label="Xem thêm công thức"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                @endif
            </div>
            @if ($showAll || $hasFilters){{ $recipes->links() }}@endif
        </section>

        <section class="container home-section home-topic-section">
            <div class="home-section-heading"><h2>Khám phá theo danh mục</h2></div>
            <div class="home-topic-grid">
                @forelse ($categories as $category)
                    <a class="home-topic-card" href="{{ route('home', ['category' => $category->MADANHMUC]) }}"><strong>{{ $category->TENDANHMUC }}</strong><span>{{ $category->MOTA ?: 'Khám phá các món thuộc danh mục này.' }}</span></a>
                @empty
                    <p class="muted-label">Danh mục sẽ được cập nhật sớm.</p>
                @endforelse
            </div>
        </section>
    </main>

    @php($buildCommit = config('app.build_commit'))
    @if (is_string($buildCommit) && preg_match('/^[0-9a-f]{40}$/D', $buildCommit) === 1)
        <footer style="padding: 12px 16px 20px; text-align: center; color: #6b7280; font-size: 0.6875rem;">
            ID: <code>{{ substr($buildCommit, 0, 7) }}</code>
        </footer>
    @endif
</body>
</html>

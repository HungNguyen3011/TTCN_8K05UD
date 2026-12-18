<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $version->TENCONGTHUC }} | Bếp Nhà</title>
    @if ($version->HINHANH)<link rel="preload" as="image" href="{{ str_starts_with($version->HINHANH, 'storage/') ? route('recipes.image', $recipe, false) : asset($version->HINHANH) }}">@endif
    @include('partials.recipe-morph')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-page recipe-detail-page">
    @include('partials.header')
    <main class="container recipe-detail-main">
        @if (session('status'))<p class="notice-success" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="notice-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <div class="recipe-detail-layout">
            <div class="recipe-detail-primary">
                <nav class="recipe-breadcrumb" aria-label="Đường dẫn">
                    <a href="{{ route('home') }}">Khám phá</a><span>/</span>
                    @if ($version->category)<a href="{{ route('home', ['category' => $version->MADANHMUC]) }}">{{ $version->category->TENDANHMUC }}</a><span>/</span>@endif
                    <span aria-current="page">Chi tiết công thức</span>
                </nav>

                <article class="recipe-summary-card">
                    <header class="recipe-summary-heading">
                        <h1>{{ $version->TENCONGTHUC }}</h1>
                        <p>{{ $version->MOTA ?: 'Chưa có mô tả cho công thức này.' }}</p>
                    </header>
                    @if ($version->HINHANH)
                        <img class="recipe-detail-image" data-recipe-morph-detail="{{ route('home', [], false) }}" data-recipe-morph-image="{{ route('recipes.show', $recipe, false) }}" src="{{ str_starts_with($version->HINHANH, 'storage/') ? route('recipes.image', $recipe, false) : asset($version->HINHANH) }}" alt="{{ $version->TENCONGTHUC }}">
                    @else
                        <div class="recipe-detail-image recipe-detail-image-empty" role="img" aria-label="Chưa có ảnh minh họa">Chưa có ảnh minh họa</div>
                    @endif
                    <div class="recipe-facts" aria-label="Thông tin công thức">
                        <div><span>Thời gian</span><strong>{{ $version->THOIGIANAU ? $version->THOIGIANAU.' phút' : 'Chưa cập nhật' }}</strong></div>
                        <div><span>Độ khó</span><strong>{{ $version->DOKHO ?: 'Chưa cập nhật' }}</strong></div>
                        <div><span>Danh mục</span><strong>{{ $version->category?->TENDANHMUC ?? 'Chưa phân loại' }}</strong></div>
                    </div>
                    @auth
                        @if (auth()->user()->TRANGTHAI === 'active')
                        <div class="recipe-detail-actions">
                            @if ((int) auth()->user()->MANGUOIDUNG === (int) $recipe->MANGUOIDUNG)
                                <a class="recipe-detail-button is-secondary" href="{{ route('recipes.edit', $recipe) }}">Chỉnh sửa</a>
                            @endif
                            <form class="favorite-form" method="POST" action="{{ route('recipes.favorite', $recipe) }}">
                                @csrf
                                <button class="recipe-detail-button is-secondary" type="submit">{{ $isFavorite ? 'Đã lưu' : '♡ Lưu công thức' }}</button>
                            </form>
                            <a class="recipe-detail-button" href="#danh-gia">☆ Đánh giá</a>
                        </div>
                        @if ((int) auth()->user()->MANGUOIDUNG !== (int) $recipe->MANGUOIDUNG)
                            <details class="recipe-report-control"><summary>Báo cáo công thức</summary><form method="POST" action="{{ route('recipes.report', $recipe) }}">@csrf<label>Lý do<select name="LYDO" required><option value="">Chọn lý do</option><option>Nội dung không phù hợp</option><option>Thông tin sai lệch</option><option>Spam hoặc quảng cáo</option><option>Khác</option></select></label><label>Thông tin bổ sung<textarea name="MOTA" maxlength="5000"></textarea></label><button type="submit">Gửi</button></form></details>
                        @endif
                        @endif
                    @else
                        <div class="recipe-detail-actions"><a class="recipe-detail-button is-secondary" href="{{ route('login') }}">Đăng nhập để lưu</a><a class="recipe-detail-button" href="#danh-gia">☆ Đánh giá</a></div>
                    @endauth
                </article>

                <section class="recipe-detail-panel ingredients-panel" aria-labelledby="ingredients-title">
                    <h2 id="ingredients-title">Nguyên liệu</h2>
                    @forelse ($version->ingredients as $item)
                        <div class="ingredient-line"><span class="ingredient-check" aria-hidden="true">○</span><span>{{ $item->TENNGUYENLIEU }}@if($item->SOLUONG || $item->DONVI) — {{ trim(($item->SOLUONG ?? '').' '.($item->DONVI ?? '')) }}@endif @if($item->GHICHU)<small>({{ $item->GHICHU }})</small>@endif</span></div>
                    @empty
                        <p class="muted-label">Chưa có danh sách nguyên liệu.</p>
                    @endforelse
                </section>
            </div>

            <div class="recipe-detail-secondary">
                <section class="recipe-author-card" aria-label="Thông tin người đăng">
                    <div class="recipe-author-avatar">{{ mb_strtoupper(mb_substr($recipe->author?->HOTEN ?? 'Bếp Nhà', 0, 2)) }}</div>
                    <div class="recipe-author-info"><strong>{{ $recipe->author?->HOTEN ?? 'Thành viên Bếp Nhà' }}</strong><span>Thành viên chia sẻ công thức</span></div>
                    <div class="recipe-author-rating">
                        @if ($ratingCount)
                            <span aria-label="{{ number_format((float) $averageRating, 1) }} trên 5 sao">☆ {{ str_repeat('★', (int) round((float) $averageRating)) }} {{ number_format((float) $averageRating, 1) }} · {{ $ratingCount }} lượt đánh giá</span>
                        @else
                            <span>☆ Chưa có lượt đánh giá</span>
                        @endif
                    </div>
                </section>

                <section class="recipe-detail-panel steps-panel" aria-labelledby="steps-title">
                    <h2 id="steps-title">Cách chế biến</h2>
                    @forelse ($version->steps as $step)
                        <article class="recipe-detail-step">
                            <span class="recipe-step-number">{{ str_pad((string) $step->THUTU, 2, '0', STR_PAD_LEFT) }}</span>
                            <div><h3>{{ $step->TIEUDE }}</h3><p>{{ $step->NOIDUNG }}</p>@if($step->HINHANH)<img class="recipe-detail-step-image" src="{{ str_starts_with($step->HINHANH, 'storage/') ? route('recipes.image', [$recipe, $step->MAPHIENBANBUOC], false) : asset($step->HINHANH) }}" alt="Minh họa {{ $step->TIEUDE }}">@endif</div>
                        </article>
                    @empty
                        <p class="muted-label">Các bước chế biến chưa được cập nhật.</p>
                    @endforelse
                </section>
            </div>
        </div>

        <div class="recipe-community-grid">
            <section class="recipe-detail-panel recipe-rating-panel" id="danh-gia" aria-labelledby="recipe-rating-heading">
                <h2 id="recipe-rating-heading">Đánh giá</h2>
                <p class="recipe-rating-summary">{{ $ratingCount ? number_format((float) $averageRating, 1).' / 5 · '.$ratingCount.' lượt đánh giá' : 'Chưa có lượt đánh giá. Hãy là người đầu tiên chia sẻ cảm nhận.' }}</p>
                @auth
                    @if (auth()->user()->TRANGTHAI === 'active')
                        <form class="rating-form" method="POST" action="{{ route('recipes.rate', $recipe) }}">
                            @csrf
                            <p class="rating-prompt" id="recipe-rating-prompt">Bạn cảm thấy thế nào về công thức này?</p>
                            <div class="rating-stars" role="radiogroup" aria-labelledby="recipe-rating-prompt" data-rating-group>
                                @for ($score = 1; $score <= 5; $score++)
                                    <label class="rating-star" data-rating-score="{{ $score }}"><input type="radio" name="SODIEM" value="{{ $score }}" aria-label="{{ $score }} sao" data-rating-input required @checked((int) old('SODIEM', $userRating) === $score)><span aria-hidden="true">★</span></label>
                                @endfor
                            </div>
                            <button type="submit">Gửi đánh giá</button>
                        </form>
                    @endif
                @else
                    <p><a href="{{ route('login') }}">Đăng nhập</a> để đánh giá công thức.</p>
                @endauth
            </section>

            <section class="recipe-detail-panel recipe-comments-panel" aria-labelledby="comments-title">
                <h2 id="comments-title">Bình luận</h2>
                @auth
                    @if (auth()->user()->TRANGTHAI === 'active')
                        <form method="POST" action="{{ route('recipes.comment', $recipe) }}" class="recipe-comment-form">@csrf<label class="sr-only" for="recipe-comment">Viết bình luận</label><textarea id="recipe-comment" name="NOIDUNG" placeholder="Viết bình luận..." required maxlength="5000">{{ old('NOIDUNG') }}</textarea><button type="submit">Bình luận</button></form>
                    @endif
                @endauth
                <div class="recipe-comment-list">
                    @forelse ($comments as $comment)
                        <article class="recipe-comment"><div><strong>{{ $comment->HOTEN }}</strong><time>{{ \Illuminate\Support\Carbon::parse($comment->NGAYTAO)->format('d/m/Y H:i') }}</time></div><p>{{ $comment->NOIDUNG }}</p>
                            @auth
                                @if (auth()->user()->TRANGTHAI === 'active' && (int) auth()->user()->MANGUOIDUNG !== (int) $comment->MANGUOIDUNG)
                                    <details class="recipe-report-control comment-report-control"><summary>Báo cáo</summary><form method="POST" action="{{ route('comments.report', $comment->MABINHLUAN) }}">@csrf<label>Lý do<select name="LYDO" required><option value="">Chọn lý do</option><option>Nội dung không phù hợp</option><option>Spam hoặc quảng cáo</option><option>Xúc phạm</option><option>Khác</option></select></label><label>Thông tin bổ sung<textarea name="MOTA" maxlength="5000"></textarea></label><button type="submit">Gửi báo cáo</button></form></details>
                                @endif
                            @endauth
                        </article>
                    @empty
                        <p class="muted-label">Chưa có bình luận.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </main>
</body>
</html>

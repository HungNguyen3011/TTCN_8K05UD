<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang cá nhân | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@include('partials.header')

<main class="container profile-page">
    <aside class="profile-sidebar" aria-label="Điều hướng trang cá nhân">
        <section class="profile-identity">
            @if($user->ANHDAIDIEN)
                <img class="profile-avatar" src="{{ asset($user->ANHDAIDIEN) }}" alt="Ảnh đại diện {{ $user->HOTEN }}">
            @else
                <span class="profile-avatar profile-avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->HOTEN, 0, 1)) }}</span>
            @endif
            <div class="profile-identity-copy">
                <h2>{{ $user->HOTEN }}</h2>
                <p>Thành viên từ {{ $user->NGAYTAO ? \Illuminate\Support\Carbon::parse($user->NGAYTAO)->year : '—' }}</p>
            </div>
            <a class="profile-edit-button" href="{{ route('profile.edit', ['tab' => 'info']) }}">Chỉnh sửa hồ sơ</a>
        </section>

        <nav class="profile-side-nav">
            <a class="{{ $activeTab === 'info' ? 'is-active' : '' }}" href="{{ route('profile.edit', ['tab' => 'info']) }}">Thông tin cá nhân</a>
            <a class="{{ $activeTab === 'recipes' ? 'is-active' : '' }}" href="{{ route('profile.edit', ['tab' => 'recipes']) }}">Công thức của tôi</a>
            <a href="{{ route('favorites.index') }}">Công thức yêu thích</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Đăng xuất</button>
            </form>
        </nav>
    </aside>

    <section class="profile-content">
        @if($activeTab === 'recipes')
            <div class="profile-content-heading">
                <h1>Trang cá nhân</h1>
                <a class="profile-publish-button" href="{{ route('recipes.create') }}"><span aria-hidden="true">＋</span> Đăng công thức</a>
            </div>

            @if(session('status'))<p class="profile-flash" role="status">{{ session('status') }}</p>@endif
            @if($errors->any())<div class="profile-errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

            <nav class="profile-recipe-tabs" aria-label="Lọc công thức theo trạng thái">
                <a class="{{ $status === 'all' ? 'is-active' : '' }}" href="{{ route('profile.edit', ['tab' => 'recipes', 'status' => 'all']) }}">Tất cả <span>{{ $recipeCounts['all'] }}</span></a>
                <a class="{{ $status === 'DA_DUYET' ? 'is-active' : '' }}" href="{{ route('profile.edit', ['tab' => 'recipes', 'status' => 'DA_DUYET']) }}">Đã duyệt <span>{{ $recipeCounts['DA_DUYET'] }}</span></a>
                <a class="{{ $status === 'CHO_DUYET' ? 'is-active' : '' }}" href="{{ route('profile.edit', ['tab' => 'recipes', 'status' => 'CHO_DUYET']) }}">Chờ duyệt <span>{{ $recipeCounts['CHO_DUYET'] }}</span></a>
                <a class="{{ $status === 'TU_CHOI' ? 'is-active' : '' }}" href="{{ route('profile.edit', ['tab' => 'recipes', 'status' => 'TU_CHOI']) }}">Bị từ chối <span>{{ $recipeCounts['TU_CHOI'] }}</span></a>
            </nav>

            <div class="profile-recipe-list">
                @forelse($recipes as $recipe)
                    @php
                        $recipeStatus = $recipe->TRANGTHAIPHIENBAN;
                        $statusLabel = ['DA_DUYET' => 'Đã duyệt', 'CHO_DUYET' => 'Chờ duyệt', 'TU_CHOI' => 'Bị từ chối'][$recipeStatus] ?? 'Chưa có phiên bản';
                        $canEdit = $recipeStatus === 'TU_CHOI' || ($recipeStatus === 'DA_DUYET' && (int) $recipe->MAPHIENBANCONGKHAI === (int) $recipe->MAPHIENBAN);
                        $sentAt = $recipe->NGAYGUI ?: $recipe->NGAYTAOCONGTHUC;
                    @endphp
                    <article class="profile-recipe-card">
                        @if($recipe->HINHANH)
                            <img class="profile-recipe-image" src="{{ str_starts_with($recipe->HINHANH, 'storage/') ? route('recipes.owned-image', $recipe->MACONGTHUC, false) : asset($recipe->HINHANH) }}" alt="Ảnh {{ $recipe->TENCONGTHUC }}" loading="lazy">
                        @else
                            <div class="profile-recipe-image profile-recipe-image-empty" aria-label="Công thức chưa có ảnh"><span>Chưa có ảnh</span></div>
                        @endif
                        <div class="profile-recipe-copy">
                            <h2>
                                @if($recipe->MAPHIENBANCONGKHAI)<a href="{{ route('recipes.show', $recipe->MACONGTHUC) }}">{{ $recipe->TENCONGTHUC ?? 'Công thức' }}</a>
                                @else{{ $recipe->TENCONGTHUC ?? 'Công thức' }}@endif
                            </h2>
                            <p class="profile-recipe-meta">Đăng ngày {{ $sentAt ? \Illuminate\Support\Carbon::parse($sentAt)->format('d/m/Y') : '—' }} · {{ $recipe->LUOTLUU }} lượt lưu</p>
                            <span class="profile-status-badge status-{{ strtolower($recipeStatus ?? 'inactive') }}">{{ $statusLabel }}</span>
                            @if($recipeStatus === 'TU_CHOI' && $recipe->LYDOTUCHOI)<p class="profile-rejection-reason">{{ $recipe->LYDOTUCHOI }}</p>@endif
                        </div>
                        <div class="profile-recipe-actions">
                            @if($canEdit)<a href="{{ route('recipes.edit', $recipe->MACONGTHUC) }}">Sửa</a>@endif
                            @if($recipe->MAPHIENBANCONGKHAI && $recipeStatus === 'DA_DUYET')
                                <form method="POST" action="{{ route('recipes.withdraw', $recipe->MACONGTHUC) }}" onsubmit="return confirm('Ẩn công thức khỏi trang công khai? Nội dung và lịch sử vẫn được lưu.');">
                                    @csrf @method('DELETE')
                                    <button type="submit">Ẩn bài</button>
                                </form>
                            @elseif($recipeStatus === 'CHO_DUYET')
                                <span class="profile-action-note">Đang chờ duyệt</span>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="profile-empty-state">Chưa có công thức trong mục này.</p>
                @endforelse
            </div>
            {{ $recipes->links() }}
        @else
            <div class="profile-content-heading"><h1>Thông tin cá nhân</h1></div>
            @if(session('status'))<p class="profile-flash" role="status">{{ session('status') }}</p>@endif
            @if($errors->any())<div class="profile-errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="profile-info-form">
                @csrf @method('PUT')
                @if($user->ANHDAIDIEN)<img class="profile-avatar profile-form-avatar" src="{{ asset($user->ANHDAIDIEN) }}" alt="Ảnh đại diện hiện tại">@endif
                <label>Họ và tên<input name="HOTEN" value="{{ old('HOTEN', $user->HOTEN) }}" required maxlength="100"></label>
                <label>Email<input value="{{ $user->EMAIL }}" readonly></label>
                <small>Email đã xác minh hiện chưa thể thay đổi.</small>
                <label>Ảnh đại diện<input type="file" name="ANHDAIDIEN" accept="image/jpeg,image/png,image/webp"></label>
                <small>JPG, PNG hoặc WebP · tối đa 8 MB</small>
                <button type="submit">Lưu thay đổi</button>
            </form>
        @endif
    </section>
</main>
</body>
</html>

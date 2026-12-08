<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Công thức của tôi | Bếp Nhà</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body>@include('partials.header')<main class="container recipe-section admin-page"><div class="page-heading"><p class="eyebrow">TÀI KHOẢN</p><h1>Công thức của tôi</h1><p class="admin-page-description">Theo dõi trạng thái duyệt, chỉnh sửa phiên bản và quản lý công thức đã đăng.</p></div>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@forelse($recipes as $recipe)
@php($versionStatusLabel = ['CHO_DUYET' => 'Đang chờ duyệt', 'DA_DUYET' => 'Đã duyệt', 'TU_CHOI' => 'Chưa được duyệt'][$recipe->TRANGTHAIPHIENBAN] ?? 'Chưa có phiên bản')
<article class="account-item-card"><div class="moderation-card-heading"><h2>{{ $recipe->TENCONGTHUC ?? 'Công thức' }}</h2><span class="status-badge status-{{ strtolower($recipe->TRANGTHAIPHIENBAN ?? 'inactive') }}">{{ $versionStatusLabel }}</span></div>
<p class="moderation-meta">Phiên bản {{ $recipe->SOVERSION ?? '—' }}</p>
@if($recipe->LYDOTUCHOI)<p>Lý do từ chối: {{ $recipe->LYDOTUCHOI }}</p>@endif
<div class="account-item-actions">@if($recipe->MAPHIENBANCONGKHAI)<a class="button-link" href="{{ route('recipes.show', $recipe->MACONGTHUC) }}">Xem công thức</a>@endif
@if($recipe->TRANGTHAIPHIENBAN === 'TU_CHOI' || ($recipe->TRANGTHAIPHIENBAN === 'DA_DUYET' && (int)$recipe->MAPHIENBANCONGKHAI === (int)$recipe->MAPHIENBAN))<a class="button-link" href="{{ route('recipes.edit', $recipe->MACONGTHUC) }}">Chỉnh sửa</a>@endif
@if($recipe->MAPHIENBANCONGKHAI && $recipe->TRANGTHAIPHIENBAN === 'DA_DUYET')<form method="POST" action="{{ route('recipes.withdraw', $recipe->MACONGTHUC) }}" onsubmit="return confirm('Ẩn bài khỏi trang công khai? Nội dung và lịch sử vẫn được lưu.');">@csrf @method('DELETE')<button class="button-secondary" type="submit">Ẩn bài</button></form>@elseif($recipe->TRANGTHAIPHIENBAN === 'DA_DUYET' && ! $recipe->MAPHIENBANCONGKHAI)<p>Đã gỡ khỏi trang công khai. Nội dung và lịch sử phiên bản vẫn được lưu.</p>@endif
</div>
</article>
@empty<p class="empty-state">Bạn chưa đăng công thức nào.</p>@endforelse{{ $recipes->links() }}</main></body></html>

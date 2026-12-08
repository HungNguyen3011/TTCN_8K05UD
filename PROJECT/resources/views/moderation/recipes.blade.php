<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kiểm duyệt công thức | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-page">
    @include('partials.header')
    <main class="container recipe-section admin-page v2-admin-page">
        <div class="page-heading"><p class="eyebrow">ĐIỀU PHỐI</p><h1>Kiểm duyệt công thức</h1><p class="admin-page-description">Công việc đang xử lý: {{ $activeCount }}/5 · Hạn xử lý: 24 giờ kể từ khi vào hàng đợi.</p></div>
<section class="v2-stat-grid" aria-label="Tổng quan hàng đợi">
            <article class="v2-stat-card"><span>Chờ nhận</span><strong>{{ number_format($queueCount) }}</strong></article>
            <article class="v2-stat-card"><span>Đang xử lý · bạn</span><strong>{{ number_format($activeCount) }}/5</strong></article>
            <article class="v2-stat-card {{ $overdueCount > 0 ? 'is-alert' : '' }}"><span>Quá hạn · toàn hệ thống</span><strong>{{ number_format($overdueCount) }}</strong></article>
        </section>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <div role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

        @forelse ($tasks as $task)
            <article class="moderation-card">
                @php($version = $task->version)
                @if ($version)
                    <div class="moderation-card-heading"><div><p class="eyebrow">CÔNG THỨC #{{ $version->MACONGTHUC }}</p><h2>{{ $version->TENCONGTHUC }}</h2></div><span class="status-badge status-{{ strtolower($task->TRANGTHAI) }}">{{ $task->TRANGTHAI === 'TRONG_HANG_DOI' ? 'Chờ nhận' : 'Đang xử lý' }}</span></div>
                    <p class="moderation-meta">Người đăng: {{ $version->author?->HOTEN ?? 'Không rõ' }} · Danh mục: {{ $version->category?->TENDANHMUC ?? '—' }}</p>
                    @if ($version->HINHANH)<img class="moderation-recipe-image" src="{{ asset($version->HINHANH) }}" alt="Ảnh {{ $version->TENCONGTHUC }}">@endif
                    <p>{{ $version->MOTA }}</p>
                    <p>{{ $version->THOIGIANAU }} phút · {{ $version->DOKHO }} · Hạn {{ $task->HANXULY?->format('d/m/Y H:i') }}</p>
                    <h3>Nguyên liệu</h3>
                    <ul>@foreach ($version->ingredients as $item)<li>{{ $item->TENNGUYENLIEU }} @if($item->SOLUONG) — {{ $item->SOLUONG }} {{ $item->DONVI }} @endif</li>@endforeach</ul>
                    <h3>Các bước</h3>
                    <ol class="moderation-steps">@foreach ($version->steps as $step)<li><strong>{{ $step->TIEUDE ?: 'Bước '.$step->THUTU }}</strong><p>{{ $step->NOIDUNG }}</p>@if($step->HINHANH)<img class="moderation-step-image" src="{{ asset($step->HINHANH) }}" alt="Ảnh minh họa: {{ $step->TIEUDE ?: 'Bước '.$step->THUTU }}">@endif</li>@endforeach</ol>
                @endif
                @if ($task->TRANGTHAI === 'TRONG_HANG_DOI')
                    <form class="moderation-actions" method="POST" action="{{ route('moderation.recipes.claim', $task->MACONGVIEC) }}">@csrf<button type="submit">Nhận xử lý</button></form>
                @else
                    <form class="moderation-actions" method="POST" action="{{ route('moderation.recipes.decide', $task->MACONGVIEC) }}">
                        @csrf
                        <label>Lý do (bắt buộc nếu từ chối)<textarea name="reason" maxlength="5000">{{ old('reason') }}</textarea></label>
                        <div class="form-button-row"><button name="decision" value="APPROVE" type="submit">Duyệt công thức</button><button class="button-secondary" name="decision" value="REJECT" type="submit">Từ chối</button></div>
                    </form>
                    <details class="moderation-return"><summary>Xin trả công việc</summary><form method="POST" action="{{ route('moderation.task-returns.request', $task->MACONGVIEC) }}">@csrf
                        <label>Lý do xin trả việc<textarea name="LYDO" required minlength="10" maxlength="5000"></textarea></label>
                        <button class="button-secondary" type="submit">Gửi yêu cầu</button>
                    </form></details>
                @endif
            </article>
        @empty
            <p class="empty-state">Hiện không có công thức cần bạn xử lý.</p>
        @endforelse
        {{ $tasks->links() }}
    </main>
</body>
</html>


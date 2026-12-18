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
        <nav class="v2-stat-grid" aria-label="Lọc hàng đợi kiểm duyệt công thức">
            <a class="v2-stat-card moderation-filter" href="{{ route('moderation.recipes', ['status' => 'waiting']) }}" @if ($filter === 'waiting') aria-current="page" @endif>
                <span>Chờ nhận</span><strong>{{ number_format($queueCount) }}</strong>
            </a>
            <a class="v2-stat-card moderation-filter" href="{{ route('moderation.recipes', ['status' => 'active']) }}" @if ($filter === 'active') aria-current="page" @endif>
                <span>Đang xử lý · bạn</span><strong>{{ number_format($activeRecipeCount) }}</strong>
            </a>
            <a class="v2-stat-card moderation-filter {{ $overdueCount > 0 ? 'is-alert' : '' }}" href="{{ route('moderation.recipes', ['status' => 'overdue']) }}" @if ($filter === 'overdue') aria-current="page" @endif>
                <span>Quá hạn · chưa nhận</span><strong>{{ number_format($overdueCount) }}</strong>
            </a>
        </nav>
        @if ($filter === 'overdue')
            <p class="moderation-meta">Công thức đã nhận quá hạn nằm trong mục Đang xử lý.</p>
        @elseif ($filter === 'active')
            <nav class="form-button-row" aria-label="Lọc công thức đang xử lý theo hạn">
                <a href="{{ route('moderation.recipes', ['status' => 'active']) }}" @if (! $activeOverdue) aria-current="page" @endif>Tất cả đang xử lý</a>
                <a href="{{ route('moderation.recipes', ['status' => 'active', 'late' => 1]) }}" @if ($activeOverdue) aria-current="page" @endif>Chỉ quá hạn</a>
            </nav>
        @endif
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <div role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

        @forelse ($tasks as $task)
            <article class="moderation-card">
                @php($version = $task->version)
                @php($claimed = $task->TRANGTHAI === 'DANG_XU_LY' && (int) $task->NGUOIXULY === (int) auth()->id())
                @if ($version)
                    <div class="moderation-card-heading">
                        <div>
                            @if ($claimed)<p class="eyebrow">CÔNG THỨC #{{ $version->MACONGTHUC }}</p>@endif
                            <h2>{{ $version->TENCONGTHUC }}</h2>
                        </div>
                        <span class="status-badge status-{{ strtolower($task->TRANGTHAI) }}">{{ $claimed ? 'Đang xử lý' : ($task->HANXULY?->isPast() ? 'Quá hạn' : 'Chờ nhận') }}</span>
                    </div>
                    <p class="moderation-meta">
                        Người đăng: {{ $version->author?->HOTEN ?? 'Không rõ' }}
                        @if ($claimed) · Danh mục: {{ $version->category?->TENDANHMUC ?? '—' }} @endif
                    </p>
                @endif
                @if ($version && $claimed)
                    @if ($version->HINHANH)
                        <a class="moderation-image-preview" href="{{ route('moderation.recipes.image', $task->MACONGVIEC) }}" target="_blank" rel="noopener">
                            <img class="moderation-recipe-image" src="{{ route('moderation.recipes.image', $task->MACONGVIEC) }}" alt="Ảnh {{ $version->TENCONGTHUC }}" loading="lazy">
                            <span>Mở ảnh món ăn đầy đủ</span>
                        </a>
                    @endif
                    <p>{{ $version->MOTA }}</p>
                    <p>
                        {{ $version->THOIGIANAU }} phút · {{ $version->DOKHO }} · Hạn {{ $task->HANXULY?->format('d/m/Y H:i') }}
                        @if ($task->HANXULY?->isPast()) <strong>· Quá hạn</strong> @endif
                    </p>
                    <h3>Nguyên liệu</h3>
                    <ul>@foreach ($version->ingredients as $item)<li>{{ $item->TENNGUYENLIEU }} @if($item->SOLUONG) — {{ $item->SOLUONG }} {{ $item->DONVI }} @endif</li>@endforeach</ul>
                    <h3>Các bước</h3>
                    <ol class="moderation-steps">
                        @foreach ($version->steps as $step)
                            <li>
                                <strong>{{ $step->TIEUDE ?: 'Bước '.$step->THUTU }}</strong>
                                <p>{{ $step->NOIDUNG }}</p>
                                @if ($step->HINHANH)
                                    <a class="moderation-image-preview" href="{{ route('moderation.recipes.image', [$task->MACONGVIEC, $step->MAPHIENBANBUOC]) }}" target="_blank" rel="noopener">
                                        <img class="moderation-step-image" src="{{ route('moderation.recipes.image', [$task->MACONGVIEC, $step->MAPHIENBANBUOC]) }}" alt="Ảnh minh họa: {{ $step->TIEUDE ?: 'Bước '.$step->THUTU }}" loading="lazy">
                                        <span>Mở ảnh bước {{ $step->THUTU }} đầy đủ</span>
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
                @if ($version && $task->TRANGTHAI === 'TRONG_HANG_DOI' && ! $task->HANXULY?->isPast())
                    <form class="moderation-actions" method="POST" action="{{ route('moderation.recipes.claim', $task->MACONGVIEC) }}">@csrf<button type="submit">Nhận xử lý</button></form>
                @elseif ($version && $claimed)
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
            <p class="empty-state">{{ match ($filter) {
                'active' => $activeOverdue ? 'Không có công thức đang xử lý nào quá hạn.' : 'Bạn chưa nhận công thức nào.',
                'overdue' => 'Không có công thức quá hạn.',
                default => 'Không có công thức chờ nhận.',
            } }}</p>
        @endforelse
        {{ $tasks->links() }}
    </main>
</body>
</html>


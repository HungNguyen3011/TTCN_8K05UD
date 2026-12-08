<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Xử lý báo cáo | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-page">
    @include('partials.header')
    <main class="container recipe-section admin-page v2-admin-page">
        <div class="page-heading"><p class="eyebrow">ĐIỀU PHỐI</p><h1>Xử lý báo cáo vi phạm</h1><p class="admin-page-description">Công việc đang xử lý: {{ $activeCount }}/5 · Hạn xử lý: 48 giờ kể từ khi vào hàng đợi.</p></div>
<section class="v2-stat-grid" aria-label="Tổng quan hàng đợi">
            <article class="v2-stat-card"><span>Chờ nhận</span><strong>{{ number_format($queueCount) }}</strong></article>
            <article class="v2-stat-card"><span>Đang xử lý · bạn</span><strong>{{ number_format($activeCount) }}/5</strong></article>
            <article class="v2-stat-card {{ $overdueCount > 0 ? 'is-alert' : '' }}"><span>Quá hạn · toàn hệ thống</span><strong>{{ number_format($overdueCount) }}</strong></article>
        </section>
        @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
        @if ($errors->any()) <div role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
        @forelse ($tasks as $task)
            <article class="moderation-card">
                <div class="moderation-card-heading"><div><p class="eyebrow">BÁO CÁO #{{ $task->MABAOCAO }}</p><h2>{{ $task->TENCONGTHUC ?? 'Nội dung bị báo cáo' }}</h2></div><span class="status-badge status-{{ strtolower($task->TRANGTHAICONGVIEC) }}">{{ $task->TRANGTHAICONGVIEC === 'TRONG_HANG_DOI' ? 'Chờ nhận' : 'Đang xử lý' }}</span></div>
                <p class="moderation-meta">Gửi bởi {{ $task->NGUOIBAOCAO ?? 'Không rõ' }}</p>
                @if($task->NOIDUNGBINHLUAN)<p>Bình luận của {{ $task->TACGIABINHLUAN }}: {{ $task->NOIDUNGBINHLUAN }}</p>@endif
                <p>Lý do: {{ $task->LYDO }}</p>
                <p>{{ $task->MOTABAOCAO ?: 'Không có thông tin bổ sung.' }}</p>
                <p class="moderation-meta">Hạn xử lý: {{ \Illuminate\Support\Carbon::parse($task->HANXULY)->format('d/m/Y H:i') }}</p>
                @if ($task->TRANGTHAICONGVIEC === 'TRONG_HANG_DOI')
                    <form class="moderation-actions" method="POST" action="{{ route('moderation.reports.claim', $task->MACONGVIEC) }}">@csrf<button type="submit">Nhận xử lý</button></form>
                @else
                    <form class="moderation-actions" method="POST" action="{{ route('moderation.reports.decide', $task->MACONGVIEC) }}">
                        @csrf
                        <label>Lý do xử lý<textarea name="reason" required maxlength="5000">{{ old('reason') }}</textarea></label>
                        <div class="form-button-row"><button type="submit" name="decision" value="AN_NOI_DUNG">Ẩn nội dung</button><button class="button-secondary" type="submit" name="decision" value="KHONG_VI_PHAM">Không vi phạm</button></div>
                    </form>
                    <details class="moderation-return"><summary>Xin trả công việc</summary><form method="POST" action="{{ route('moderation.task-returns.request', $task->MACONGVIEC) }}">@csrf
                        <label>Lý do xin trả việc<textarea name="LYDO" required minlength="10" maxlength="5000"></textarea></label>
                        <button class="button-secondary" type="submit">Gửi yêu cầu</button>
                    </form></details>
                @endif
            </article>
        @empty
            <p class="empty-state">Hiện không có báo cáo cần bạn xử lý.</p>
        @endforelse
        {{ $tasks->links() }}
    </main>
</body>
</html>

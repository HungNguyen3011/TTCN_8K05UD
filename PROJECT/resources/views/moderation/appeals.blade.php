<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kiểm duyệt kháng nghị | Bếp Nhà</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="workspace-page">@include('partials.header')<main class="container recipe-section admin-page v2-admin-page">
<div class="page-heading"><p class="eyebrow">ĐIỀU PHỐI</p><h1>Xem xét khiếu nại</h1><p class="admin-page-description">Công việc đang xử lý: {{ $activeCount }}/5 · Hạn xử lý: 48 giờ kể từ khi vào hàng đợi.</p></div>
<section class="v2-stat-grid" aria-label="Tổng quan hàng đợi">
            <article class="v2-stat-card"><span>Chờ nhận</span><strong>{{ number_format($queueCount) }}</strong></article>
            <article class="v2-stat-card"><span>Đang xử lý · bạn</span><strong>{{ number_format($activeCount) }}/5</strong></article>
            <article class="v2-stat-card {{ $overdueCount > 0 ? 'is-alert' : '' }}"><span>Quá hạn · toàn hệ thống</span><strong>{{ number_format($overdueCount) }}</strong></article>
        </section>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@forelse($tasks as $task)
<article class="moderation-card">
<div class="moderation-card-heading"><div><p class="eyebrow">KHIẾU NẠI #{{ $task->MAKHANGNGHI }}</p><h2>{{ $task->TENCONGTHUC ?? ('Báo cáo #'.$task->MABAOCAO) }}</h2></div><span class="status-badge status-{{ strtolower($task->TRANGTHAICONGVIEC) }}">{{ $task->TRANGTHAICONGVIEC === 'TRONG_HANG_DOI' ? 'Chờ nhận' : 'Đang xử lý' }}</span></div>
<p class="moderation-meta">Người khiếu nại: {{ $task->TENNGUOIKHANGNGHI }}</p><p><strong>Lý do khiếu nại</strong><br>{{ $task->LYDOKHANGNGHI }}</p>
@php($decisionLabel = ['DA_DUYET' => 'Đã duyệt', 'TU_CHOI' => 'Chưa được duyệt', 'AN_NOI_DUNG' => 'Đã ẩn nội dung', 'KHONG_VI_PHAM' => 'Không vi phạm'][$task->KETLUANBANDAU] ?? 'Đang cập nhật')
<p>Kết quả ban đầu: {{ $decisionLabel }} · Mã người xử lý: {{ $task->NGUOIXULYBANDAU }}</p>
<p class="moderation-meta">Hạn xử lý: {{ \Illuminate\Support\Carbon::parse($task->HANXULY)->format('d/m/Y H:i') }}</p>
@if($task->TRANGTHAICONGVIEC === 'TRONG_HANG_DOI')
<form class="moderation-actions" method="POST" action="{{ route('moderation.appeals.claim',$task->MACONGVIEC) }}">@csrf<button type="submit">Nhận xử lý</button></form>
@else
<form class="moderation-actions" method="POST" action="{{ route('moderation.appeals.decide',$task->MACONGVIEC) }}">@csrf
<label>Lý do xem xét<textarea name="reason" required minlength="5" maxlength="5000">{{ old('reason') }}</textarea></label>
<div class="form-button-row"><button name="decision" value="GIU_QUYET_DINH">Giữ quyết định</button><button class="button-secondary" name="decision" value="THAY_DOI_QUYET_DINH">Thay đổi quyết định</button></div>
</form>
<details class="moderation-return"><summary>Xin trả công việc</summary><form method="POST" action="{{ route('moderation.task-returns.request',$task->MACONGVIEC) }}">@csrf
<label>Lý do xin trả việc<textarea name="LYDO" required minlength="10" maxlength="5000"></textarea></label><button class="button-secondary" type="submit">Gửi yêu cầu</button>
</form></details>
@endif
</article>
@empty<p class="empty-state">Hiện không có khiếu nại cần bạn xử lý.</p>@endforelse
{{ $tasks->links() }}</main></body></html>

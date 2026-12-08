<!DOCTYPE html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Báo cáo của tôi | Bếp Nhà</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body>
@include('partials.header')
<main class="container recipe-section admin-page">
    <div class="page-heading"><p class="eyebrow">TÀI KHOẢN</p><h1>Báo cáo của tôi</h1><p class="admin-page-description">Theo dõi trạng thái xử lý và gửi khiếu nại khi bạn không đồng ý với kết quả.</p></div>
    @php
        $reportStatusLabels = ['MOI' => 'Đang chờ xem xét', 'DANG_XU_LY' => 'Đang xử lý', 'AN_NOI_DUNG' => 'Đã ẩn nội dung', 'KHONG_VI_PHAM' => 'Không vi phạm'];
        $appealStatusLabels = ['DANG_XULY' => 'Đang xem xét', 'CHO_PHAN_HOI' => 'Chờ phản hồi của bạn', 'DA_DONG' => 'Đã đóng'];
        $decisionLabels = ['AN_NOI_DUNG' => 'Đã ẩn nội dung', 'KHONG_VI_PHAM' => 'Không vi phạm', 'GIU_QUYET_DINH' => 'Giữ nguyên quyết định ban đầu', 'THAY_DOI_QUYET_DINH' => 'Thay đổi quyết định ban đầu'];
    @endphp
    @forelse($reports as $report)
        <article class="account-item-card">
            <div class="moderation-card-heading"><div><p class="eyebrow">BÁO CÁO #{{ $report->MABAOCAO }}</p><h2>{{ $report->TENCONGTHUC ?? 'Nội dung được báo cáo' }}</h2></div><span class="status-badge status-{{ strtolower($report->TRANGTHAIBAOCAO) }}">{{ $reportStatusLabels[$report->TRANGTHAIBAOCAO] ?? 'Đang cập nhật' }}</span></div>
            <p>Lý do: {{ $report->LYDO }}</p>
            <p class="moderation-meta">Gửi lúc {{ \Illuminate\Support\Carbon::parse($report->NGAYTAO)->format('d/m/Y H:i') }}</p>
            @if($report->MAQUYETDINH)
                <p>Kết quả xử lý: {{ $decisionLabels[$report->KETLUAN] ?? 'Đang cập nhật' }}</p>
                @if($report->CAN_KHANGNGHI)
                    <a class="button-link" href="{{ route('appeals.create', $report->MAQUYETDINH) }}">Gửi khiếu nại</a>
                @elseif($report->TRANGTHAIHOSO === 'CHO_PHAN_HOI')
                    <a class="button-link" href="{{ route('appeals.response', $report->MAKHANGNGHI) }}">Phản hồi kết quả</a>
                @else
                    <p>Hồ sơ khiếu nại: {{ $appealStatusLabels[$report->TRANGTHAIHOSO] ?? 'Đang cập nhật' }}</p>
                @endif
            @endif
        </article>
    @empty
        <p class="empty-state">Bạn chưa gửi báo cáo nào.</p>
    @endforelse
    {{ $reports->links() }}
</main>
</body>
</html>

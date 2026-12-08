<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Điều phối công việc | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-page">
    @include('partials.header')
    <main class="container recipe-section admin-page v2-admin-page">
        <div class="page-heading">
            <p class="eyebrow">QUẢN TRỊ</p>
            <h1>Điều phối công việc</h1>
            <p class="admin-page-description">Theo dõi hàng đợi, người phụ trách và thời hạn xử lý.</p>
        </div>

        @if (session('status'))<p class="notice-success" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="notice-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <section class="v2-stat-grid" aria-label="Tổng quan công việc">
            <article class="v2-stat-card"><span>Chờ nhận</span><strong>{{ number_format($queueCount) }}</strong></article>
            <article class="v2-stat-card"><span>Đang xử lý</span><strong>{{ number_format($processingCount) }}</strong></article>
            <article class="v2-stat-card {{ $overdueCount > 0 ? 'is-alert' : '' }}"><span>Quá hạn</span><strong>{{ number_format($overdueCount) }}</strong></article>
        </section>

        <section class="v2-table-panel">
            <div class="v2-panel-heading">
                <div><p class="eyebrow">PHÂN CÔNG</p><h2>Công việc kiểm duyệt</h2></div>
                <nav class="v2-filter-tabs" aria-label="Lọc công việc">
                    <a class="{{ $status === 'active' ? 'is-active' : '' }}" href="{{ route('admin.tasks.index', ['status' => 'active']) }}">Đang mở</a>
                    <a class="{{ $status === 'all' ? 'is-active' : '' }}" href="{{ route('admin.tasks.index', ['status' => 'all']) }}">Toàn bộ</a>
                </nav>
            </div>
            @php
                $eventLabels = [
                    'TAO_CONG_VIEC' => 'Tạo công việc', 'NHAN_VIEC' => 'Nhận công việc',
                    'NHAN_KHANG_NGHI' => 'Nhận khiếu nại', 'DA_DUYET' => 'Đã duyệt',
                    'TU_CHOI' => 'Chưa được duyệt', 'AN_NOI_DUNG' => 'Đã ẩn nội dung',
                    'KHONG_VI_PHAM' => 'Không vi phạm', 'GIU_QUYET_DINH' => 'Giữ nguyên quyết định',
                    'THAY_DOI_QUYET_DINH' => 'Thay đổi quyết định', 'QUA_HAN_TRA_HANG_DOI' => 'Trả về hàng đợi do quá hạn',
                    'KHONG_PHAN_HOI' => 'Không nhận được phản hồi', 'ADMIN_DIEU_PHOI' => 'Quản trị viên phân công',
                    'ADMIN_TRA_VIEC' => 'Gỡ Moderator theo nguyện vọng; trả việc về hàng đợi',
                    'BAN_MODERATOR_TRA_VIEC' => 'Khóa Moderator; trả việc về hàng đợi', 'ADMIN_CHAP_NHAN' => 'Chấp thuận trả việc',
                    'ADMIN_TU_CHOI' => 'Từ chối trả việc', 'GUI_YEU_CAU_TRA' => 'Yêu cầu trả việc',
                    'TAO_KHANG_NGHI' => 'Gửi khiếu nại', 'TAO_BAO_CAO' => 'Gửi báo cáo',
                    'THU_HOI_CONG_THUC' => 'Ẩn công thức',
                ];
                $taskTypeLabels = ['CONGTHUC' => 'Công thức', 'BAOCAO' => 'Báo cáo', 'KHANGNGHI' => 'Khiếu nại'];
                $taskStatusLabels = ['TRONG_HANG_DOI' => 'Chờ nhận', 'DANG_XU_LY' => 'Đang xử lý', 'HOAN_THANH' => 'Hoàn tất'];
            @endphp
            <div class="v2-table-scroll">
                <table class="v2-data-table v2-task-table">
                    <thead><tr><th>Công việc</th><th>Người phụ trách</th><th>Hạn xử lý</th><th>Trạng thái</th><th>Điều phối</th></tr></thead>
                    <tbody>
                    @forelse ($tasks as $task)
                        <tr>
                            <td data-label="Công việc">
                                <strong>#{{ $task->MACONGVIEC }} · {{ $taskTypeLabels[$task->LOAICONGVIEC] ?? 'Công việc' }}</strong>
                                <span class="v2-table-subtext">
                                    @if ($task->TENCONGTHUC){{ $task->TENCONGTHUC }}
                                    @elseif ($task->LYDO_BAOCAO){{ $task->LYDO_BAOCAO }}
                                    @elseif ($task->LYDO_KHANGNGHI){{ $task->LYDO_KHANGNGHI }}
                                    @else{{ 'Nội dung cần xem xét' }}@endif
                                </span>
                                <details class="v2-row-details">
                                    <summary>Chi tiết</summary>
                                    @if ($task->LYDO_BAOCAO)<p>{{ $task->LYDO_BAOCAO }} — {{ $task->MOTA_BAOCAO ?: 'Không có thông tin bổ sung.' }}</p>@endif
                                    @if ($task->LYDO_KHANGNGHI)<p>Lý do khiếu nại: {{ $task->LYDO_KHANGNGHI }}</p>@endif
                                    <p>Vào hàng đợi: {{ \Illuminate\Support\Carbon::parse($task->NGAYVAOHANGDOI)->format('d/m/Y H:i') }}</p>
                                    @if ($history->has($task->MACONGVIEC))
                                        <details class="admin-task-history"><summary>Lịch sử xử lý</summary><ol>
                                            @foreach ($history[$task->MACONGVIEC] as $log)
                                                <li><time>{{ \Illuminate\Support\Carbon::parse($log->NGAYTAO)->format('d/m/Y H:i') }}</time> · {{ $log->HOTEN ?? 'Hệ thống' }} · {{ $eventLabels[$log->LOAISUKIEN] ?? 'Cập nhật trạng thái' }} — {{ $log->NOIDUNG }}</li>
                                            @endforeach
                                        </ol></details>
                                    @endif
                                </details>
                            </td>
                            <td data-label="Người phụ trách">{{ $task->NGUOIXULY_TEN ?? 'Chưa phân công' }}@if($task->NGUOIXULY_EMAIL)<span class="v2-table-subtext">{{ $task->NGUOIXULY_EMAIL }}</span>@endif</td>
                            <td data-label="Hạn xử lý">{{ \Illuminate\Support\Carbon::parse($task->HANXULY)->format('d/m/Y H:i') }}</td>
                            <td data-label="Trạng thái"><span class="status-badge status-{{ strtolower($task->TRANGTHAI) }}">{{ $taskStatusLabels[$task->TRANGTHAI] ?? 'Đang cập nhật' }}</span></td>
                            <td data-label="Điều phối">
                                @if (in_array($task->TRANGTHAI, ['TRONG_HANG_DOI', 'DANG_XU_LY'], true))
                                    <form class="v2-dispatch-form" method="POST" action="{{ route('admin.tasks.assign', $task->MACONGVIEC) }}">
                                        @csrf
                                        <label class="sr-only" for="assignee-{{ $task->MACONGVIEC }}">Người xử lý</label>
                                        <select id="assignee-{{ $task->MACONGVIEC }}" name="MANGUOIDUNG" aria-label="Chọn người xử lý">
                                            <option value="">Chưa phân công</option>
                                            @foreach ($moderators as $moderator)
                                                <option value="{{ $moderator->MANGUOIDUNG }}" @selected((int) $task->NGUOIXULY === (int) $moderator->MANGUOIDUNG)>{{ $moderator->HOTEN }} · {{ $moderator->EMAIL }} ({{ $moderator->TENVAITRO }})</option>
                                            @endforeach
                                        </select>
                                        <button class="v2-action-button" type="submit">Điều phối</button>
                                    </form>
                                @else
                                    <span class="muted-label">Đã hoàn tất</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><p class="empty-state">Không có công việc trong danh sách này.</p></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="v2-pagination">{{ $tasks->links() }}</div>
        </section>
        <p class="v2-secondary-link"><a href="{{ route('admin.task-returns') }}">Yêu cầu trả việc</a></p>
    </main>
</body>
</html>

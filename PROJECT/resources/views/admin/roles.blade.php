<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tài khoản và vai trò | Bếp Nhà</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-page">
    @include('partials.header')
    <main class="container recipe-section admin-page v2-admin-page">
        <div class="page-heading">
            <p class="eyebrow">QUẢN TRỊ</p>
            <h1>Tài khoản và vai trò</h1>
            <p class="admin-page-description">Tìm thành viên theo tên hoặc Gmail, sau đó quản lý quyền truy cập.</p>
        </div>

        @if (session('status'))<p class="notice-success" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())<div class="notice-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <section aria-labelledby="system-summary-heading">
            <p class="eyebrow">FR11 · THỐNG KÊ CƠ BẢN</p>
            <h2 id="system-summary-heading">Tổng quan hệ thống</h2>

            <h3>Tài khoản</h3>
            <section class="v2-stat-grid" aria-label="Thống kê tài khoản">
                <article class="v2-stat-card"><span>Tổng tài khoản</span><strong>{{ number_format($accountCount) }}</strong></article>
                <article class="v2-stat-card"><span>Đang hoạt động</span><strong>{{ number_format($activeAccountCount) }}</strong></article>
                <article class="v2-stat-card"><span>Đang khóa</span><strong>{{ number_format($lockedAccountCount) }}</strong></article>
                <article class="v2-stat-card"><span>Moderator đang hoạt động</span><strong>{{ number_format($activeModeratorCount) }}</strong></article>
                <article class="v2-stat-card"><span>Admin đang hoạt động</span><strong>{{ number_format($activeAdminCount) }}</strong></article>
            </section>

            <h3>Công thức</h3>
            <section class="v2-stat-grid" aria-label="Thống kê công thức">
                <article class="v2-stat-card"><span>Tổng công thức</span><strong>{{ number_format($recipeCount) }}</strong></article>
                <article class="v2-stat-card"><span>Đang công khai</span><strong>{{ number_format($publishedRecipeCount) }}</strong></article>
                <article class="v2-stat-card"><span>Bản mới nhất chờ duyệt</span><strong>{{ number_format($pendingRecipeCount) }}</strong></article>
                <article class="v2-stat-card"><span>Bản mới nhất bị từ chối</span><strong>{{ number_format($rejectedRecipeCount) }}</strong></article>
            </section>
            <p class="admin-page-description">Trạng thái chờ duyệt và bị từ chối tính theo phiên bản mới nhất của mỗi công thức. Công thức đang công khai có thể đồng thời có bản mới chờ duyệt hoặc bị từ chối.</p>

            <h3>Báo cáo vi phạm</h3>
            @php
                $reportStatusLabels = [
                    'MOI' => 'Mới',
                    'AN_NOI_DUNG' => 'Đã ẩn',
                    'KHONG_VI_PHAM' => 'Không vi phạm',
                ];
            @endphp
            <section class="v2-stat-grid" aria-label="Thống kê báo cáo vi phạm">
                <article class="v2-stat-card"><span>Tổng báo cáo</span><strong>{{ number_format($reportCount) }}</strong></article>
                @foreach ($reportStatusLabels as $status => $label)
                    <article class="v2-stat-card"><span>{{ $label }}</span><strong>{{ number_format($reportStatusCounts[$status] ?? 0) }}</strong></article>
                @endforeach
                @foreach ($reportStatusCounts as $status => $count)
                    @unless (array_key_exists($status, $reportStatusLabels))
                        <article class="v2-stat-card"><span>{{ $status }}</span><strong>{{ number_format($count) }}</strong></article>
                    @endunless
                @endforeach
            </section>
        </section>

        <section class="v2-table-panel">
            <div class="v2-panel-heading">
                <div>
                    <p class="eyebrow">PHÂN QUYỀN</p>
                    <h2>Danh sách tài khoản</h2>
                </div>
                <form class="v2-search-form" method="GET" action="{{ route('admin.roles.index') }}">
                    <label class="sr-only" for="role-account-search">Tìm theo tên hoặc Gmail</label>
                    <input id="role-account-search" type="search" name="account" value="{{ $search }}" placeholder="Tìm theo tên hoặc Gmail">
                    <button type="submit">Tìm</button>
                    @if ($search !== '')<a href="{{ route('admin.roles.index') }}">Xóa</a>@endif
                </form>
            </div>
            <div class="v2-table-scroll">
                <table class="v2-data-table">
                    <thead><tr><th>Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>
                    @forelse ($users as $user)
                        @php
                            $accountStatusLabel = ['active' => 'Đang hoạt động', 'pending' => 'Chờ xác minh', 'inactive' => 'Đã khóa'][$user->TRANGTHAI] ?? 'Đang cập nhật';
                            $roleLabels = ['member' => 'Thành viên', 'moderator' => 'Moderator', 'admin' => 'Admin'];
                        @endphp
                        <tr>
                            <td><strong>{{ $user->HOTEN }}</strong><span class="v2-table-subtext">{{ $user->EMAIL }}</span></td>
                            <td><div class="role-badges">@forelse ($user->roles as $role)<span class="role-badge">{{ $roleLabels[$role->TENVAITRO] ?? $role->TENVAITRO }}</span>@empty<span class="muted-label">Chưa có vai trò</span>@endforelse</div></td>
                            <td><span class="status-badge status-{{ $user->TRANGTHAI }}">{{ $accountStatusLabel }}</span></td>
                            <td>
                                <div class="v2-row-actions" aria-label="Thao tác vai trò cho {{ $user->EMAIL }}">
                                    @foreach (['moderator' => 'Moderator', 'admin' => 'Admin'] as $roleKey => $roleLabel)
                                        @if ($user->roles->contains('TENVAITRO', $roleKey))
                                            <form method="POST" action="{{ route('admin.roles.revoke-'.$roleKey, $user->MANGUOIDUNG) }}" @if($roleKey === 'moderator') onsubmit="return confirm('Xác nhận Moderator xin nghỉ? Quyền Moderator sẽ được gỡ, tài khoản vẫn hoạt động và công việc đang xử lý sẽ trở lại hàng đợi.');" @endif>
                                                @csrf @method('DELETE')
                                                <button class="v2-action-button is-secondary" type="submit">{{ $roleKey === 'moderator' ? 'Gỡ Moderator (nghỉ)' : 'Gỡ Admin' }}</button>
                                            </form>
                                        @elseif ($user->TRANGTHAI === 'active')
                                            <form method="POST" action="{{ route('admin.roles.assign-'.$roleKey) }}">
                                                @csrf
                                                <input type="hidden" name="MANGUOIDUNG" value="{{ $user->MANGUOIDUNG }}">
                                                <button class="v2-action-button" type="submit">Cấp {{ $roleLabel }}</button>
                                            </form>
                                        @endif
                                    @endforeach
                                    @if ($user->TRANGTHAI === 'inactive')
                                        <form method="POST" action="{{ route('admin.roles.unlock-account', $user->MANGUOIDUNG) }}" onsubmit="return confirm('Mở khóa tài khoản này? Các vai trò còn được gán sẽ hoạt động trở lại.');">
                                            @csrf
                                            <button class="v2-action-button" type="submit">Mở khóa</button>
                                        </form>
                                    @elseif ($user->TRANGTHAI === 'active' && (int) $user->MANGUOIDUNG !== (int) auth()->user()->MANGUOIDUNG && (! $user->roles->contains('TENVAITRO', 'admin') || $activeAdminCount > 1))
                                        <form method="POST" action="{{ route('admin.roles.lock-account', $user->MANGUOIDUNG) }}" onsubmit="return confirm('Khóa tài khoản này? Người dùng chỉ xem được công thức; các công việc đang xử lý sẽ trở về hàng đợi. Vai trò và dữ liệu vẫn được giữ lại.');">
                                            @csrf
                                            <button class="v2-action-button is-danger" type="submit">Khóa tài khoản</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><p class="empty-state">{{ $search !== '' ? 'Không tìm thấy tài khoản phù hợp.' : 'Chưa có tài khoản.' }}</p></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="v2-pagination">{{ $users->links() }}</div>
        </section>
        <section class="v2-table-panel" id="lich-su-xu-ly" aria-labelledby="moderation-history-heading">
            <div class="v2-panel-heading">
                <h2 id="moderation-history-heading">Lịch sử xử lý</h2>
            </div>
            <div class="v2-panel-heading">
                <form class="v2-search-form" style="flex-wrap: wrap" method="GET" action="{{ route('admin.roles.index') }}#lich-su-xu-ly">
                    @if ($search !== '')
                        <input type="hidden" name="account" value="{{ $search }}">
                    @endif
                    <label for="history-moderator">Moderator</label>
                    <select id="history-moderator" name="history_moderator" required style="max-width: 100%">
                        <option value="">Chọn Moderator</option>
                        @foreach ($moderators as $moderator)
                            <option value="{{ $moderator->MANGUOIDUNG }}" @selected($selectedModerator?->MANGUOIDUNG === $moderator->MANGUOIDUNG)>{{ $moderator->HOTEN }} · {{ $moderator->EMAIL }}</option>
                        @endforeach
                    </select>
                    <label for="history-from">Từ ngày</label>
                    <input id="history-from" name="history_from" type="date" value="{{ old('history_from', $historyFrom) }}">
                    <label for="history-to">Đến ngày</label>
                    <input id="history-to" name="history_to" type="date" value="{{ old('history_to', $historyTo) }}">
                    <button type="submit">Lọc</button>
                    @if ($selectedModerator || request()->filled('history_moderator'))
                        <a href="{{ route('admin.roles.index', array_filter(['account' => $search])) }}#lich-su-xu-ly">Xóa bộ lọc</a>
                    @endif
                </form>
            </div>
            @if ($selectedModerator)
                @php
                    $resultLabels = [
                        'DA_DUYET' => 'Đã duyệt',
                        'TU_CHOI' => 'Từ chối',
                        'AN_NOI_DUNG' => 'Ẩn nội dung',
                        'KHONG_VI_PHAM' => 'Không vi phạm',
                        'GIU_QUYET_DINH' => 'Giữ quyết định ban đầu',
                        'THAY_DOI_QUYET_DINH' => 'Thay đổi quyết định ban đầu',
                    ];
                @endphp
                <div class="v2-table-scroll">
                    <table class="v2-data-table">
                        <thead><tr><th scope="col">Loại</th><th scope="col">Hồ sơ</th><th scope="col">Kết quả</th><th scope="col">Thời điểm (giờ Việt Nam)</th></tr></thead>
                        <tbody>
                        @forelse ($moderationHistory as $entry)
                            <tr>
                                <td>{{ ['CONGTHUC' => 'Công thức', 'BAOCAO' => 'Báo cáo vi phạm', 'KHANGNGHI' => 'Kháng nghị'][$entry->LOAICONGVIEC] }}</td>
                                <td>
                                    @if ($entry->LOAICONGVIEC === 'CONGTHUC')
                                        Phiên bản #{{ $entry->MAPHIENBAN }}{{ $entry->TENCONGTHUC ? ' · '.$entry->TENCONGTHUC : '' }}
                                    @elseif ($entry->LOAICONGVIEC === 'BAOCAO')
                                        Báo cáo #{{ $entry->MABAOCAO }}
                                    @else
                                        Kháng nghị #{{ $entry->MAKHANGNGHI }}
                                    @endif
                                </td>
                                <td>{{ $resultLabels[$entry->KETLUAN] ?? $entry->KETLUAN }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($entry->NGAYXULY, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Không có quyết định xử lý trong khoảng đã chọn.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="v2-pagination">{{ $moderationHistory->links() }}</div>
            @elseif (request()->filled('history_moderator'))
                <div class="v2-panel-heading"><p>Không tìm thấy Moderator đã chọn.</p></div>
            @else
                <div class="v2-panel-heading"><p>Chọn Moderator để xem lịch sử xử lý.</p></div>
            @endif
        </section>

    </main>
</body>
</html>

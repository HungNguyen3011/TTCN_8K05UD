<header class="site-header">
    <div class="site-nav">
        <a class="site-brand" href="{{ route('home') }}">
            <span class="brand-mark">B</span><span class="brand-name">BẾP NHÀ</span>
        </a>

        <nav class="site-nav-links" aria-label="Điều hướng chính">
            <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Khám phá</a>
            <details class="category-menu" data-category-menu>
                <summary>
                    Danh mục
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="category-popover">
                    <ul class="category-menu-list">
                        <li><a href="{{ route('home', ['all' => 1]) }}#cong-thuc">Tất cả công thức</a></li>
                        @foreach ($navigationCategories as $category)
                            <li><a href="{{ route('home', ['category' => $category->MADANHMUC]) }}#cong-thuc">{{ $category->TENDANHMUC }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </details>
        </nav>

        <form class="site-search" action="{{ route('home') }}" method="GET">
            <span aria-hidden="true">⌕</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tìm món ăn, nguyên liệu..." aria-label="Tìm món ăn, nguyên liệu">
        </form>

        <div class="site-nav-actions">
            @guest
                <a class="nav-button nav-add" href="{{ route('login') }}" aria-label="Chia sẻ công thức" title="Chia sẻ công thức">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                </a>
                <a class="nav-button nav-login" href="{{ route('login') }}">Đăng nhập</a>
                <a class="nav-button nav-register" href="{{ route('register') }}">Đăng ký</a>
            @else
                @if (auth()->user()->TRANGTHAI === 'active')
                <a class="nav-button nav-add" href="{{ route('recipes.create') }}" aria-label="Chia sẻ công thức" title="Chia sẻ công thức">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                </a>
                <a class="nav-button nav-saved" href="{{ route('favorites.index') }}">♡ Đã lưu</a>
                @php
                    $notificationUserId = auth()->user()->MANGUOIDUNG;
                    $unreadNotificationCount = \Illuminate\Support\Facades\DB::table('thongbao')->where('MANGUOIDUNG', $notificationUserId)->where('DADOC', false)->count();
                    $recentNotifications = \Illuminate\Support\Facades\DB::table('thongbao')->where('MANGUOIDUNG', $notificationUserId)->orderByDesc('NGAYTAO')->limit(5)->get();
                @endphp
                <div class="notification-menu" data-notification-menu data-read-url="{{ route('notifications.read-all') }}" data-csrf="{{ csrf_token() }}">
                    <button class="nav-button nav-notifications" type="button" aria-label="Thông báo{{ $unreadNotificationCount > 0 ? ', có tin chưa đọc' : '' }}" title="Thông báo" aria-expanded="false" aria-controls="notification-popover" data-notification-toggle>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></svg>
                        @if ($unreadNotificationCount > 0)<span class="notification-dot" aria-hidden="true"></span>@endif
                    </button>
                    <section class="notification-popover" id="notification-popover" aria-label="Thông báo gần đây" hidden>
                        <div class="notification-popover-heading"><strong>Thông báo</strong><span>{{ $unreadNotificationCount > 0 ? $unreadNotificationCount.' chưa đọc' : 'Đã cập nhật' }}</span></div>
                        <div class="notification-popover-list">
                            @forelse ($recentNotifications as $notification)
                                <article class="notification-popover-item {{ $notification->DADOC ? '' : 'is-unread' }}">
                                    @if ($notification->DUONGDAN)<a href="{{ $notification->DUONGDAN }}">@endif
                                    <strong>{{ $notification->TIEUDE }}</strong>
                                    <span>{{ $notification->NOIDUNG }}</span>
                                    <time>{{ \Illuminate\Support\Carbon::parse($notification->NGAYTAO)->diffForHumans() }}</time>
                                    @if ($notification->DUONGDAN)</a>@endif
                                </article>
                            @empty
                                <p class="notification-popover-empty">Chưa có thông báo.</p>
                            @endforelse
                        </div>
                    </section>
                </div>
                @else
                    <span class='locked-account-chip'>Chỉ xem công thức</span>
                @endif
                <details class="account-menu">
                    <summary aria-label="Mở menu tài khoản">{{ mb_strtoupper(mb_substr(auth()->user()->HOTEN, 0, 1)) }}</summary>
                    <div class="account-dropdown">
                        <strong class="account-name">{{ auth()->user()->HOTEN }}</strong>
                        @if (auth()->user()->TRANGTHAI === 'active')
                            <a href="{{ route('profile.edit') }}">Trang cá nhân</a>
                            <a href="{{ route('reports.mine') }}">Báo cáo của tôi</a>

                            @php
                                $viewer = auth()->user();
                                $isAdmin = $viewer->hasRole('admin');
                                $isReviewer = $isAdmin || $viewer->hasRole('moderator');
                                $pendingWorkTypes = collect();
                                if ($isReviewer) {
                                    $db = \Illuminate\Support\Facades\DB::class;
                                    $work = $db::table('congvieckiemduyet as task');
                                    $viewerId = $viewer->MANGUOIDUNG;
                                    $hasCapacity = (clone $work)->where('task.NGUOIXULY', $viewerId)
                                        ->where('task.TRANGTHAI', 'DANG_XU_LY')->count() < 5;
                                    $pendingWorkTypes = $work->whereIn('task.LOAICONGVIEC', ['CONGTHUC', 'BAOCAO', 'KHANGNGHI'])
                                        ->where(function ($visible) use ($viewerId, $hasCapacity) {
                                            $visible->where(fn ($mine) => $mine->where('task.NGUOIXULY', $viewerId)->where('task.TRANGTHAI', 'DANG_XU_LY'));
                                            if ($hasCapacity) {
                                                $visible->orWhere(fn ($waiting) => $waiting->whereNull('task.NGUOIXULY')
                                                    ->where('task.TRANGTHAI', 'TRONG_HANG_DOI')->where('task.HANXULY', '>', now()));
                                            }
                                        })
                                        ->where(function ($types) use ($viewerId, $isAdmin) {
                                            $types->where('task.LOAICONGVIEC', '<>', 'KHANGNGHI')
                                                ->orWhereExists(function ($appeal) use ($viewerId, $isAdmin) {
                                                    $appeal->selectRaw('1')->from('khangnghi as appeal')
                                                        ->join('quyetdinhkiemduyet as original', 'original.MAQUYETDINH', '=', 'appeal.MAQUYETDINH_GOC')
                                                        ->whereColumn('appeal.MAKHANGNGHI', 'task.MAKHANGNGHI')
                                                        ->when(! $isAdmin, fn ($decision) => $decision->where('original.NGUOIXULY', '<>', $viewerId));
                                                });
                                        })->distinct()->pluck('task.LOAICONGVIEC');
                                }
                            @endphp
                            @if ($isReviewer)
                                <span class="account-menu-heading">Kiểm duyệt</span>
                                @foreach ([
                                    'CONGTHUC' => ['moderation.recipes', 'Duyệt công thức'],
                                    'BAOCAO' => ['moderation.reports', 'Duyệt báo cáo'],
                                    'KHANGNGHI' => ['moderation.appeals', 'Xử lý kháng nghị'],
                                ] as $workType => [$menuRoute, $menuLabel])
                                    @include('partials.account-work-link', ['menuRoute' => $menuRoute, 'menuLabel' => $menuLabel, 'workType' => $workType, 'hasWork' => $pendingWorkTypes->contains($workType)])
                                @endforeach
                            @endif
                            @if ($isAdmin)
                                <span class="account-menu-heading">Quản trị</span>
                                <a href="{{ route('admin.categories.index') }}">Danh mục</a>
                                <a href="{{ route('admin.roles.index') }}">Tài khoản và vai trò</a>
                                <a href="{{ route('admin.tasks.index') }}">Điều phối công việc</a>
                                @php
                                    $hasPendingTaskReturns = \Illuminate\Support\Facades\DB::table('yeucautracongviec as request')
                                        ->join('congvieckiemduyet as task', 'task.MACONGVIEC', '=', 'request.MACONGVIEC')
                                        ->where('request.TRANGTHAI', 'CHO_DUYET')
                                        ->where('task.TRANGTHAI', 'DANG_XU_LY')
                                        ->whereColumn('task.NGUOIXULY', 'request.NGUOIGUI')
                                        ->exists();
                                @endphp
                                @include('partials.account-work-link', ['menuRoute' => 'admin.task-returns', 'menuLabel' => 'Yêu cầu trả việc', 'workType' => 'RETURN', 'hasWork' => $hasPendingTaskReturns])
                            @endif
                        @else
                            <span class="account-lock-copy">Đang khóa · Chỉ xem công thức</span>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Đăng xuất</button>
                        </form>
                    </div>
                </details>
            @endguest
        </div>
    </div>
    @if (auth()->check() && auth()->user()->TRANGTHAI === 'inactive')<p class="account-lock-banner" role="status">{{ session('account_locked_notice', 'Tài khoản đang bị khóa. Bạn chỉ có thể xem công thức cho đến khi Admin mở khóa.') }}</p>@endif
</header>

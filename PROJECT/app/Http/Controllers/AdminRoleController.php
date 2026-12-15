<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminRoleController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);
        $validated = $request->validate([
            'account' => ['nullable', 'string', 'max:150'],
            'history_moderator' => ['nullable', 'integer', 'min:1'],
            'history_from' => ['nullable', 'date_format:Y-m-d'],
            'history_to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('history_from') ? ['after_or_equal:history_from'] : [])],
        ]);
        $search = trim((string) ($validated['account'] ?? ''));
        $users = User::query()->with('roles')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('HOTEN', 'like', '%'.$search.'%')
                    ->orWhere('EMAIL', 'like', '%'.$search.'%');
            }))
            ->orderBy('HOTEN')->paginate(25)->withQueryString();

        $accountCount = User::query()->count();
        $activeAccountCount = User::query()->where('TRANGTHAI', 'active')->count();
        $lockedAccountCount = User::query()->where('TRANGTHAI', 'inactive')->count();

        $recipeCount = DB::table('congthuc')->count();
        $publishedRecipeCount = DB::table('congthuc')->whereNotNull('MAPHIENBANCONGKHAI')->count();
        $latestRecipeStatusCounts = DB::table('phienban_congthuc as latest_version')
            ->joinSub(
                DB::table('phienban_congthuc')
                    ->select('MACONGTHUC')
                    ->selectRaw('MAX(SOVERSION) as LATEST_SOVERSION')
                    ->groupBy('MACONGTHUC'),
                'latest',
                fn ($join) => $join->on('latest.MACONGTHUC', '=', 'latest_version.MACONGTHUC')
                    ->on('latest.LATEST_SOVERSION', '=', 'latest_version.SOVERSION')
            )
            ->select('latest_version.TRANGTHAI as TRANGTHAI')
            ->selectRaw('COUNT(*) as TOTAL')
            ->groupBy('latest_version.TRANGTHAI')
            ->pluck('TOTAL', 'TRANGTHAI');
        $pendingRecipeCount = (int) ($latestRecipeStatusCounts['CHO_DUYET'] ?? 0);
        $rejectedRecipeCount = (int) ($latestRecipeStatusCounts['TU_CHOI'] ?? 0);

        $reportCount = DB::table('baocaovipham')->count();
        $reportStatusCounts = DB::table('baocaovipham')
            ->select('TRANGTHAI')
            ->selectRaw('COUNT(*) as TOTAL')
            ->groupBy('TRANGTHAI')
            ->pluck('TOTAL', 'TRANGTHAI');

        $activeModeratorCount = DB::table('nguoidung_vaitro as assignment')
            ->join('vaitro as role', 'role.MAVAITRO', '=', 'assignment.MAVAITRO')
            ->join('nguoidung as user', 'user.MANGUOIDUNG', '=', 'assignment.MANGUOIDUNG')
            ->where('assignment.TRANGTHAI', 'ACTIVE')
            ->where('user.TRANGTHAI', 'active')
            ->where('role.TENVAITRO', 'moderator')
            ->distinct('assignment.MANGUOIDUNG')
            ->count('assignment.MANGUOIDUNG');
        $activeAdminCount = DB::table('nguoidung_vaitro as assignment')
            ->join('vaitro as role', 'role.MAVAITRO', '=', 'assignment.MAVAITRO')
            ->join('nguoidung as user', 'user.MANGUOIDUNG', '=', 'assignment.MANGUOIDUNG')
            ->where('assignment.TRANGTHAI', 'ACTIVE')
            ->where('user.TRANGTHAI', 'active')
            ->where('role.TENVAITRO', 'admin')
            ->distinct('assignment.MANGUOIDUNG')
            ->count('assignment.MANGUOIDUNG');

        $moderators = User::query()
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('nguoidung_vaitro as assignment')
                    ->join('vaitro as role', 'role.MAVAITRO', '=', 'assignment.MAVAITRO')
                    ->whereColumn('assignment.MANGUOIDUNG', (new User)->qualifyColumn('MANGUOIDUNG'))
                    ->where('role.TENVAITRO', 'moderator');
            })
            ->orderBy('HOTEN')->orderBy('MANGUOIDUNG')->get(['MANGUOIDUNG', 'HOTEN', 'EMAIL']);
        $selectedModerator = $moderators->firstWhere('MANGUOIDUNG', $validated['history_moderator'] ?? null);
        $historyFrom = $validated['history_from'] ?? null;
        $historyTo = $validated['history_to'] ?? null;
        $moderationHistory = $selectedModerator
            ? $this->moderationHistory((int) $selectedModerator->MANGUOIDUNG, $historyFrom, $historyTo)
            : null;

        return view('admin.roles', compact(
            'users',
            'search',
            'accountCount',
            'activeAccountCount',
            'lockedAccountCount',
            'activeModeratorCount',
            'activeAdminCount',
            'recipeCount',
            'publishedRecipeCount',
            'pendingRecipeCount',
            'rejectedRecipeCount',
            'reportCount',
            'reportStatusCounts',
            'moderators',
            'selectedModerator',
            'historyFrom',
            'historyTo',
            'moderationHistory'
        ));
    }

    private function moderationHistory(int $moderatorId, ?string $from, ?string $to): LengthAwarePaginator
    {
        $decisions = DB::table('quyetdinhkiemduyet as decision')
            ->join('congvieckiemduyet as task', 'task.MACONGVIEC', '=', 'decision.MACONGVIEC')
            ->leftJoin('phienban_congthuc as version', 'version.MAPHIENBAN', '=', 'task.MAPHIENBAN')
            ->where('decision.NGUOIXULY', $moderatorId)
            ->whereIn('task.LOAICONGVIEC', ['CONGTHUC', 'BAOCAO'])
            ->select([
                'task.MACONGVIEC', 'task.LOAICONGVIEC', 'task.MAPHIENBAN', 'task.MABAOCAO',
                'task.MAKHANGNGHI', DB::raw('COALESCE(version.TENCONGTHUC, task.TENCONGTHUCDAXOA) as TENCONGTHUC'), 'decision.KETLUAN',
                'decision.NGAYQUYETDINH as NGAYXULY',
            ]);

        $appeals = DB::table('xemxetkhangnghi as review')
            ->join('congvieckiemduyet as task', 'task.MAKHANGNGHI', '=', 'review.MAKHANGNGHI')
            ->where('review.NGUOIXEMXET', $moderatorId)
            ->where('task.LOAICONGVIEC', 'KHANGNGHI')
            ->select(['task.MACONGVIEC', 'task.LOAICONGVIEC', 'task.MAPHIENBAN', 'task.MABAOCAO', 'task.MAKHANGNGHI'])
            ->selectRaw('NULL as TENCONGTHUC')
            ->addSelect(['review.KETLUAN', 'review.NGAYKETLUAN as NGAYXULY']);

        return DB::query()->fromSub($decisions->unionAll($appeals), 'history')
            ->when($from, fn ($query) => $query->where('NGAYXULY', '>=', Carbon::parse($from, 'Asia/Ho_Chi_Minh')->startOfDay()->utc()))
            ->when($to, fn ($query) => $query->where('NGAYXULY', '<', Carbon::parse($to, 'Asia/Ho_Chi_Minh')->addDay()->startOfDay()->utc()))
            ->orderByDesc('NGAYXULY')->orderByDesc('MACONGVIEC')
            ->paginate(15, ['*'], 'history_page')->withQueryString()->fragment('lich-su-xu-ly');
    }

    public function assignModerator(Request $request): RedirectResponse
    {
        return $this->assignRole($request, 'moderator');
    }

    public function assignAdmin(Request $request): RedirectResponse
    {
        return $this->assignRole($request, 'admin');
    }

    public function revokeModerator(Request $request, int $userId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $moderatorRoleId = DB::table('vaitro')->where('TENVAITRO', 'moderator')->value('MAVAITRO');
        $adminId = (int) $request->user()->MANGUOIDUNG;
        $result = DB::transaction(function () use ($moderatorRoleId, $userId, $adminId): array {
            DB::table('vaitro')->where('MAVAITRO', $moderatorRoleId)->lockForUpdate()->first();
            User::query()->where('MANGUOIDUNG', $userId)->lockForUpdate()->first();
            $assignment = DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $userId)
                ->where('MAVAITRO', $moderatorRoleId)->where('TRANGTHAI', 'ACTIVE')->lockForUpdate()->first();
            if (! $assignment) {
                return ['status' => 'not_assigned', 'returned' => 0];
            }

            $returned = $this->returnModeratorTasks(
                $userId,
                $adminId,
                'ADMIN_TRA_VIEC',
                'Công việc được đưa lại vào hàng đợi sau khi Moderator xin nghỉ; nội dung và liên kết hồ sơ được giữ nguyên.'
            );
            DB::table('nguoidung_vaitro')->where('MANGANVAITRO', $assignment->MANGANVAITRO)->update([
                'NGUOIGO' => $adminId, 'TRANGTHAI' => 'INACTIVE', 'NGAYGO' => now(),
            ]);

            return ['status' => 'revoked', 'returned' => $returned];
        });

        return match ($result['status']) {
            'revoked' => back()->with('status', 'Đã gỡ quyền Moderator. Tài khoản vẫn hoạt động; '.$result['returned'].' công việc được đưa lại vào hàng đợi.'),
            default => back()->withErrors(['role' => 'Tài khoản hiện không có quyền Moderator đang hoạt động.']),
        };
    }

    public function lockAccount(Request $request, int $userId): RedirectResponse
    {
        $this->ensureAdmin($request);
        abort_if($userId === (int) $request->user()->MANGUOIDUNG, 403, 'Bạn không thể tự khóa tài khoản của mình.');

        $adminId = (int) $request->user()->MANGUOIDUNG;
        $adminRoleId = DB::table('vaitro')->where('TENVAITRO', 'admin')->value('MAVAITRO');
        $result = DB::transaction(function () use ($userId, $adminId, $adminRoleId): array {
            $user = DB::table('nguoidung')->where('MANGUOIDUNG', $userId)->lockForUpdate()->first();
            if (! $user) {
                return ['status' => 'not_found', 'returned' => 0];
            }
            if ($user->TRANGTHAI !== 'active') {
                return ['status' => 'not_active', 'returned' => 0];
            }

            if ($adminRoleId && DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $userId)
                ->where('MAVAITRO', $adminRoleId)->where('TRANGTHAI', 'ACTIVE')->exists()) {
                $activeAdmins = DB::table('nguoidung_vaitro as assignment')
                    ->join('nguoidung as account', 'account.MANGUOIDUNG', '=', 'assignment.MANGUOIDUNG')
                    ->where('assignment.MAVAITRO', $adminRoleId)
                    ->where('assignment.TRANGTHAI', 'ACTIVE')
                    ->where('account.TRANGTHAI', 'active')->count();
                if ($activeAdmins <= 1) {
                    return ['status' => 'last_admin', 'returned' => 0];
                }
            }

            $returned = $this->returnModeratorTasks(
                $userId,
                $adminId,
                'KHOA_TAI_KHOAN_TRA_VIEC',
                'Công việc được đưa lại vào hàng đợi khi tài khoản bị khóa; nội dung và lịch sử xử lý được giữ nguyên.'
            );
            DB::table('nguoidung')->where('MANGUOIDUNG', $userId)->update([
                'TRANGTHAI' => 'inactive',
                'NGAYCAPNHAT' => now(),
            ]);

            return ['status' => 'locked', 'returned' => $returned];
        });

        return match ($result['status']) {
            'locked' => back()->with('status', 'Đã khóa tài khoản. Người dùng chỉ xem được công thức; '.$result['returned'].' công việc đang xử lý được đưa lại vào hàng đợi.'),
            'last_admin' => back()->withErrors(['role' => 'Không thể khóa Admin hoạt động cuối cùng.']),
            'not_active' => back()->withErrors(['role' => 'Tài khoản không ở trạng thái hoạt động để khóa.']),
            default => back()->withErrors(['role' => 'Không tìm thấy tài khoản cần khóa.']),
        };
    }

    public function unlockAccount(Request $request, int $userId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $account = User::query()->where('MANGUOIDUNG', $userId)->first();
        if (! $account) {
            return back()->withErrors(['role' => 'Không tìm thấy tài khoản cần mở khóa.']);
        }
        if ($account->TRANGTHAI !== 'inactive') {
            return back()->withErrors(['role' => 'Tài khoản này hiện không bị khóa.']);
        }

        $account->forceFill(['TRANGTHAI' => 'active', 'NGAYCAPNHAT' => now()])->save();

        return back()->with('status', 'Đã mở khóa tài khoản. Các vai trò còn được gán đã hoạt động trở lại.');
    }

    private function returnModeratorTasks(int $userId, int $adminId, string $eventType, string $historyNote): int
    {
        $tasks = DB::table('congvieckiemduyet')->where('NGUOIXULY', $userId)
            ->where('TRANGTHAI', 'DANG_XU_LY')->lockForUpdate()->get(['MACONGVIEC', 'LOAICONGVIEC']);
        $now = now();

        foreach ($tasks as $task) {
            DB::table('congvieckiemduyet')->where('MACONGVIEC', $task->MACONGVIEC)->update([
                'NGUOIXULY' => null,
                'TRANGTHAI' => 'TRONG_HANG_DOI',
                'NGAYVAOHANGDOI' => $now,
                'HANXULY' => $now->copy()->addHours($task->LOAICONGVIEC === 'CONGTHUC' ? 24 : 48),
                'NGAYNHAN' => null,
                'NGAYCAPNHAT' => $now,
            ]);
            DB::table('lichsu_congviec')->insert([
                'MACONGVIEC' => $task->MACONGVIEC,
                'NGUOITHUCHIEN' => $adminId,
                'LOAISUKIEN' => $eventType,
                'NOIDUNG' => $historyNote,
                'NGAYTAO' => $now,
            ]);
        }

        return $tasks->count();
    }

    public function revokeAdmin(Request $request, int $userId): RedirectResponse
    {
        $this->ensureAdmin($request);
        $adminRoleId = DB::table('vaitro')->where('TENVAITRO', 'admin')->value('MAVAITRO');
        $result = DB::transaction(function () use ($adminRoleId, $userId, $request): string {
            DB::table('vaitro')->where('MAVAITRO', $adminRoleId)->lockForUpdate()->first();
            $activeAdmins = DB::table('nguoidung_vaitro')
                ->join('nguoidung', 'nguoidung.MANGUOIDUNG', '=', 'nguoidung_vaitro.MANGUOIDUNG')
                ->where('nguoidung_vaitro.MAVAITRO', $adminRoleId)
                ->where('nguoidung_vaitro.TRANGTHAI', 'ACTIVE')
                ->where('nguoidung.TRANGTHAI', 'active')
                ->lockForUpdate()->get(['nguoidung_vaitro.MANGANVAITRO', 'nguoidung_vaitro.MANGUOIDUNG']);
            if ($activeAdmins->pluck('MANGUOIDUNG')->unique()->count() <= 1) {
                return 'last_admin';
            }
            if (DB::table('congvieckiemduyet')->where('NGUOIXULY', $userId)->where('TRANGTHAI', 'DANG_XU_LY')->exists()) {
                return 'active_work';
            }
            $targetRows = $activeAdmins->where('MANGUOIDUNG', $userId);
            if ($targetRows->isEmpty()) {
                return 'not_admin';
            }
            DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $userId)
                ->where('MAVAITRO', $adminRoleId)->where('TRANGTHAI', 'ACTIVE')->update([
                    'NGUOIGO' => $request->user()->MANGUOIDUNG,
                    'TRANGTHAI' => 'INACTIVE',
                    'NGAYGO' => now(),
                ]);

            return 'revoked';
        });

        return match ($result) {
            'revoked' => back()->with('status', 'Đã thu hồi vai trò Admin; ít nhất một Admin hoạt động vẫn được giữ.'),
            'last_admin' => back()->withErrors(['role' => 'Không thể thu hồi vai trò Admin cuối cùng.']),
            'active_work' => back()->withErrors(['role' => 'Tài khoản còn công việc đang xử lý. Hãy hoàn tất hoặc xin Admin trả việc trước.']),
            default => back()->withErrors(['role' => 'Tài khoản hiện không có vai trò Admin hoạt động.']),
        };
    }

    private function assignRole(Request $request, string $roleName): RedirectResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate(['MANGUOIDUNG' => ['required', 'integer', 'exists:nguoidung,MANGUOIDUNG']]);
        $roleId = DB::table('vaitro')->where('TENVAITRO', $roleName)->value('MAVAITRO');
        abort_unless($roleId, 500);

        DB::transaction(function () use ($request, $data, $roleId): void {
            DB::table('vaitro')->where('MAVAITRO', $roleId)->lockForUpdate()->first();
            $user = User::query()->where('MANGUOIDUNG', $data['MANGUOIDUNG'])->lockForUpdate()->firstOrFail();
            abort_unless($user->TRANGTHAI === 'active', 422, 'Chỉ gán vai trò cho tài khoản đang hoạt động.');
            $exists = DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $user->MANGUOIDUNG)
                ->where('MAVAITRO', $roleId)->where('TRANGTHAI', 'ACTIVE')->exists();
            if ($exists) {
                return;
            }
            DB::table('nguoidung_vaitro')->insert([
                'MANGUOIDUNG' => $user->MANGUOIDUNG,
                'MAVAITRO' => $roleId,
                'NGUOIGAN' => $request->user()->MANGUOIDUNG,
                'TRANGTHAI' => 'ACTIVE',
                'NGAYGAN' => now(),
            ]);
        });

        return back()->with('status', 'Đã gán vai trò '.ucfirst($roleName).'; lịch sử các lần gán trước vẫn được lưu.');
    }

    private function revokeRole(Request $request, int $userId, string $roleName): RedirectResponse
    {
        $this->ensureAdmin($request);
        $roleId = DB::table('vaitro')->where('TENVAITRO', $roleName)->value('MAVAITRO');
        $result = DB::transaction(function () use ($request, $userId, $roleId): string {
            DB::table('vaitro')->where('MAVAITRO', $roleId)->lockForUpdate()->first();
            User::query()->where('MANGUOIDUNG', $userId)->lockForUpdate()->first();
            $assignment = DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $userId)
                ->where('MAVAITRO', $roleId)->where('TRANGTHAI', 'ACTIVE')->lockForUpdate()->first();
            if (! $assignment) {
                return 'not_assigned';
            }
            if (DB::table('congvieckiemduyet')->where('NGUOIXULY', $userId)->where('TRANGTHAI', 'DANG_XU_LY')->exists()) {
                return 'active_work';
            }
            DB::table('nguoidung_vaitro')->where('MANGUOIDUNG', $userId)
                ->where('MAVAITRO', $roleId)->where('TRANGTHAI', 'ACTIVE')->update([
                    'NGUOIGO' => $request->user()->MANGUOIDUNG,
                    'TRANGTHAI' => 'INACTIVE',
                    'NGAYGO' => now(),
                ]);

            return 'revoked';
        });

        return match ($result) {
            'revoked' => back()->with('status', 'Đã thu hồi vai trò; lịch sử gán vai trò được giữ lại.'),
            'active_work' => back()->withErrors(['role' => 'Tài khoản còn công việc đang xử lý. Hãy hoàn tất hoặc xin Admin trả việc trước khi thu hồi vai trò.']),
            default => back()->withErrors(['role' => 'Tài khoản hiện không có vai trò đang hoạt động.']),
        };
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()->hasRole('admin'), 403);
    }
}

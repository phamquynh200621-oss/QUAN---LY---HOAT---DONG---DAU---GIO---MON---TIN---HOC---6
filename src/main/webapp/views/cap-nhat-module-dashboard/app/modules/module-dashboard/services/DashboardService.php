<?php
/**
 * Nghiệp vụ trang tổng quan: dựng các "thẻ" số liệu, các danh sách ngắn và lối tắt theo vai trò.
 * Chỉ dùng số liệu của các chức năng đã có. Liên kết chỉ xuất hiện khi module tương ứng có mặt và vai trò đủ quyền.
 *
 * Cấu trúc trả về (cũng là nội dung API /api/dashboard):
 *   cards   [ {label, value, sub, url, tone: default|warn|good} ]
 *   lists   [ {title, empty, more_url, items: [ {title, sub, url, badge: {label, class}|null} ]} ]
 *   actions [ {label, url} ]  lối tắt
 */
final class DashboardService
{
    private const LIST_SIZE = 5;

    /** @return array<string,mixed> */
    public static function build(): array
    {
        $user = Auth::user();
        $role = (string) ($user['role_code'] ?? '');

        $data = match ($role) {
            'ADMIN' => self::admin(),
            'PHT'   => self::principal(),
            'TTCM'  => self::teamLeader((int) $user['id']),
            default => self::teacher((int) $user['id']),
        };

        return [
            'greeting' => 'Xin chào, ' . $user['full_name'],
            'role'     => $user['role_name'],
        ] + $data;
    }

    // ======================= Từng vai trò =======================

    /** @return array<string,mixed> */
    private static function admin(): array
    {
        $users      = DashboardModel::userCounts();
        $activities = DashboardModel::activityCounts(null);
        $pending    = ($activities['pending_team'] ?? 0) + ($activities['pending_school'] ?? 0);
        $backup     = DashboardModel::lastBackup();

        $backupSub = $backup['last_status'] === 'failed' ? 'Lần sao lưu gần nhất bị lỗi' : ($backup['type'] === 'auto' ? 'Sao lưu tự động' : ($backup['created_at'] ? 'Sao lưu thủ công' : 'Hãy tạo bản sao lưu đầu tiên'));

        $cards = [
            self::card('Tài khoản đang hoạt động', (string) $users['active'], $users['locked'] . ' tài khoản đã khóa', self::link('module-user', '/admin/users', 3)),
            self::card('Hoạt động', (string) array_sum($activities), ($activities['approved'] ?? 0) . ' đã duyệt', self::link('module-activity', '/activities', 9)),
            self::card('Đang chờ duyệt', (string) $pending, 'Chờ tổ trưởng hoặc cấp trường', null, $pending > 0 ? 'warn' : 'default'),
            self::card('Sao lưu gần nhất', $backup['created_at'] ? self::time($backup['created_at']) : 'Chưa có', $backupSub, self::link('module-backup', '/backups', 21),
                $backup['last_status'] === 'failed' || $backup['created_at'] === null ? 'warn' : 'default'),
        ];

        $logs = array_map(static fn (array $l): array => [
            'title' => LogService::actionLabel((string) $l['action']) . ($l['detail'] ? ': ' . $l['detail'] : ''),
            'sub'   => ($l['full_name'] ?? 'Chưa đăng nhập') . ' · ' . self::time($l['created_at']),
            'url'   => null,
            'badge' => $l['status'] === 'failed' ? ['Thất bại', 'text-bg-danger'] : null,
        ], module_exists('module-log') ? DashboardModel::recentLogs(8) : []);

        return [
            'cards'   => $cards,
            'lists'   => [self::lst('Thao tác gần đây', 'Chưa có thao tác nào được ghi lại.', $logs, self::link('module-log', '/logs/system', 25))],
            'actions' => self::actions([
                ['Thêm tài khoản', self::link('module-user', '/admin/users', 3)],
                ['Quản lý hoạt động', self::link('module-activity', '/activities', 9)],
                ['Tạo bản sao lưu', self::link('module-backup', '/backups', 19)],
                ['Báo cáo quản trị', self::link('module-report', '/reports/system', 25)],
            ]),
        ];
    }

    /** @return array<string,mixed> */
    private static function principal(): array
    {
        $activities = DashboardModel::activityCounts(null);
        $results    = DashboardModel::resultStats(30);
        $sessions   = DashboardModel::sessionCounts(30, null);
        $waiting    = $activities['pending_school'] ?? 0;

        $cards = [
            self::card('Chờ cấp trường duyệt', (string) $waiting, 'Hoạt động cần bạn xem xét', self::link('module-approval', '/approvals', 10, 'D'), $waiting > 0 ? 'warn' : 'default'),
            self::card('Hoạt động đã duyệt', (string) ($activities['approved'] ?? 0), 'Sẵn sàng để giáo viên tổ chức', self::link('module-activity', '/activities', 9)),
            self::card('Kết quả 30 ngày qua', (string) $results['total'], 'Điểm trung bình: ' . ($results['avg_score'] === null ? '—' : number_format($results['avg_score'], 2, ',', '.')), self::link('module-report', '/reports', 18)),
            self::card('Phiên hoạt động 30 ngày qua', (string) $sessions['total'], $sessions['finished'] . ' phiên đã kết thúc', self::link('module-result', '/results', 17)),
        ];

        return [
            'cards'   => $cards,
            'lists'   => [self::pendingList('pending_school', 'Chờ cấp trường duyệt', 'Không có hoạt động nào đang chờ bạn duyệt.')],
            'actions' => self::actions([
                ['Duyệt hoạt động', self::link('module-approval', '/approvals', 10, 'D')],
                ['Thống kê, báo cáo', self::link('module-report', '/reports', 18)],
                ['Xem kết quả học sinh', self::link('module-result', '/results', 17)],
                ['Nhật ký sao lưu', self::link('module-log', '/logs/backups', 23)],
            ]),
        ];
    }

    /** @return array<string,mixed> */
    private static function teamLeader(int $userId): array
    {
        $all      = DashboardModel::activityCounts(null);
        $mine     = DashboardModel::activityCounts($userId);
        $sessions = DashboardModel::sessionCounts(30, $userId);
        $waiting  = $all['pending_team'] ?? 0;
        $attention = ($mine['need_edit'] ?? 0) + ($mine['rejected'] ?? 0);

        $cards = [
            self::card('Chờ tổ trưởng duyệt', (string) $waiting, 'Hoạt động của giáo viên trong tổ', self::link('module-approval', '/approvals', 10, 'D'), $waiting > 0 ? 'warn' : 'default'),
            self::card('Hoạt động của tôi', (string) array_sum($mine), ($mine['approved'] ?? 0) . ' đã duyệt, ' . $attention . ' cần xử lý', self::link('module-search', '/activities?mine=1', 11), $attention > 0 ? 'warn' : 'default'),
            self::card('Phiên của tôi (30 ngày)', (string) $sessions['total'], $sessions['finished'] . ' phiên đã kết thúc', self::link('module-session', '/sessions', 15)),
            self::unreadCard(),
        ];

        return [
            'cards'   => array_values(array_filter($cards)),
            'lists'   => array_values(array_filter([
                self::pendingList('pending_team', 'Chờ bạn duyệt', 'Không có hoạt động nào đang chờ bạn duyệt.'),
                self::attentionList($userId),
                self::sessionList($userId),
            ])),
            'actions' => self::actions([
                ['Duyệt hoạt động', self::link('module-approval', '/approvals', 10, 'D')],
                ['Thêm hoạt động', self::link('module-activity', '/activities/create', 7, 'T')],
                ['Tổ chức hoạt động', self::link('module-session', '/sessions/select', 14, 'T')],
                ['Báo cáo chuyên môn', self::link('module-report', '/reports?type=activities', 18)],
            ]),
        ];
    }

    /** @return array<string,mixed> */
    private static function teacher(int $userId): array
    {
        $mine      = DashboardModel::activityCounts($userId);
        $waiting   = ($mine['pending_team'] ?? 0) + ($mine['pending_school'] ?? 0);
        $attention = ($mine['need_edit'] ?? 0) + ($mine['rejected'] ?? 0);

        $cards = [
            self::card('Hoạt động của tôi', (string) array_sum($mine), ($mine['approved'] ?? 0) . ' đã duyệt', self::link('module-search', '/activities?mine=1', 11)),
            self::card('Đang chờ duyệt', (string) $waiting, 'Đã gửi tổ trưởng hoặc cấp trường', null),
            self::card('Cần chỉnh sửa', (string) $attention, 'Bị trả về hoặc từ chối', self::link('module-search', '/activities?mine=1', 11), $attention > 0 ? 'warn' : 'good'),
            self::unreadCard(),
        ];

        return [
            'cards'   => array_values(array_filter($cards)),
            'lists'   => array_values(array_filter([self::attentionList($userId), self::sessionList($userId)])),
            'actions' => self::actions([
                ['Tổ chức hoạt động', self::link('module-session', '/sessions/select', 14, 'T')],
                ['Thêm hoạt động', self::link('module-activity', '/activities/create', 7, 'T')],
                ['Tra cứu hoạt động', self::link('module-search', '/activities', 11)],
                ['Kết quả học sinh', self::link('module-result', '/results', 17)],
            ]),
        ];
    }

    // ======================= Dựng thẻ và danh sách =======================

    /** @return array<string,mixed> */
    private static function card(string $label, string $value, ?string $sub, ?string $url, string $tone = 'default'): array
    {
        return ['label' => $label, 'value' => $value, 'sub' => $sub, 'url' => $url, 'tone' => $tone];
    }

    /** Thẻ thông báo chưa đọc; null nếu chưa có module thông báo. @return array<string,mixed>|null */
    private static function unreadCard(): ?array
    {
        if (!module_exists('module-notification')) {
            return null;
        }
        $count = Notification::unreadCount((int) Auth::id());
        return self::card('Thông báo chưa đọc', (string) $count, 'Kết quả duyệt hoạt động', url('/notifications'), $count > 0 ? 'warn' : 'default');
    }

    /**
     * @param array<int,array<string,mixed>> $items
     * @return array<string,mixed>
     */
    private static function lst(string $title, string $empty, array $items, ?string $moreUrl = null): array
    {
        return ['title' => $title, 'empty' => $empty, 'items' => $items, 'more_url' => $moreUrl];
    }

    /** Danh sách hoạt động đang chờ duyệt ở một trạng thái; null nếu chưa có module duyệt. @return array<string,mixed>|null */
    private static function pendingList(string $status, string $title, string $empty): ?array
    {
        if (!module_exists('module-approval')) {
            return null;
        }
        $items = array_map(static fn (array $a): array => [
            'title' => $a['title'],
            'sub'   => 'Người tạo: ' . $a['creator_name'] . ' · ' . self::time($a['updated_at']),
            'url'   => url('/approvals/' . (int) $a['id']),
            'badge' => null,
        ], DashboardModel::pendingQueue($status, self::LIST_SIZE));

        return self::lst($title, $empty, $items, self::link('module-approval', '/approvals', 10, 'D'));
    }

    /** Hoạt động của tôi cần xử lý; null nếu chưa có module hoạt động. @return array<string,mixed>|null */
    private static function attentionList(int $userId): ?array
    {
        if (!module_exists('module-activity')) {
            return null;
        }
        $labels = ActivityService::STATUS_LABELS;
        $badges = ActivityService::STATUS_BADGES;
        $items  = array_map(static fn (array $a): array => [
            'title' => $a['title'],
            'sub'   => 'Cập nhật ' . self::time($a['updated_at']),
            'url'   => url('/activities/' . (int) $a['id']),
            'badge' => [$labels[$a['status']] ?? $a['status'], $badges[$a['status']] ?? 'text-bg-secondary'],
        ], DashboardModel::needAttention($userId, self::LIST_SIZE));

        return self::lst('Hoạt động cần chỉnh sửa', 'Không có hoạt động nào cần chỉnh sửa.', $items);
    }

    /** Phiên gần đây của tôi; null nếu chưa có module tổ chức. @return array<string,mixed>|null */
    private static function sessionList(int $userId): ?array
    {
        if (!module_exists('module-session')) {
            return null;
        }
        $labels = SessionService::STATUS_LABELS;
        $badges = SessionService::STATUS_BADGES;
        $items  = array_map(static fn (array $s): array => [
            'title' => $s['title'],
            'sub'   => ($s['class_code'] ? 'Lớp ' . $s['class_code'] . ' · ' : '') . self::time($s['created_at']),
            'url'   => url($s['status'] === 'selected' ? '/sessions/' . (int) $s['id'] . '/config' : '/sessions/' . (int) $s['id']),
            'badge' => [$labels[$s['status']] ?? $s['status'], $badges[$s['status']] ?? 'text-bg-secondary'],
        ], DashboardModel::recentSessions($userId, self::LIST_SIZE));

        return self::lst('Phiên hoạt động gần đây của tôi', 'Bạn chưa tổ chức hoạt động nào.', $items, self::link('module-session', '/sessions', 15));
    }

    /**
     * Lối tắt: bỏ những mục không có đường dẫn (module chưa có hoặc không đủ quyền).
     * @param array<int,array{0:string,1:?string}> $candidates
     * @return array<int,array{label:string,url:string}>
     */
    private static function actions(array $candidates): array
    {
        $actions = [];
        foreach ($candidates as [$label, $url]) {
            if ($url !== null) {
                $actions[] = ['label' => $label, 'url' => $url];
            }
        }
        return $actions;
    }

    /** Đường dẫn chỉ khi module có mặt và người dùng đủ quyền ở dòng chức năng. */
    private static function link(string $module, string $path, ?int $function = null, string $need = 'C'): ?string
    {
        if (!module_exists($module)) {
            return null;
        }
        if ($function !== null && !Permission::can($function, $need)) {
            return null;
        }
        return url($path);
    }

    private static function time(?string $datetime): string
    {
        return $datetime === null ? '' : date('d/m/Y H:i', (int) strtotime($datetime));
    }
}

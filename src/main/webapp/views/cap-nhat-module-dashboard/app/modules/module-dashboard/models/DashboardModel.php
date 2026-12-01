<?php
/** Model DashboardModel: các truy vấn tổng hợp nhỏ (chỉ đọc) cho trang tổng quan. */
final class DashboardModel extends Model
{
    /** Số hoạt động theo trạng thái (không tính đã xóa); $createdBy null = tất cả. @return array<string,int> */
    public static function activityCounts(?int $createdBy): array
    {
        $sql    = "SELECT status, COUNT(*) AS total FROM activities WHERE status <> 'inactive'";
        $params = [];
        if ($createdBy !== null) {
            $sql    .= ' AND created_by = ?';
            $params[] = $createdBy;
        }
        $map = [];
        foreach (self::all($sql . ' GROUP BY status', $params) as $row) {
            $map[$row['status']] = (int) $row['total'];
        }
        return $map;
    }

    /** @return array{active:int,locked:int} */
    public static function userCounts(): array
    {
        $row = self::one("SELECT COALESCE(SUM(status = 'active'), 0) AS active, COALESCE(SUM(status = 'locked'), 0) AS locked FROM users") ?? [];
        return ['active' => (int) ($row['active'] ?? 0), 'locked' => (int) ($row['locked'] ?? 0)];
    }

    /** Bản sao lưu gần nhất và kết quả lần sao lưu gần nhất. @return array{created_at:?string,type:?string,last_status:?string} */
    public static function lastBackup(): array
    {
        $backup = self::one('SELECT created_at, type FROM backups ORDER BY created_at DESC, id DESC LIMIT 1');
        $run    = self::one("SELECT status FROM backup_logs WHERE operation = 'backup' ORDER BY started_at DESC, id DESC LIMIT 1");
        return [
            'created_at'  => $backup['created_at'] ?? null,
            'type'        => $backup['type'] ?? null,
            'last_status' => $run['status'] ?? null,
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function recentLogs(int $limit): array
    {
        $limit = max(1, $limit);
        return self::all(
            "SELECT l.action, l.detail, l.status, l.created_at, u.full_name
               FROM system_logs l LEFT JOIN users u ON u.id = l.user_id
              ORDER BY l.created_at DESC, l.id DESC LIMIT {$limit}"
        );
    }

    /** Hàng chờ duyệt ở một trạng thái, cũ nhất trước. @return array<int,array<string,mixed>> */
    public static function pendingQueue(string $status, int $limit): array
    {
        $limit = max(1, $limit);
        return self::all(
            "SELECT a.id, a.title, a.updated_at, u.full_name AS creator_name
               FROM activities a JOIN users u ON u.id = a.created_by
              WHERE a.status = ? ORDER BY a.updated_at ASC, a.id ASC LIMIT {$limit}",
            [$status]
        );
    }

    /** Hoạt động của một người ở các trạng thái cần xử lý (cần sửa, bị từ chối). @return array<int,array<string,mixed>> */
    public static function needAttention(int $userId, int $limit): array
    {
        $limit = max(1, $limit);
        return self::all(
            "SELECT id, title, status, updated_at FROM activities
              WHERE created_by = ? AND status IN ('need_edit', 'rejected')
              ORDER BY updated_at DESC, id DESC LIMIT {$limit}",
            [$userId]
        );
    }

    /** Phiên gần đây của một người. @return array<int,array<string,mixed>> */
    public static function recentSessions(int $userId, int $limit): array
    {
        $limit = max(1, $limit);
        return self::all(
            "SELECT s.id, s.status, s.created_at, a.title, c.code AS class_code
               FROM class_sessions s JOIN activities a ON a.id = s.activity_id LEFT JOIN classes c ON c.id = s.class_id
              WHERE s.teacher_id = ? ORDER BY s.created_at DESC, s.id DESC LIMIT {$limit}",
            [$userId]
        );
    }

    /** Số phiên trong N ngày gần đây; $teacherId null = tất cả. @return array{total:int,finished:int} */
    public static function sessionCounts(int $days, ?int $teacherId): array
    {
        $sql    = "SELECT COUNT(*) AS total, COALESCE(SUM(status = 'finished'), 0) AS finished FROM class_sessions WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";
        $params = [max(1, $days)];
        if ($teacherId !== null) {
            $sql     .= ' AND teacher_id = ?';
            $params[] = $teacherId;
        }
        $row = self::one($sql, $params) ?? [];
        return ['total' => (int) ($row['total'] ?? 0), 'finished' => (int) ($row['finished'] ?? 0)];
    }

    /** Kết quả đã lưu chính thức trong N ngày gần đây. @return array{total:int,avg_score:?float} */
    public static function resultStats(int $days): array
    {
        $row = self::one(
            "SELECT COUNT(*) AS total, AVG(score) AS avg_score FROM results
              WHERE save_status = 'saved' AND updated_at >= DATE_SUB(NOW(), INTERVAL ? DAY)",
            [max(1, $days)]
        ) ?? [];
        return ['total' => (int) ($row['total'] ?? 0), 'avg_score' => ($row['avg_score'] ?? null) === null ? null : (float) $row['avg_score']];
    }
}

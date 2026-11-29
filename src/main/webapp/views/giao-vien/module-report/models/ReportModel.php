<?php
/**
 * Model ReportModel: các truy vấn tổng hợp (chỉ đọc) cho báo cáo.
 * Mọi điều kiện lọc đi qua tham số ? của PDO; tên bảng, cột là hằng số trong mã nguồn.
 */
final class ReportModel extends Model
{
    // ======================= Kết quả học sinh (chỉ tính kết quả đã lưu chính thức) =======================

    private const RESULT_FROM = "FROM results r
        JOIN classes c ON c.id = r.class_id
        JOIN activities a ON a.id = r.activity_id
        JOIN lessons l ON l.id = a.lesson_id";

    /** @param array<string,mixed> $f @return array{0:string,1:array<int,mixed>} */
    private static function resultWhere(array $f): array
    {
        $sql    = ["r.save_status = 'saved'"];
        $params = [];
        if ($f['from'] !== null)        { $sql[] = 'r.updated_at >= ?'; $params[] = $f['from'] . ' 00:00:00'; }
        if ($f['to'] !== null)          { $sql[] = 'r.updated_at <= ?'; $params[] = $f['to'] . ' 23:59:59'; }
        if ($f['class_id'] !== null)    { $sql[] = 'r.class_id = ?';    $params[] = $f['class_id']; }
        if ($f['grade'] !== null)       { $sql[] = 'c.grade = ?';       $params[] = $f['grade']; }
        if ($f['lesson_id'] !== null)   { $sql[] = 'a.lesson_id = ?';   $params[] = $f['lesson_id']; }
        if ($f['activity_id'] !== null) { $sql[] = 'r.activity_id = ?'; $params[] = $f['activity_id']; }
        return ['WHERE ' . implode(' AND ', $sql), $params];
    }

    /** @param array<string,mixed> $f @return array<string,mixed> */
    public static function resultSummary(array $f): array
    {
        [$where, $params] = self::resultWhere($f);
        return self::one(
            'SELECT COUNT(*) AS total, COUNT(DISTINCT r.student_id) AS students, COUNT(DISTINCT r.session_id) AS sessions,
                    COUNT(r.score) AS scored, AVG(r.score) AS avg_score, MAX(r.score) AS max_score, MIN(r.score) AS min_score '
            . self::RESULT_FROM . " {$where}",
            $params
        ) ?? [];
    }

    /** @param array<string,mixed> $f @return array<int,array<string,mixed>> */
    public static function resultByClass(array $f): array
    {
        [$where, $params] = self::resultWhere($f);
        return self::all(
            'SELECT c.id, c.code, c.grade, COUNT(*) AS total, COUNT(DISTINCT r.student_id) AS students,
                    COUNT(r.score) AS scored, AVG(r.score) AS avg_score '
            . self::RESULT_FROM . " {$where} GROUP BY c.id, c.code, c.grade ORDER BY c.grade, c.code",
            $params
        );
    }

    /** @param array<string,mixed> $f @return array<int,array<string,mixed>> */
    public static function resultByGrade(array $f): array
    {
        [$where, $params] = self::resultWhere($f);
        return self::all(
            'SELECT c.grade, COUNT(*) AS total, COUNT(DISTINCT r.student_id) AS students,
                    COUNT(r.score) AS scored, AVG(r.score) AS avg_score '
            . self::RESULT_FROM . " {$where} GROUP BY c.grade ORDER BY c.grade",
            $params
        );
    }

    /** @param array<string,mixed> $f @return array<int,array<string,mixed>> */
    public static function resultByLesson(array $f): array
    {
        [$where, $params] = self::resultWhere($f);
        return self::all(
            'SELECT l.id, l.name, COUNT(*) AS total, COUNT(r.score) AS scored, AVG(r.score) AS avg_score '
            . self::RESULT_FROM . " {$where} GROUP BY l.id, l.name ORDER BY l.name",
            $params
        );
    }

    /** Số lượt theo mức đánh giá. @param array<string,mixed> $f @return array<string,int> */
    public static function resultRatings(array $f): array
    {
        [$where, $params] = self::resultWhere($f);
        $rows = self::all(
            'SELECT r.rating_level, COUNT(*) AS total ' . self::RESULT_FROM
            . " {$where} AND r.rating_level IS NOT NULL GROUP BY r.rating_level",
            $params
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['rating_level']] = (int) $row['total'];
        }
        return $map;
    }

    // ======================= Hoạt động (báo cáo của Tổ trưởng) =======================

    private const ACTIVITY_FROM = "FROM activities a
        JOIN lessons l ON l.id = a.lesson_id
        JOIN activity_types y ON y.id = a.type_id
        JOIN users u ON u.id = a.created_by";

    private const STATUS_SUMS = "COUNT(*) AS total,
        SUM(a.status = 'approved') AS approved,
        SUM(a.status = 'pending_team') AS pending_team,
        SUM(a.status = 'pending_school') AS pending_school,
        SUM(a.status = 'rejected') AS rejected,
        SUM(a.status = 'need_edit') AS need_edit";

    /** @param array<string,mixed> $f @return array{0:string,1:array<int,mixed>} */
    private static function activityWhere(array $f): array
    {
        $sql    = ["a.status <> 'inactive'"];
        $params = [];
        if ($f['from'] !== null)       { $sql[] = 'a.created_at >= ?'; $params[] = $f['from'] . ' 00:00:00'; }
        if ($f['to'] !== null)         { $sql[] = 'a.created_at <= ?'; $params[] = $f['to'] . ' 23:59:59'; }
        if ($f['lesson_id'] !== null)  { $sql[] = 'a.lesson_id = ?';   $params[] = $f['lesson_id']; }
        if ($f['teacher_id'] !== null) { $sql[] = 'a.created_by = ?';  $params[] = $f['teacher_id']; }
        if ($f['type_id'] !== null)    { $sql[] = 'a.type_id = ?';     $params[] = $f['type_id']; }
        return ['WHERE ' . implode(' AND ', $sql), $params];
    }

    /** @param array<string,mixed> $f @return array<string,mixed> */
    public static function activitySummary(array $f): array
    {
        [$where, $params] = self::activityWhere($f);
        return self::one('SELECT ' . self::STATUS_SUMS . ' ' . self::ACTIVITY_FROM . " {$where}", $params) ?? [];
    }

    /** @param array<string,mixed> $f @return array<int,array<string,mixed>> */
    public static function activityByLesson(array $f): array
    {
        [$where, $params] = self::activityWhere($f);
        return self::all('SELECT l.id, l.name, ' . self::STATUS_SUMS . ' ' . self::ACTIVITY_FROM . " {$where} GROUP BY l.id, l.name ORDER BY l.name", $params);
    }

    /** @param array<string,mixed> $f @return array<int,array<string,mixed>> */
    public static function activityByTeacher(array $f): array
    {
        [$where, $params] = self::activityWhere($f);
        return self::all('SELECT u.id, u.full_name AS name, ' . self::STATUS_SUMS . ' ' . self::ACTIVITY_FROM . " {$where} GROUP BY u.id, u.full_name ORDER BY u.full_name", $params);
    }

    /** @param array<string,mixed> $f @return array<int,array<string,mixed>> */
    public static function activityByType(array $f): array
    {
        [$where, $params] = self::activityWhere($f);
        return self::all('SELECT y.id, y.name, ' . self::STATUS_SUMS . ' ' . self::ACTIVITY_FROM . " {$where} GROUP BY y.id, y.name ORDER BY y.name", $params);
    }

    // ======================= Báo cáo quản trị =======================

    /** Tài khoản theo vai trò. @return array<int,array<string,mixed>> */
    public static function accountsByRole(): array
    {
        return self::all(
            "SELECT r.id, r.name, COUNT(u.id) AS total, COALESCE(SUM(u.status = 'active'), 0) AS active, COALESCE(SUM(u.status = 'locked'), 0) AS locked
               FROM roles r LEFT JOIN users u ON u.role_id = r.id GROUP BY r.id, r.name ORDER BY r.id"
        );
    }

    /** Số tài khoản tạo mới và số tài khoản có đăng nhập trong khoảng ngày. @param array<string,mixed> $f @return array{created:int,logged_in:int} */
    public static function accountActivity(array $f): array
    {
        $created = self::rangeCount('users', 'created_at', $f);
        $login   = self::rangeCount('users', 'last_login_at', $f);
        return ['created' => $created, 'logged_in' => $login];
    }

    /** Hoạt động theo trạng thái trong khoảng ngày tạo. @param array<string,mixed> $f @return array<string,int> */
    public static function activitiesByStatus(array $f): array
    {
        [$where, $params] = self::rangeWhere('a.created_at', $f);
        $map = [];
        foreach (self::all("SELECT a.status, COUNT(*) AS total FROM activities a {$where} GROUP BY a.status", $params) as $row) {
            $map[$row['status']] = (int) $row['total'];
        }
        return $map;
    }

    /** Phiên tổ chức theo trạng thái trong khoảng ngày. @param array<string,mixed> $f @return array<string,int> */
    public static function sessionsByStatus(array $f): array
    {
        [$where, $params] = self::rangeWhere('s.created_at', $f);
        $map = [];
        foreach (self::all("SELECT s.status, COUNT(*) AS total FROM class_sessions s {$where} GROUP BY s.status", $params) as $row) {
            $map[$row['status']] = (int) $row['total'];
        }
        return $map;
    }

    /** Kết quả học sinh theo trạng thái lưu trong khoảng ngày. @param array<string,mixed> $f @return array<string,int> */
    public static function resultsBySaveStatus(array $f): array
    {
        [$where, $params] = self::rangeWhere('r.created_at', $f);
        $map = [];
        foreach (self::all("SELECT r.save_status, COUNT(*) AS total FROM results r {$where} GROUP BY r.save_status", $params) as $row) {
            $map[$row['save_status']] = (int) $row['total'];
        }
        return $map;
    }

    // ======================= Danh sách cho ô lọc =======================

    /** @return int[] */
    public static function grades(): array
    {
        return array_map('intval', array_column(self::all('SELECT DISTINCT grade FROM classes ORDER BY grade'), 'grade'));
    }

    /** Người đã tạo hoạt động. @return array<int,array<string,mixed>> */
    public static function creators(): array
    {
        return self::all('SELECT DISTINCT u.id, u.full_name FROM users u JOIN activities a ON a.created_by = u.id ORDER BY u.full_name');
    }

    // ======================= Hỗ trợ =======================

    /** @param array<string,mixed> $f @return array{0:string,1:array<int,mixed>} */
    private static function rangeWhere(string $column, array $f): array
    {
        $sql    = [];
        $params = [];
        if ($f['from'] !== null) { $sql[] = $column . ' >= ?'; $params[] = $f['from'] . ' 00:00:00'; }
        if ($f['to'] !== null)   { $sql[] = $column . ' <= ?'; $params[] = $f['to'] . ' 23:59:59'; }
        return [$sql === [] ? '' : 'WHERE ' . implode(' AND ', $sql), $params];
    }

    /** @param array<string,mixed> $f */
    private static function rangeCount(string $table, string $column, array $f): int
    {
        [$where, $params] = self::rangeWhere($column, $f);
        $where = $where === '' ? "WHERE {$column} IS NOT NULL" : $where;
        $row = self::one("SELECT COUNT(*) AS total FROM {$table} {$where}", $params);
        return (int) ($row['total'] ?? 0);
    }
}

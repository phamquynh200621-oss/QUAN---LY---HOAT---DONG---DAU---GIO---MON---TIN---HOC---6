<?php
/** Model ActivityReview (bảng activity_reviews) và các truy vấn hàng chờ duyệt. */
final class ActivityReview extends Model
{
    public static function add(int $activityId, int $reviewerId, string $level, string $decision, ?string $note): int
    {
        return self::insert(
            'INSERT INTO activity_reviews (activity_id, reviewer_id, level, decision, note) VALUES (?, ?, ?, ?, ?)',
            [$activityId, $reviewerId, $level, $decision, $note === '' ? null : $note]
        );
    }

    /**
     * Chuyển trạng thái chỉ khi hoạt động vẫn đang ở trạng thái $from (tránh hai người duyệt cùng lúc).
     * @return int số dòng đổi: 1 nếu thành công, 0 nếu trạng thái đã khác
     */
    public static function transition(int $activityId, string $from, string $to): int
    {
        return self::run('UPDATE activities SET status = ? WHERE id = ? AND status = ?', [$to, $activityId, $from]);
    }

    /** Lịch sử duyệt của một hoạt động, mới nhất trước. @return array<int,array<string,mixed>> */
    public static function forActivity(int $activityId): array
    {
        return self::all(
            'SELECT r.id, r.level, r.decision, r.note, r.created_at, u.full_name AS reviewer_name
               FROM activity_reviews r JOIN users u ON u.id = r.reviewer_id
              WHERE r.activity_id = ? ORDER BY r.created_at DESC, r.id DESC',
            [$activityId]
        );
    }

    /** Hàng chờ: hoạt động đang ở trạng thái $status, cũ nhất trước. @return array<int,array<string,mixed>> */
    public static function pending(string $status, int $limit, int $offset): array
    {
        $limit  = max(1, $limit);
        $offset = max(0, $offset);

        return self::all(
            "SELECT a.id, a.title, a.status, a.created_by, a.updated_at,
                    t.name AS topic_name, l.name AS lesson_name, y.name AS type_name, u.full_name AS creator_name
               FROM activities a
               JOIN topics t ON t.id = a.topic_id
               JOIN lessons l ON l.id = a.lesson_id
               JOIN activity_types y ON y.id = a.type_id
               JOIN users u ON u.id = a.created_by
              WHERE a.status = ?
              ORDER BY a.updated_at ASC, a.id ASC LIMIT {$limit} OFFSET {$offset}",
            [$status]
        );
    }

    public static function countPending(string $status): int
    {
        $row = self::one('SELECT COUNT(*) AS total FROM activities WHERE status = ?', [$status]);
        return (int) ($row['total'] ?? 0);
    }
}

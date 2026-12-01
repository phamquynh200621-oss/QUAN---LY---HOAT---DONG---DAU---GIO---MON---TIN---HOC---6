<?php
/** Model Notification (bảng notifications): thông báo gửi cho từng người dùng. */
final class Notification extends Model
{
    public static function add(int $userId, ?int $activityId, string $type, string $title, ?string $message): int
    {
        return self::insert(
            'INSERT INTO notifications (user_id, activity_id, type, title, message) VALUES (?, ?, ?, ?, ?)',
            [$userId, $activityId, $type, $title, $message]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function listFor(int $userId, bool $unreadOnly, int $limit, int $offset): array
    {
        $limit  = max(1, $limit);
        $offset = max(0, $offset);
        $extra  = $unreadOnly ? ' AND is_read = 0' : '';

        return self::all(
            "SELECT id, activity_id, type, title, message, is_read, created_at
               FROM notifications WHERE user_id = ?{$extra}
              ORDER BY created_at DESC, id DESC LIMIT {$limit} OFFSET {$offset}",
            [$userId]
        );
    }

    public static function countFor(int $userId, bool $unreadOnly): int
    {
        $extra = $unreadOnly ? ' AND is_read = 0' : '';
        $row   = self::one("SELECT COUNT(*) AS total FROM notifications WHERE user_id = ?{$extra}", [$userId]);
        return (int) ($row['total'] ?? 0);
    }

    public static function unreadCount(int $userId): int
    {
        return self::countFor($userId, true);
    }

    /** Đánh dấu đã đọc một thông báo của chính người dùng; true nếu thông báo tồn tại. */
    public static function markRead(int $id, int $userId): bool
    {
        if (self::one('SELECT id FROM notifications WHERE id = ? AND user_id = ? LIMIT 1', [$id, $userId]) === null) {
            return false;
        }
        self::run('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
        return true;
    }

    public static function markAllRead(int $userId): int
    {
        return self::run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    }
}

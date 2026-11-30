<?php
/**
 * Nghiệp vụ thông báo.
 *  - notify(): module-approval gọi để báo kết quả duyệt cho người tạo hoạt động.
 *  - Người dùng xem danh sách (lọc chưa đọc), đánh dấu đã đọc từng thông báo hoặc tất cả.
 */
final class NotificationService
{
    public const PER_PAGE = 20;

    /** type => [nhãn, lớp badge] */
    public const TYPES = [
        'approved'  => ['Đã duyệt',          'text-bg-success'],
        'forwarded' => ['Chuyển cấp trường', 'text-bg-info'],
        'rejected'  => ['Bị từ chối',        'text-bg-danger'],
        'need_edit' => ['Cần chỉnh sửa',     'text-bg-warning'],
    ];

    /** Tạo thông báo cho một người dùng. Ném ngoại lệ nếu lỗi để giao dịch gọi nó được hoàn tác. */
    public static function notify(int $userId, ?int $activityId, string $type, string $title, ?string $message): void
    {
        Notification::add(
            $userId,
            $activityId,
            $type,
            mb_substr($title, 0, 200),
            $message === null || $message === '' ? null : mb_substr($message, 0, 500)
        );
    }

    /**
     * @param array<string,mixed> $input thường là $request->all()
     * @return array{items:array<int,array<string,mixed>>,pager:array<string,int>,unreadOnly:bool,unreadCount:int}
     */
    public static function listing(array $input): array
    {
        $userId     = (int) Auth::id();
        $unreadOnly = !empty($input['unread']) && (string) $input['unread'] !== '0';

        $total = Notification::countFor($userId, $unreadOnly);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($pages, max(1, (int) ($input['page'] ?? 1)));

        $items = array_map(static function (array $row): array {
            [$label, $badge] = self::TYPES[$row['type']] ?? [$row['type'], 'text-bg-secondary'];
            return [
                'id'         => (int) $row['id'],
                'type'       => $row['type'],
                'type_label' => $label,
                'type_badge' => $badge,
                'title'      => $row['title'],
                'message'    => (string) $row['message'],
                'is_read'    => (bool) $row['is_read'],
                'created_at' => $row['created_at'],
                'url'        => $row['activity_id'] !== null ? url('/activities/' . (int) $row['activity_id']) : null,
            ];
        }, Notification::listFor($userId, $unreadOnly, self::PER_PAGE, ($page - 1) * self::PER_PAGE));

        return [
            'items'       => $items,
            'pager'       => ['page' => $page, 'pages' => $pages, 'total' => $total, 'per_page' => self::PER_PAGE],
            'unreadOnly'  => $unreadOnly,
            'unreadCount' => Notification::unreadCount($userId),
        ];
    }

    public static function markRead(int $id): bool
    {
        return Notification::markRead($id, (int) Auth::id());
    }

    public static function markAllRead(): int
    {
        return Notification::markAllRead((int) Auth::id());
    }
}

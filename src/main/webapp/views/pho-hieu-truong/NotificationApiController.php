<?php
/**
 * API JSON của module-notification.
 *   GET   /api/notifications            ?unread=1&page=
 *   PATCH /api/notifications/{id}/read
 *   POST  /api/notifications/read-all
 */
final class NotificationApiController extends Controller
{
    public function index(array $params = []): void
    {
        $result = NotificationService::listing($this->request->all());
        $this->success([
            'items'        => $result['items'],
            'pagination'   => $result['pager'],
            'unread_count' => $result['unreadCount'],
        ]);
    }

    public function read(array $params): void
    {
        if (!NotificationService::markRead((int) $params['id'])) {
            $this->error('Không tìm thấy thông báo.', 404);
        }
        $this->success(null, 'Đã đánh dấu đã đọc.');
    }

    public function readAll(array $params = []): void
    {
        $count = NotificationService::markAllRead();
        $this->success(['updated' => $count], 'Đã đánh dấu tất cả là đã đọc.');
    }
}

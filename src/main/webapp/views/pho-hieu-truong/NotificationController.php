<?php
/** Trang danh sách thông báo của người dùng đang đăng nhập. */
final class NotificationController extends Controller
{
    public function index(array $params = []): void
    {
        $data = NotificationService::listing($this->request->all());

        $this->view('module-notification::index', $data + [
            'title'   => 'Thông báo',
            'baseUrl' => url('/notifications'),
            'apiPath' => url('/api/notifications'),
            'scripts' => [module_asset('notification', 'js/notification.js')],
        ]);
    }
}

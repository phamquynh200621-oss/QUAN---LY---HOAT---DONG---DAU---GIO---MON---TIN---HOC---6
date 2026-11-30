<?php
/**
 * module-notification: thông báo kết quả duyệt hoạt động cho người tạo (theo yêu cầu của nhóm).
 * Chỉ cần đăng nhập; mỗi người chỉ thấy và thao tác trên thông báo của chính mình.
 * Thông báo được tạo bởi module-approval qua NotificationService::notify().
 * @var Router $router
 */
$auth = ['auth'];

// Trang giao diện
$router->get('/notifications', [NotificationController::class, 'index'], $auth);

// API (JSON)
$router->get('/api/notifications',                       [NotificationApiController::class, 'index'],   $auth);
$router->patch('/api/notifications/{id:\d+}/read',       [NotificationApiController::class, 'read'],    $auth);
$router->post('/api/notifications/read-all',             [NotificationApiController::class, 'readAll'], $auth);

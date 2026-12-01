<?php
/**
 * module-dashboard: trang tổng quan theo từng vai trò (theo yêu cầu của nhóm). Chỉ cần đăng nhập.
 * Số liệu chỉ lấy từ các chức năng đã có; mỗi vai trò thấy đúng các thẻ, danh sách và lối tắt trong phạm vi quyền của mình.
 * @var Router $router
 */
$auth = ['auth'];

$router->get('/dashboard',     [DashboardController::class, 'index'],    $auth);
$router->get('/api/dashboard', [DashboardApiController::class, 'index'], $auth);

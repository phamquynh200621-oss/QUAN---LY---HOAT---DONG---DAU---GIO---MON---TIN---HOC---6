<?php
/**
 * module-approval: phê duyệt hoạt động (dòng 10 của bảng phân quyền; MDII3.1-3.3).
 *  - Tổ trưởng (D, phạm vi cấp tổ) duyệt hoạt động ở trạng thái "chờ tổ trưởng duyệt".
 *  - Phó Hiệu trưởng (D, phạm vi cấp trường) duyệt hoạt động ở trạng thái "chờ cấp trường duyệt".
 *  - Admin chỉ xem (mức C), Giáo viên không có quyền.
 * Lịch sử duyệt của một hoạt động xem được bởi mọi người có quyền xem hoạt động (dòng 9).
 * @var Router $router
 */
$approve = ['auth', 'permission:10,D'];
$view    = ['auth', 'permission:9,C'];

// Trang giao diện
$router->get('/approvals',              [ApprovalController::class, 'index'],  $approve);
$router->get('/approvals/{id:\d+}',     [ApprovalController::class, 'review'], $approve);

// API (JSON)
$router->get('/api/approvals/pending',                         [ApprovalApiController::class, 'pending'],     $approve);
$router->post('/api/activities/{id:\d+}/approve',              [ApprovalApiController::class, 'approve'],     $approve);
$router->post('/api/activities/{id:\d+}/reject',               [ApprovalApiController::class, 'reject'],      $approve);
$router->post('/api/activities/{id:\d+}/request-edit',         [ApprovalApiController::class, 'requestEdit'], $approve);
$router->get('/api/activities/{id:\d+}/reviews',               [ApprovalApiController::class, 'reviews'],     $view);

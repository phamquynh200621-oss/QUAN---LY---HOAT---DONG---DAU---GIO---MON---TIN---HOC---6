<?php
/**
 * module-report: thống kê và báo cáo (dòng 18, 25; MDVI2.1).
 *  - /reports            thống kê kết quả theo lớp/khối/bài học + báo cáo số hoạt động theo bài học, giáo viên, hình thức (dòng 18: mọi vai trò xem)
 *  - /reports/system     báo cáo quản trị: tài khoản, hoạt động, kết quả sử dụng (dòng 25: chỉ Admin)
 *  - /reports/print      trang in / lưu PDF từ trình duyệt (kiểm tra quyền theo từng loại báo cáo trong controller)
 * Số liệu kết quả học sinh chỉ tính kết quả ĐÃ LƯU CHÍNH THỨC.
 * @var Router $router
 */
$view   = ['auth', 'permission:18,C'];
$system = ['auth', 'permission:25,Q'];

// Trang giao diện
$router->get('/reports',        [ReportController::class, 'index'],  $view);
$router->get('/reports/system', [ReportController::class, 'system'], $system);
$router->get('/reports/print',  [ReportController::class, 'print'],  ['auth']);

// API (JSON)
$router->get('/api/reports/results',    [ReportApiController::class, 'results'],    $view);
$router->get('/api/reports/activities', [ReportApiController::class, 'activities'], $view);
$router->get('/api/reports/system',     [ReportApiController::class, 'system'],     $system);

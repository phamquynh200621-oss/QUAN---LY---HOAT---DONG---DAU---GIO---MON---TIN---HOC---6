<?php
/**
 * module-search: tìm kiếm theo tên, lọc theo chủ đề / bài học, phân loại theo chủ đề và hình thức
 * (dòng 11, 12, 13; MDIII, MDIV). Chỉ đọc. Phạm vi hoạt động được xem lấy từ ActivityService::visibility().
 * @var Router $router
 */
$list    = ['auth', 'permission:11,C'];
$grouped = ['auth', 'permission:13,C'];

// Trang giao diện
$router->get('/activities',         [SearchController::class, 'index'],   $list);
$router->get('/activities/grouped', [SearchController::class, 'grouped'], $grouped);

// API (JSON)
$router->get('/api/activities',         [SearchApiController::class, 'index'],   $list);
$router->get('/api/activities/grouped', [SearchApiController::class, 'grouped'], $grouped);

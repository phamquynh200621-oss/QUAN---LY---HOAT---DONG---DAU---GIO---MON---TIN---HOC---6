<?php
/**
 * module-activity: thêm, sửa, xóa, xem chi tiết hoạt động khởi động và tệp đính kèm (dòng 7, 8, 9).
 * Danh sách / tìm kiếm / phân loại thuộc module-search; duyệt hoạt động thuộc module-approval.
 * {id:\d+} chỉ nhận số để không nuốt các đường dẫn như /activities/create hay /api/activities/grouped.
 * Sửa bằng form có tệp gửi POST kèm trường _method=PUT (PHP không đọc multipart của PUT thật).
 * @var Router $router
 */
$view = ['auth', 'permission:9,C'];
$add  = ['auth', 'permission:7,T'];
$edit = ['auth', 'permission:8,T'];

// Trang giao diện
$router->get('/activities/create',            [ActivityController::class, 'create'],   $add);
$router->get('/activities/{id:\d+}/edit',     [ActivityController::class, 'edit'],     $edit);
$router->get('/activities/{id:\d+}',          [ActivityController::class, 'show'],     $view);
$router->get('/files/attachments/{id:\d+}',   [ActivityController::class, 'download'], $view);

// API (JSON)
$router->get('/api/activities/{id:\d+}',              [ActivityApiController::class, 'show'],        $view);
$router->get('/api/activities/{id:\d+}/attachments',  [ActivityApiController::class, 'attachments'], $view);
$router->post('/api/activities',                      [ActivityApiController::class, 'store'],       $add);
$router->put('/api/activities/{id:\d+}',              [ActivityApiController::class, 'update'],      $edit);
$router->delete('/api/activities/{id:\d+}',           [ActivityApiController::class, 'destroy'],     $edit);

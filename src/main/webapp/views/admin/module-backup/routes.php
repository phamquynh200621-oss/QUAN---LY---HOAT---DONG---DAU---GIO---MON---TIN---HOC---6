<?php
/**
 * module-backup: sao lưu và phục hồi dữ liệu (dòng 19, 20, 21, 22; MDVII1.1-1.3, MDVII2.1). Chỉ Admin (mức Q).
 *  19 tạo bản sao lưu thủ công · 20 cấu hình sao lưu tự động · 21 danh sách / tải / xóa bản sao lưu · 22 phục hồi.
 * Nhật ký sao lưu và phục hồi do module-log hiển thị (đọc bảng backup_logs mà module này ghi).
 * @var Router $router
 */
$create   = ['auth', 'permission:19,Q'];
$settings = ['auth', 'permission:20,Q'];
$manage   = ['auth', 'permission:21,Q'];
$restore  = ['auth', 'permission:22,Q'];

// Trang giao diện
$router->get('/backups',          [BackupController::class, 'index'],       $manage);
$router->get('/backups/settings', [BackupController::class, 'settings'],    $settings);
$router->get('/backups/restore',  [BackupController::class, 'restorePage'], $restore);

// API (JSON)
$router->get('/api/backups',                          [BackupApiController::class, 'index'],         $manage);
$router->post('/api/backups',                         [BackupApiController::class, 'create'],        $create);
$router->get('/api/backups/{id:\d+}/download',        [BackupApiController::class, 'download'],      $manage);
$router->delete('/api/backups/{id:\d+}',              [BackupApiController::class, 'destroy'],       $manage);
$router->get('/api/backup-settings',                  [BackupApiController::class, 'showSettings'],  $settings);
$router->put('/api/backup-settings',                  [BackupApiController::class, 'saveSettings'],  $settings);
$router->post('/api/backups/{id:\d+}/restore',        [BackupApiController::class, 'restore'],       $restore);
$router->post('/api/backups/restore-upload',          [BackupApiController::class, 'restoreUpload'], $restore);

<?php
/**
 * Danh sách bản sao lưu.
 * Biến: $items, $filters, $pager, $scopes, $types, $zipOk, $zipEncrypted, $baseUrl, $apiPath, $settingsUrl, $restoreUrl, $logUrl.
 */
$integrityLabel = ['ok' => ['Toàn vẹn', 'text-bg-success'], 'changed' => ['Đã bị thay đổi', 'text-bg-danger'], 'missing' => ['Mất tệp', 'text-bg-danger']];
?>
<div id="backup-page" data-backup data-api="<?= e($apiPath) ?>">
  <div class="alert d-none" id="page-alert" role="alert"></div>

  <?php if (!$zipOk): ?>
    <div class="alert alert-danger" role="alert">PHP chưa bật extension <code>zip</code> nên chưa sao lưu được. Mở <code>php.ini</code>, bật dòng <code>extension=zip</code> rồi khởi động lại Apache.</div>
  <?php elseif (!$zipEncrypted): ?>
    <div class="alert alert-warning" role="alert">Bản sao lưu hiện <strong>chưa được mã hóa</strong>. Hãy đặt mật khẩu nén theo hướng dẫn ở <a href="<?= e($settingsUrl) ?>">trang cấu hình</a>.</div>
  <?php endif; ?>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-secondary" href="<?= e($settingsUrl) ?>">Cấu hình tự động</a>
      <a class="btn btn-outline-secondary" href="<?= e($restoreUrl) ?>">Phục hồi từ tệp</a>
      <?php if ($logUrl): ?><a class="btn btn-outline-secondary" href="<?= e($logUrl) ?>">Nhật ký</a><?php endif; ?>
    </div>
    <button type="button" class="btn btn-primary" data-create<?= $zipOk ? '' : ' disabled' ?>>Tạo bản sao lưu</button>
  </div>

  <form method="get" action="<?= e($baseUrl) ?>" class="row g-2 align-items-end mb-3">
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="from">Từ ngày</label>
      <input type="date" class="form-control" id="from" name="from" value="<?= e((string) $filters['from']) ?>">
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="to">Đến ngày</label>
      <input type="date" class="form-control" id="to" name="to" value="<?= e((string) $filters['to']) ?>">
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="type">Loại</label>
      <select class="form-select" id="type" name="type">
        <option value="">Tất cả</option>
        <?php foreach ($types as $code => $label): ?>
          <option value="<?= e($code) ?>"<?= $filters['type'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto d-flex gap-2">
      <button type="submit" class="btn btn-primary">Lọc</button>
      <a class="btn btn-outline-secondary" href="<?= e($baseUrl) ?>">Đặt lại</a>
    </div>
  </form>

  <p class="text-secondary mb-2"><?= number_format((int) $pager['total'], 0, ',', '.') ?> bản sao lưu</p>

  <div class="card">
    <div class="table-scroll">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr><th>Tạo lúc</th><th>Tên tệp</th><th>Phạm vi</th><th>Loại</th><th>Dung lượng</th><th>Người tạo</th><th>Tình trạng</th><th>Ghi chú</th><th></th></tr>
        </thead>
        <tbody>
          <?php if ($items === []): ?>
            <tr><td colspan="9" class="text-center text-secondary py-4">Chưa có bản sao lưu nào.</td></tr>
          <?php endif; ?>
          <?php foreach ($items as $b): ?>
            <?php [$stateLabel, $stateBadge] = $integrityLabel[$b['integrity']] ?? [$b['integrity'], 'text-bg-secondary']; ?>
            <tr data-id="<?= (int) $b['id'] ?>" data-name="<?= e($b['file_name']) ?>">
              <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime((string) $b['created_at']))) ?></td>
              <td class="text-break"><?= e($b['file_name']) ?></td>
              <td><?= e($b['scope_label']) ?></td>
              <td><?= e($b['type_label']) ?></td>
              <td class="text-nowrap"><?= e($b['size_label']) ?></td>
              <td><?= $b['creator_name'] !== '' ? e($b['creator_name']) : '<span class="text-secondary">Tự động</span>' ?></td>
              <td><span class="badge <?= e($stateBadge) ?>"><?= e($stateLabel) ?></span></td>
              <td><?= e($b['note']) ?></td>
              <td class="text-end text-nowrap">
                <?php if ($b['exists']): ?>
                  <a class="btn btn-outline-secondary btn-sm" href="<?= e($apiPath . '/' . $b['id'] . '/download') ?>">Tải về</a>
                  <button type="button" class="btn btn-outline-warning btn-sm" data-restore>Phục hồi</button>
                <?php endif; ?>
                <button type="button" class="btn btn-outline-danger btn-sm" data-delete>Xóa</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php require __DIR__ . '/_pagination.php'; ?>
</div>

<!-- Tạo bản sao lưu -->
<div class="modal fade" id="create-modal" tabindex="-1" aria-labelledby="create-modal-title" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="create-form" novalidate>
      <div class="modal-header">
        <h2 class="modal-title h5" id="create-modal-title">Tạo bản sao lưu</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger d-none" role="alert" data-form-alert></div>
        <div class="mb-3">
          <label class="form-label" for="scope">Phạm vi</label>
          <select class="form-select" id="scope" name="scope">
            <?php foreach ($scopes as $code => $label): ?>
              <option value="<?= e($code) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback" data-error-for="scope"></div>
        </div>
        <div class="mb-0">
          <label class="form-label" for="note">Ghi chú (không bắt buộc)</label>
          <input type="text" class="form-control" id="note" name="note" maxlength="255">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-primary">Tạo bản sao lưu</button>
      </div>
    </form>
  </div>
</div>

<!-- Phục hồi từ một bản trong danh sách -->
<div class="modal fade" id="restore-modal" tabindex="-1" aria-labelledby="restore-modal-title" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="restore-form" novalidate>
      <div class="modal-header">
        <h2 class="modal-title h5" id="restore-modal-title">Phục hồi dữ liệu</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger d-none" role="alert" data-form-alert></div>
        <p>Phục hồi từ <strong data-restore-name></strong>. Dữ liệu hiện tại của các bảng trong phạm vi bản sao lưu sẽ bị <strong>thay thế</strong>.</p>
        <ul class="small text-secondary">
          <li>Hệ thống tự tạo một bản sao lưu an toàn của dữ liệu hiện tại trước khi phục hồi và tự hoàn tác nếu có lỗi.</li>
          <li>Trong lúc phục hồi, những người khác tạm thời không truy cập được hệ thống.</li>
          <li>Ưu tiên bản phạm vi «Toàn bộ dữ liệu». Phạm vi khác có thể lệch tham chiếu với dữ liệu mới tạo.</li>
        </ul>
        <div class="mb-3">
          <label class="form-label" for="admin_password">Nhập lại mật khẩu của bạn để xác nhận</label>
          <input type="password" class="form-control" id="admin_password" name="admin_password" autocomplete="current-password">
          <div class="invalid-feedback" data-error-for="admin_password"></div>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="confirm" name="confirm" value="1">
          <label class="form-check-label" for="confirm">Tôi hiểu dữ liệu hiện tại sẽ bị thay thế</label>
        </div>
        <div class="text-danger small mt-1" data-error-for="confirm"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
        <button type="submit" class="btn btn-warning">Phục hồi</button>
      </div>
    </form>
  </div>
</div>

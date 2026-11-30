<?php
/** Hàng chờ duyệt. Biến: $level, $items, $pager, $levelLabels, $baseUrl, $filters. */
?>
<div class="alert d-none" id="page-alert" role="alert"></div>

<?php if ($level === null): ?>
  <div class="alert alert-warning" role="alert">Tài khoản của bạn không thuộc cấp duyệt nào.</div>
<?php else: ?>
  <h2 class="h5"><?= e($levelLabels[$level]) ?></h2>
  <p class="text-secondary"><?= number_format((int) $pager['total'], 0, ',', '.') ?> hoạt động, sắp xếp từ cũ nhất.</p>

  <div class="card">
    <div class="table-scroll">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr><th>Tên hoạt động</th><th>Chủ đề</th><th>Bài học</th><th>Hình thức</th><th>Người tạo</th><th>Cập nhật</th><th></th></tr>
        </thead>
        <tbody>
          <?php if ($items === []): ?>
            <tr><td colspan="7" class="text-center text-secondary py-4">Không có hoạt động nào đang chờ bạn duyệt.</td></tr>
          <?php endif; ?>
          <?php foreach ($items as $a): ?>
            <tr>
              <td><?= e($a['title']) ?></td>
              <td><?= e($a['topic_name']) ?></td>
              <td><?= e($a['lesson_name']) ?></td>
              <td><?= e($a['type_name']) ?></td>
              <td><?= e($a['creator_name']) ?></td>
              <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime((string) $a['updated_at']))) ?></td>
              <td class="text-end"><a class="btn btn-primary btn-sm" href="<?= e(url('/approvals/' . $a['id'])) ?>">Xem và duyệt</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php require __DIR__ . '/_pagination.php'; ?>
<?php endif; ?>

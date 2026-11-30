<?php
/**
 * Danh sách và tra cứu hoạt động.
 * Biến: $items, $filters, $pager, $topics, $types, $lessonsByTopic, $statusOptions, $badges, $canAdd, $baseUrl, $groupedUrl.
 */
$showMine = $canAdd;
?>
<div class="alert d-none" id="page-alert" role="alert"></div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <ul class="nav nav-pills">
    <li class="nav-item"><a class="nav-link active" href="<?= e($baseUrl) ?>" aria-current="page">Danh sách</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e($groupedUrl) ?>">Phân loại</a></li>
  </ul>
  <?php if ($canAdd): ?>
    <a class="btn btn-primary" href="<?= e(url('/activities/create')) ?>">Thêm hoạt động</a>
  <?php endif; ?>
</div>

<form method="get" action="<?= e($baseUrl) ?>" class="row g-2 align-items-end mb-3">
  <?php require __DIR__ . '/_filters.php'; ?>
  <div class="col-auto d-flex gap-2">
    <button type="submit" class="btn btn-primary">Tìm</button>
    <a class="btn btn-outline-secondary" href="<?= e($baseUrl) ?>">Đặt lại</a>
  </div>
</form>

<p class="text-secondary mb-2"><?= number_format((int) $pager['total'], 0, ',', '.') ?> hoạt động</p>

<div class="card">
  <div class="table-scroll">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr><th>Tên hoạt động</th><th>Chủ đề</th><th>Bài học</th><th>Hình thức</th><th>Người tạo</th><th>Trạng thái</th><th>Cập nhật</th></tr>
      </thead>
      <tbody>
        <?php if ($items === []): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">Không tìm thấy hoạt động nào phù hợp.</td></tr>
        <?php endif; ?>
        <?php foreach ($items as $a): ?>
          <tr>
            <td><a href="<?= e(url('/activities/' . $a['id'])) ?>"><?= e($a['title']) ?></a></td>
            <td><?= e($a['topic_name']) ?></td>
            <td><?= e($a['lesson_name']) ?></td>
            <td><?= e($a['type_name']) ?></td>
            <td><?= e($a['creator_name']) ?></td>
            <td><span class="badge <?= e($badges[$a['status']] ?? 'text-bg-secondary') ?>"><?= e($a['status_label']) ?></span></td>
            <td class="text-nowrap"><?= e(date('d/m/Y', strtotime((string) $a['updated_at']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/_pagination.php'; ?>

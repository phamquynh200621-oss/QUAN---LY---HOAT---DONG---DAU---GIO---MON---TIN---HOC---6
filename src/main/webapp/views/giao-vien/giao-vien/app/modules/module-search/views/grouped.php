<?php
/**
 * Phân loại hoạt động theo chủ đề hoặc hình thức.
 * Biến: $by, $groups, $total, $truncated, $filters, $topics, $types, $lessonsByTopic, $statusOptions, $badges, $canAdd, $listUrl, $baseUrl.
 */
$showMine = $canAdd;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <ul class="nav nav-pills">
    <li class="nav-item"><a class="nav-link" href="<?= e($listUrl) ?>">Danh sách</a></li>
    <li class="nav-item"><a class="nav-link active" href="<?= e($baseUrl) ?>" aria-current="page">Phân loại</a></li>
  </ul>
  <?php if ($canAdd): ?>
    <a class="btn btn-primary" href="<?= e(url('/activities/create')) ?>">Thêm hoạt động</a>
  <?php endif; ?>
</div>

<form method="get" action="<?= e($baseUrl) ?>" class="row g-2 align-items-end mb-3">
  <div class="col-6 col-md-4 col-xl-2">
    <label class="form-label mb-1" for="by">Phân loại theo</label>
    <select class="form-select" id="by" name="by">
      <option value="topic"<?= $by === 'topic' ? ' selected' : '' ?>>Chủ đề</option>
      <option value="type"<?= $by === 'type' ? ' selected' : '' ?>>Hình thức hoạt động</option>
    </select>
  </div>
  <?php require __DIR__ . '/_filters.php'; ?>
  <div class="col-auto d-flex gap-2">
    <button type="submit" class="btn btn-primary">Xem</button>
    <a class="btn btn-outline-secondary" href="<?= e($baseUrl) ?>">Đặt lại</a>
  </div>
</form>

<?php if ($groups === []): ?>
  <div class="card"><div class="card-body text-center text-secondary">Không tìm thấy hoạt động nào phù hợp.</div></div>
<?php endif; ?>

<?php foreach ($groups as $group): ?>
  <details class="card mb-3" open>
    <summary class="card-header d-flex justify-content-between align-items-center" style="cursor:pointer">
      <span class="fw-semibold"><?= e($group['name']) ?></span>
      <span class="badge text-bg-secondary"><?= (int) $group['count'] ?> hoạt động</span>
    </summary>
    <ul class="list-group list-group-flush">
      <?php foreach ($group['items'] as $item): ?>
        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
          <span>
            <a href="<?= e(url('/activities/' . $item['id'])) ?>"><?= e($item['title']) ?></a>
            <span class="text-secondary small d-block">
              <?= e($by === 'type' ? $item['topic_name'] . ' / ' . $item['lesson_name'] : $item['lesson_name'] . ' - ' . $item['type_name']) ?>
            </span>
          </span>
          <span class="badge <?= e($badges[$item['status']] ?? 'text-bg-secondary') ?>"><?= e($item['status_label']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </details>
<?php endforeach; ?>

<?php if ($truncated): ?>
  <p class="text-secondary">Chỉ hiển thị <?= (int) $total ?> hoạt động đầu tiên. Hãy dùng bộ lọc để thu hẹp kết quả.</p>
<?php endif; ?>

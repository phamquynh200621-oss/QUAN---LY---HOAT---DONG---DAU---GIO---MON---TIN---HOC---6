<?php
/**
 * Trang thống kê, báo cáo.
 * Biến: $type (results|activities), $report, $filters, $isAdmin, $baseUrl, $printUrl,
 *       cùng các danh sách lọc: $topics, $lessonsByTopic, $types, $classes, $grades, $activities, $teachers.
 */
$lessonSelect = static function (array $topics, array $lessonsByTopic, ?int $selected): void {
    ?>
    <select class="form-select" id="lesson_id" name="lesson_id">
      <option value="">Tất cả</option>
      <?php foreach ($topics as $t): ?>
        <?php if (!empty($lessonsByTopic[(int) $t['id']])): ?>
          <optgroup label="<?= e($t['name']) ?>">
            <?php foreach ($lessonsByTopic[(int) $t['id']] as $l): ?>
              <option value="<?= (int) $l['id'] ?>"<?= $selected === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endif; ?>
      <?php endforeach; ?>
    </select>
    <?php
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
  <ul class="nav nav-pills">
    <li class="nav-item"><a class="nav-link<?= $type === 'results' ? ' active' : '' ?>" href="<?= e($baseUrl . '?type=results') ?>">Kết quả học sinh</a></li>
    <li class="nav-item"><a class="nav-link<?= $type === 'activities' ? ' active' : '' ?>" href="<?= e($baseUrl . '?type=activities') ?>">Hoạt động</a></li>
    <?php if ($isAdmin): ?><li class="nav-item"><a class="nav-link" href="<?= e($baseUrl . '/system') ?>">Báo cáo quản trị</a></li><?php endif; ?>
  </ul>
  <a class="btn btn-outline-secondary" href="<?= e($printUrl) ?>" target="_blank" rel="noopener">In / xuất báo cáo</a>
</div>

<form method="get" action="<?= e($baseUrl) ?>" class="row g-2 align-items-end mb-4 no-print">
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <div class="col-6 col-md-3 col-xl-2">
    <label class="form-label mb-1" for="from">Từ ngày</label>
    <input type="date" class="form-control" id="from" name="from" value="<?= e((string) $filters['from']) ?>">
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <label class="form-label mb-1" for="to">Đến ngày</label>
    <input type="date" class="form-control" id="to" name="to" value="<?= e((string) $filters['to']) ?>">
  </div>

  <?php if ($type === 'results'): ?>
    <div class="col-6 col-md-3 col-xl-1">
      <label class="form-label mb-1" for="grade">Khối</label>
      <select class="form-select" id="grade" name="grade">
        <option value="">Tất cả</option>
        <?php foreach ($grades as $g): ?>
          <option value="<?= (int) $g ?>"<?= $filters['grade'] === (int) $g ? ' selected' : '' ?>><?= (int) $g ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="class_id">Lớp</label>
      <select class="form-select" id="class_id" name="class_id">
        <option value="">Tất cả</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= (int) $c['id'] ?>"<?= $filters['class_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['code']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="lesson_id">Bài học</label>
      <?php $lessonSelect($topics, $lessonsByTopic, $filters['lesson_id']); ?>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="activity_id">Hoạt động</label>
      <select class="form-select" id="activity_id" name="activity_id">
        <option value="">Tất cả</option>
        <?php foreach ($activities as $a): ?>
          <option value="<?= (int) $a['id'] ?>"<?= $filters['activity_id'] === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php else: ?>
    <div class="col-6 col-md-3 col-xl-3">
      <label class="form-label mb-1" for="lesson_id">Bài học</label>
      <?php $lessonSelect($topics, $lessonsByTopic, $filters['lesson_id']); ?>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="teacher_id">Giáo viên</label>
      <select class="form-select" id="teacher_id" name="teacher_id">
        <option value="">Tất cả</option>
        <?php foreach ($teachers as $u): ?>
          <option value="<?= (int) $u['id'] ?>"<?= $filters['teacher_id'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($u['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <label class="form-label mb-1" for="type_id">Hình thức</label>
      <select class="form-select" id="type_id" name="type_id">
        <option value="">Tất cả</option>
        <?php foreach ($types as $y): ?>
          <option value="<?= (int) $y['id'] ?>"<?= $filters['type_id'] === (int) $y['id'] ? ' selected' : '' ?>><?= e($y['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>

  <div class="col-auto d-flex gap-2">
    <button type="submit" class="btn btn-primary">Xem</button>
    <a class="btn btn-outline-secondary" href="<?= e($baseUrl . '?type=' . $type) ?>">Đặt lại</a>
  </div>
</form>

<?php require __DIR__ . ($type === 'activities' ? '/_activities.php' : '/_results.php'); ?>

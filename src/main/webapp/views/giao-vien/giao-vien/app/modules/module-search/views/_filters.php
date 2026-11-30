<?php
/**
 * Các ô lọc dùng chung cho trang danh sách và trang phân loại.
 * Biến: $filters, $topics, $types, $lessonsByTopic, $statusOptions, $canAdd, $showMine (bool).
 */
?>
<div class="col-12 col-md-4 col-xl-3">
  <label class="form-label mb-1" for="q">Tên hoạt động</label>
  <input type="search" class="form-control" id="q" name="q" value="<?= e((string) $filters['q']) ?>" maxlength="100">
</div>
<div class="col-6 col-md-4 col-xl-2">
  <label class="form-label mb-1" for="topic_id">Chủ đề</label>
  <select class="form-select" id="topic_id" name="topic_id">
    <option value="">Tất cả</option>
    <?php foreach ($topics as $t): ?>
      <option value="<?= (int) $t['id'] ?>"<?= $filters['topic_id'] === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="col-6 col-md-4 col-xl-2">
  <label class="form-label mb-1" for="lesson_id">Bài học</label>
  <select class="form-select" id="lesson_id" name="lesson_id">
    <option value="">Tất cả</option>
    <?php foreach ($topics as $t): ?>
      <?php if (!empty($lessonsByTopic[(int) $t['id']])): ?>
        <optgroup label="<?= e($t['name']) ?>">
          <?php foreach ($lessonsByTopic[(int) $t['id']] as $l): ?>
            <option value="<?= (int) $l['id'] ?>"<?= $filters['lesson_id'] === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option>
          <?php endforeach; ?>
        </optgroup>
      <?php endif; ?>
    <?php endforeach; ?>
  </select>
</div>
<div class="col-6 col-md-4 col-xl-2">
  <label class="form-label mb-1" for="type_id">Hình thức</label>
  <select class="form-select" id="type_id" name="type_id">
    <option value="">Tất cả</option>
    <?php foreach ($types as $y): ?>
      <option value="<?= (int) $y['id'] ?>"<?= $filters['type_id'] === (int) $y['id'] ? ' selected' : '' ?>><?= e($y['name']) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="col-6 col-md-4 col-xl-2">
  <label class="form-label mb-1" for="status">Trạng thái</label>
  <select class="form-select" id="status" name="status">
    <option value="">Tất cả</option>
    <?php foreach ($statusOptions as $code => $label): ?>
      <option value="<?= e($code) ?>"<?= $filters['status'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<?php if ($showMine): ?>
  <div class="col-auto">
    <div class="form-check mb-2">
      <input class="form-check-input" type="checkbox" id="mine" name="mine" value="1"<?= $filters['mine'] !== null ? ' checked' : '' ?>>
      <label class="form-check-label" for="mine">Của tôi</label>
    </div>
  </div>
<?php endif; ?>

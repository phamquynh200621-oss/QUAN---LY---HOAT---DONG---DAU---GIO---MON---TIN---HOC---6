<?php
/**
 * Form thêm / sửa hoạt động.
 * Biến: $activity (null khi thêm), $topics, $lessons, $types, $note, $apiUrl, $showBase, $cancelUrl, $allowedExt, $maxMb.
 */
$editing  = $activity !== null;
$value    = static fn (string $key): string => $editing ? (string) $activity[$key] : '';
$selected = static fn (string $key): int => $editing ? (int) $activity[$key] : 0;
$questionsJson = json_encode($editing ? $activity['questions'] : [], JSON_UNESCAPED_UNICODE);
?>
<form id="activity-form" novalidate
      data-api="<?= e($apiUrl) ?>"
      data-editing="<?= $editing ? '1' : '0' ?>"
      data-show-base="<?= e($showBase) ?>"
      data-lessons="<?= e(json_encode($lessons, JSON_UNESCAPED_UNICODE)) ?>"
      data-questions="<?= e($questionsJson) ?>"
      data-selected-lesson="<?= $selected('lesson_id') ?>">

  <div class="alert alert-danger d-none" role="alert" data-form-alert></div>

  <div class="row g-4">
    <div class="col-12 col-xl-8">
      <section class="card mb-4">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label" for="title">Tên hoạt động</label>
            <input type="text" class="form-control" id="title" name="title" maxlength="255" value="<?= e($value('title')) ?>" required>
            <div class="invalid-feedback" data-error-for="title"></div>
          </div>

          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="topic_id">Chủ đề</label>
              <select class="form-select" id="topic_id" name="topic_id" required>
                <option value="">Chọn chủ đề</option>
                <?php foreach ($topics as $t): ?>
                  <option value="<?= (int) $t['id'] ?>"<?= $selected('topic_id') === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?><?= $t['status'] === 'inactive' ? ' (ngừng sử dụng)' : '' ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback" data-error-for="topic_id"></div>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="lesson_id">Bài học</label>
              <select class="form-select" id="lesson_id" name="lesson_id" required>
                <option value="">Chọn bài học</option>
              </select>
              <div class="invalid-feedback" data-error-for="lesson_id"></div>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="type_id">Hình thức</label>
              <select class="form-select" id="type_id" name="type_id" required>
                <option value="">Chọn hình thức</option>
                <?php foreach ($types as $y): ?>
                  <option value="<?= (int) $y['id'] ?>"<?= $selected('type_id') === (int) $y['id'] ? ' selected' : '' ?>><?= e($y['name']) ?><?= $y['status'] === 'inactive' ? ' (ngừng sử dụng)' : '' ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback" data-error-for="type_id"></div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="description">Mô tả ngắn</label>
            <textarea class="form-control" id="description" name="description" rows="2" maxlength="5000"><?= e($value('description')) ?></textarea>
            <div class="invalid-feedback" data-error-for="description"></div>
          </div>

          <div class="mb-0">
            <label class="form-label" for="content">Nội dung, cách tổ chức</label>
            <textarea class="form-control" id="content" name="content" rows="6" maxlength="20000"><?= e($value('content')) ?></textarea>
            <div class="invalid-feedback" data-error-for="content"></div>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Bộ câu hỏi và đáp án</h2>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-add-question>Thêm câu hỏi</button>
          </div>
          <p class="text-secondary small">Không bắt buộc. Câu hỏi có đáp án thì cần đánh dấu ít nhất một đáp án đúng. Hoạt động thảo luận có thể chỉ có câu hỏi.</p>
          <div id="question-list"></div>
          <p class="text-secondary mb-0" data-no-questions>Chưa có câu hỏi nào.</p>
          <div class="text-danger small mt-2" data-error-for="questions"></div>
        </div>
      </section>
    </div>

    <div class="col-12 col-xl-4">
      <section class="card mb-4">
        <div class="card-body">
          <h2 class="h5">Tệp đính kèm</h2>

          <?php if ($editing && $activity['attachments'] !== []): ?>
            <ul class="list-unstyled mb-3">
              <?php foreach ($activity['attachments'] as $f): ?>
                <li class="d-flex justify-content-between align-items-center gap-2 mb-1">
                  <span class="text-break"><?= e($f['name']) ?> <span class="text-secondary small">(<?= e($f['size_label']) ?>)</span></span>
                  <span class="form-check text-nowrap">
                    <input class="form-check-input" type="checkbox" id="rm-<?= (int) $f['id'] ?>" value="<?= (int) $f['id'] ?>" data-remove-file>
                    <label class="form-check-label small" for="rm-<?= (int) $f['id'] ?>">Xóa</label>
                  </span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <label class="form-label" for="files">Thêm tệp</label>
          <input type="file" class="form-control" id="files" name="files" multiple
                 accept="<?= e(implode(',', array_map(static fn (string $x): string => '.' . $x, $allowedExt))) ?>">
          <div class="form-text">Loại: <?= e(implode(', ', $allowedExt)) ?>. Tối đa <?= (int) $maxMb ?> MB mỗi tệp, 10 tệp mỗi hoạt động.</div>
          <div class="text-danger small mt-1" data-error-for="files"></div>
        </div>
      </section>

      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary">Lưu hoạt động</button>
        <a class="btn btn-outline-secondary" href="<?= e($cancelUrl) ?>">Hủy</a>
      </div>
      <p class="text-secondary small mt-2"><?= e($note) ?></p>
    </div>
  </div>
</form>

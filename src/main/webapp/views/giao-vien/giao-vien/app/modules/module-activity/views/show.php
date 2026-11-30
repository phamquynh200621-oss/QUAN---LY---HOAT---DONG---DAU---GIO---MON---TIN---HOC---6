<?php
/** Chi tiết hoạt động. Biến: $activity, $canAdd, $listUrl, $badges. */
$a = $activity;
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-start mb-3">
  <div>
    <a href="<?= e($listUrl) ?>">Quay lại danh sách</a>
    <h2 class="h4 mt-2 mb-1"><?= e($a['title']) ?></h2>
    <span class="badge <?= e($badges[$a['status']] ?? 'text-bg-secondary') ?>"><?= e($a['status_label']) ?></span>
  </div>
  <?php if ($a['can_edit']): ?>
    <div class="d-flex gap-2">
      <a class="btn btn-primary" href="<?= e(url('/activities/' . $a['id'] . '/edit')) ?>">Sửa</a>
      <button type="button" class="btn btn-outline-danger" id="delete-activity"
              data-api="<?= e(url('/api/activities/' . $a['id'])) ?>" data-list="<?= e($listUrl) ?>">Xóa</button>
    </div>
  <?php endif; ?>
</div>

<div class="alert d-none" id="page-alert" role="alert"></div>

<div class="row g-4">
  <div class="col-12 col-xl-8">
    <section class="card mb-4">
      <div class="card-body">
        <?php if ($a['description'] !== ''): ?>
          <p class="lead"><?= nl2br(e($a['description'])) ?></p>
        <?php endif; ?>
        <h3 class="h6">Nội dung, cách tổ chức</h3>
        <?php if ($a['content'] !== ''): ?>
          <p class="mb-0"><?= nl2br(e($a['content'])) ?></p>
        <?php else: ?>
          <p class="text-secondary mb-0">Chưa có nội dung.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="card">
      <div class="card-body">
        <h3 class="h5">Bộ câu hỏi và đáp án</h3>
        <?php if ($a['questions'] === []): ?>
          <p class="text-secondary mb-0">Hoạt động này chưa có câu hỏi.</p>
        <?php endif; ?>
        <ol class="ps-3 mb-0">
          <?php foreach ($a['questions'] as $q): ?>
            <li class="mb-3">
              <div class="fw-medium"><?= nl2br(e($q['text'])) ?></div>
              <?php if ($q['answers'] !== []): ?>
                <ul class="list-unstyled ps-0 mb-1 mt-1">
                  <?php foreach ($q['answers'] as $ans): ?>
                    <li><?= $ans['is_correct'] ? '<span class="badge text-bg-success me-1">Đúng</span>' : '<span class="badge text-bg-light border me-1">Sai</span>' ?><?= e($ans['text']) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
              <?php if ($q['explanation'] !== ''): ?>
                <div class="small text-secondary">Giải thích: <?= e($q['explanation']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>
  </div>

  <div class="col-12 col-xl-4">
    <section class="card mb-4">
      <div class="card-body">
        <dl class="mb-0">
          <dt>Chủ đề</dt><dd><?= e($a['topic_name']) ?></dd>
          <dt>Bài học</dt><dd><?= e($a['lesson_name']) ?></dd>
          <dt>Hình thức</dt><dd><?= e($a['type_name']) ?></dd>
          <dt>Người tạo</dt><dd><?= e($a['creator_name']) ?></dd>
          <dt>Tạo lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $a['created_at']))) ?></dd>
          <dt>Cập nhật lúc</dt><dd class="mb-0"><?= e(date('d/m/Y H:i', strtotime((string) $a['updated_at']))) ?></dd>
        </dl>
      </div>
    </section>

    <section class="card">
      <div class="card-body">
        <h3 class="h5">Tệp đính kèm</h3>
        <?php if ($a['attachments'] === []): ?>
          <p class="text-secondary mb-0">Không có tệp đính kèm.</p>
        <?php else: ?>
          <ul class="list-unstyled mb-0">
            <?php foreach ($a['attachments'] as $f): ?>
              <li class="mb-1 text-break">
                <?php if ($f['exists']): ?>
                  <a href="<?= e($f['download_url']) ?>"><?= e($f['name']) ?></a>
                <?php else: ?>
                  <?= e($f['name']) ?> <span class="text-danger small">(tệp không còn trên máy chủ)</span>
                <?php endif; ?>
                <span class="text-secondary small">(<?= e($f['size_label']) ?>)</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>

<script>
  // Thông báo của thao tác trước (thêm/sửa) được giữ qua lần chuyển trang
  document.addEventListener('DOMContentLoaded', function () {
    var message = sessionStorage.getItem('activityMessage');
    if (!message) return;
    sessionStorage.removeItem('activityMessage');
    var box = document.getElementById('page-alert');
    box.className = 'alert alert-success';
    box.textContent = message;
  });
</script>

<?php if ($a['can_edit']): ?>
<script>
  // Nút xóa: gọi API rồi quay về danh sách (dùng window.api từ main.js)
  document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('delete-activity');
    if (!button) return;
    button.addEventListener('click', async function () {
      if (!window.confirm('Xóa hoạt động này? Hoạt động sẽ chuyển sang ngừng sử dụng.')) return;
      try {
        await window.api(button.dataset.api, { method: 'DELETE' });
        sessionStorage.setItem('activityMessage', 'Đã xóa hoạt động.');
        window.location.href = button.dataset.list;
      } catch (error) {
        var box = document.getElementById('page-alert');
        box.className = 'alert alert-danger';
        box.textContent = error.message;
      }
    });
  });
</script>
<?php endif; ?>

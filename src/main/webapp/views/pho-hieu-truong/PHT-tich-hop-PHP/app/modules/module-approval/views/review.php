<?php
/** Trang duyệt một hoạt động. Biến: $activity, $history, $canAct, $reason, $listUrl, $detailUrl, $apiBase, $badges. */
$a = $activity;
?>
<a href="<?= e($listUrl) ?>">Quay lại hàng chờ</a>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mt-2 mb-3">
  <div>
    <h2 class="h4 mb-1"><?= e($a['title']) ?></h2>
    <span class="badge <?= e($badges[$a['status']] ?? 'text-bg-secondary') ?>"><?= e($a['status_label']) ?></span>
    <span class="text-secondary ms-2"><?= e($a['topic_name']) ?> / <?= e($a['lesson_name']) ?> / <?= e($a['type_name']) ?></span>
  </div>
  <a class="btn btn-outline-secondary" href="<?= e($detailUrl) ?>">Mở trang chi tiết đầy đủ</a>
</div>

<div class="alert d-none" id="page-alert" role="alert"></div>

<div class="row g-4">
  <div class="col-12 col-xl-8">
    <section class="card mb-4">
      <div class="card-body">
        <p class="text-secondary mb-2">Người tạo: <?= e($a['creator_name']) ?>, cập nhật lúc <?= e(date('d/m/Y H:i', strtotime((string) $a['updated_at']))) ?></p>
        <?php if ($a['description'] !== ''): ?><p class="lead"><?= nl2br(e($a['description'])) ?></p><?php endif; ?>
        <h3 class="h6">Nội dung, cách tổ chức</h3>
        <p class="mb-0"><?= $a['content'] !== '' ? nl2br(e($a['content'])) : '<span class="text-secondary">Chưa có nội dung.</span>' ?></p>
      </div>
    </section>

    <section class="card mb-4">
      <div class="card-body">
        <h3 class="h6">Bộ câu hỏi và đáp án</h3>
        <?php if ($a['questions'] === []): ?><p class="text-secondary mb-0">Hoạt động này chưa có câu hỏi.</p><?php endif; ?>
        <ol class="ps-3 mb-0">
          <?php foreach ($a['questions'] as $q): ?>
            <li class="mb-2">
              <?= nl2br(e($q['text'])) ?>
              <?php foreach ($q['answers'] as $ans): ?>
                <div class="small"><?= $ans['is_correct'] ? '<span class="badge text-bg-success me-1">Đúng</span>' : '<span class="badge text-bg-light border me-1">Sai</span>' ?><?= e($ans['text']) ?></div>
              <?php endforeach; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </section>

    <section class="card">
      <div class="card-body">
        <h3 class="h6">Tệp đính kèm</h3>
        <?php if ($a['attachments'] === []): ?><p class="text-secondary mb-0">Không có tệp đính kèm.</p><?php endif; ?>
        <ul class="list-unstyled mb-0">
          <?php foreach ($a['attachments'] as $f): ?>
            <li class="text-break">
              <?php if ($f['exists']): ?><a href="<?= e($f['download_url']) ?>"><?= e($f['name']) ?></a>
              <?php else: ?><?= e($f['name']) ?> <span class="text-danger small">(tệp không còn trên máy chủ)</span><?php endif; ?>
              <span class="text-secondary small">(<?= e($f['size_label']) ?>)</span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>
  </div>

  <div class="col-12 col-xl-4">
    <section class="card mb-4">
      <div class="card-body">
        <h3 class="h5">Quyết định</h3>
        <?php if (!$canAct): ?>
          <div class="alert alert-info mb-0" role="status"><?= e($reason) ?></div>
        <?php else: ?>
          <form id="review-form" data-api="<?= e($apiBase) ?>" data-list="<?= e($listUrl) ?>" novalidate>
            <label class="form-label" for="note">Ghi chú</label>
            <textarea class="form-control mb-1" id="note" name="note" rows="4" maxlength="1000"></textarea>
            <div class="form-text mb-2">Bắt buộc khi từ chối hoặc yêu cầu chỉnh sửa; người tạo sẽ nhận nội dung này qua thông báo.</div>
            <div class="invalid-feedback d-block mb-2" data-error-for="note"></div>
            <div class="d-grid gap-2">
              <button type="button" class="btn btn-success" data-decision="approve">Tiếp nhận</button>
              <button type="button" class="btn btn-warning" data-decision="request-edit">Yêu cầu chỉnh sửa</button>
              <button type="button" class="btn btn-danger" data-decision="reject">Từ chối</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <section class="card">
      <div class="card-body">
        <h3 class="h5">Lịch sử duyệt</h3>
        <?php if ($history === []): ?><p class="text-secondary mb-0">Chưa có lần duyệt nào.</p><?php endif; ?>
        <?php foreach ($history as $h): ?>
          <div class="border-bottom py-2">
            <span class="badge <?= e($h['decision_badge']) ?>"><?= e($h['decision_label']) ?></span>
            <span class="small text-secondary"><?= e($h['level_label']) ?> - <?= e($h['reviewer_name']) ?></span>
            <div class="small text-secondary"><?= e(date('d/m/Y H:i', strtotime((string) $h['created_at']))) ?></div>
            <?php if ($h['note'] !== ''): ?><div><?= nl2br(e($h['note'])) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</div>

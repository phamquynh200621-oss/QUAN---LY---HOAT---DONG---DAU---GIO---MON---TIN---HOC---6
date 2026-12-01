<?php
/** Danh sách thông báo. Biến: $items, $pager, $unreadOnly, $unreadCount, $baseUrl, $apiPath. */
$filters = ['unread' => $unreadOnly ? 1 : null];
?>
<div id="notification-page" data-notifications data-api="<?= e($apiPath) ?>">
  <div class="alert d-none" id="page-alert" role="alert"></div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills">
      <li class="nav-item"><a class="nav-link<?= $unreadOnly ? '' : ' active' ?>" href="<?= e($baseUrl) ?>">Tất cả</a></li>
      <li class="nav-item">
        <a class="nav-link<?= $unreadOnly ? ' active' : '' ?>" href="<?= e($baseUrl . '?unread=1') ?>">Chưa đọc
          <?php if ($unreadCount > 0): ?><span class="badge text-bg-danger ms-1"><?= (int) $unreadCount ?></span><?php endif; ?>
        </a>
      </li>
    </ul>
    <?php if ($unreadCount > 0): ?>
      <button type="button" class="btn btn-outline-secondary" data-read-all>Đánh dấu tất cả đã đọc</button>
    <?php endif; ?>
  </div>

  <?php if ($items === []): ?>
    <div class="card"><div class="card-body text-center text-secondary">
      <?= $unreadOnly ? 'Không có thông báo chưa đọc.' : 'Bạn chưa có thông báo nào.' ?>
    </div></div>
  <?php endif; ?>

  <?php foreach ($items as $n): ?>
    <div class="card mb-2<?= $n['is_read'] ? '' : ' border-start border-4 border-warning' ?>">
      <div class="card-body d-flex flex-wrap justify-content-between gap-2">
        <div>
          <span class="badge <?= e($n['type_badge']) ?> me-2"><?= e($n['type_label']) ?></span>
          <?php if ($n['url']): ?>
            <a class="<?= $n['is_read'] ? '' : 'fw-semibold' ?>" href="<?= e($n['url']) ?>" data-open data-id="<?= (int) $n['id'] ?>" data-read="<?= $n['is_read'] ? '1' : '0' ?>"><?= e($n['title']) ?></a>
          <?php else: ?>
            <span class="<?= $n['is_read'] ? '' : 'fw-semibold' ?>"><?= e($n['title']) ?></span>
          <?php endif; ?>
          <?php if ($n['message'] !== ''): ?><div class="text-secondary mt-1"><?= nl2br(e($n['message'])) ?></div><?php endif; ?>
          <div class="small text-secondary mt-1"><?= e(date('d/m/Y H:i', strtotime((string) $n['created_at']))) ?></div>
        </div>
        <?php if (!$n['is_read']): ?>
          <div><button type="button" class="btn btn-outline-secondary btn-sm" data-mark-read data-id="<?= (int) $n['id'] ?>">Đã đọc</button></div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <?php $baseUrl = $baseUrl; require __DIR__ . '/_pagination.php'; ?>
</div>

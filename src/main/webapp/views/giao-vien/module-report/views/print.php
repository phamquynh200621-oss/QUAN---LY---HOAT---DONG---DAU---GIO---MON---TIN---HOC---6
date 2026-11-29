<?php
/** Trang in báo cáo. Biến: $title, $type, $report, $filterLines, $printedAt, $author. */
?>
<header class="print-header">
  <p class="print-org">Hệ thống quản lý hoạt động đầu giờ môn Tin học 6</p>
  <h1 class="print-title"><?= e($title) ?></h1>
  <?php if ($type === 'system'): ?><p class="mb-1">Tiêu chí: <?= e($report['criteria_label']) ?></p><?php endif; ?>
  <?php if ($filterLines !== []): ?>
    <p class="mb-1">Bộ lọc: <?= e(implode(' · ', $filterLines)) ?></p>
  <?php else: ?>
    <p class="mb-1">Bộ lọc: toàn bộ dữ liệu</p>
  <?php endif; ?>
  <p class="text-secondary mb-0">In lúc <?= e($printedAt) ?> bởi <?= e($author) ?></p>
  <button type="button" class="btn btn-primary mt-3 no-print" data-print>In báo cáo hoặc lưu PDF</button>
</header>

<?php
if ($type === 'activities') {
    require __DIR__ . '/_activities.php';
} elseif ($type === 'system') {
    require __DIR__ . '/_system.php';
} else {
    require __DIR__ . '/_results.php';
}
?>

<footer class="print-footer">
  <div><p>Người lập báo cáo</p><p class="print-sign">(Ký, ghi rõ họ tên)</p></div>
  <div><p>Xác nhận của lãnh đạo</p><p class="print-sign">(Ký, ghi rõ họ tên)</p></div>
</footer>

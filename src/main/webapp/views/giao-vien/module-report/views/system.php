<?php
/** Báo cáo quản trị (chỉ Admin). Biến: $report, $filters, $criteria, $baseUrl, $reportsUrl, $printUrl. */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
  <ul class="nav nav-pills">
    <li class="nav-item"><a class="nav-link" href="<?= e($reportsUrl) ?>">Thống kê</a></li>
    <?php foreach ($criteria as $code => $label): ?>
      <li class="nav-item">
        <a class="nav-link<?= $report['criteria'] === $code ? ' active' : '' ?>" href="<?= e($baseUrl . '?criteria=' . $code) ?>"><?= e($label) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>
  <a class="btn btn-outline-secondary" href="<?= e($printUrl) ?>" target="_blank" rel="noopener">In / xuất báo cáo</a>
</div>

<form method="get" action="<?= e($baseUrl) ?>" class="row g-2 align-items-end mb-4 no-print">
  <input type="hidden" name="criteria" value="<?= e($report['criteria']) ?>">
  <div class="col-6 col-md-3 col-xl-2">
    <label class="form-label mb-1" for="from">Từ ngày</label>
    <input type="date" class="form-control" id="from" name="from" value="<?= e((string) $filters['from']) ?>">
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <label class="form-label mb-1" for="to">Đến ngày</label>
    <input type="date" class="form-control" id="to" name="to" value="<?= e((string) $filters['to']) ?>">
  </div>
  <div class="col-auto d-flex gap-2">
    <button type="submit" class="btn btn-primary">Xem</button>
    <a class="btn btn-outline-secondary" href="<?= e($baseUrl . '?criteria=' . $report['criteria']) ?>">Đặt lại</a>
  </div>
</form>

<h2 class="h5"><?= e($report['criteria_label']) ?></h2>
<?php require __DIR__ . '/_system.php'; ?>

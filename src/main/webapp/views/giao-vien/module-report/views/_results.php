<?php
/** Nội dung thống kê kết quả học sinh (dùng cho trang xem và trang in). Biến: $report. */
$s   = $report['summary'];
$num = static fn ($v, int $d = 2): string => ReportService::number($v, $d);
?>
<p class="text-secondary small">Chỉ tính kết quả đã lưu chính thức. Điểm trung bình tính trên các lượt có điểm.</p>

<?php if ((int) ($s['total'] ?? 0) === 0): ?>
  <div class="alert alert-info" role="status">Chưa có kết quả đã lưu chính thức nào phù hợp với bộ lọc.</div>
<?php else: ?>
  <div class="row g-3 mb-4 report-cards">
    <div class="col-6 col-lg-3"><div class="report-card"><div class="report-card-value"><?= $num($s['total'], 0) ?></div><div class="report-card-label">Lượt đánh giá</div></div></div>
    <div class="col-6 col-lg-3"><div class="report-card"><div class="report-card-value"><?= $num($s['students'], 0) ?></div><div class="report-card-label">Học sinh</div></div></div>
    <div class="col-6 col-lg-3"><div class="report-card"><div class="report-card-value"><?= $num($s['sessions'], 0) ?></div><div class="report-card-label">Phiên hoạt động</div></div></div>
    <div class="col-6 col-lg-3"><div class="report-card"><div class="report-card-value"><?= $num($s['avg_score']) ?></div><div class="report-card-label">Điểm trung bình (<?= $num($s['scored'], 0) ?> lượt có điểm)</div></div></div>
  </div>
  <p class="text-secondary">Điểm cao nhất: <strong><?= $num($s['max_score']) ?></strong> · Điểm thấp nhất: <strong><?= $num($s['min_score']) ?></strong></p>

  <h3 class="h5 mt-4">Theo khối</h3>
  <?php $max = ReportService::maxOf($report['by_grade'], 'total'); ?>
  <div class="table-scroll"><table class="table table-sm align-middle">
    <thead><tr><th>Khối</th><th class="text-end">Lượt</th><th class="text-end">Học sinh</th><th class="text-end">Điểm TB</th><th style="width:30%"></th></tr></thead>
    <tbody>
      <?php foreach ($report['by_grade'] as $row): ?>
        <tr>
          <td>Khối <?= (int) $row['grade'] ?></td>
          <td class="text-end"><?= $num($row['total'], 0) ?></td>
          <td class="text-end"><?= $num($row['students'], 0) ?></td>
          <td class="text-end"><?= $num($row['avg_score']) ?></td>
          <td><div class="bar" aria-hidden="true"><span style="width:<?= ReportService::barWidth((int) $row['total'], $max) ?>%"></span></div></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>

  <h3 class="h5 mt-4">Theo lớp</h3>
  <?php $max = ReportService::maxOf($report['by_class'], 'total'); ?>
  <div class="table-scroll"><table class="table table-sm align-middle">
    <thead><tr><th>Lớp</th><th>Khối</th><th class="text-end">Lượt</th><th class="text-end">Học sinh</th><th class="text-end">Điểm TB</th><th style="width:30%"></th></tr></thead>
    <tbody>
      <?php foreach ($report['by_class'] as $row): ?>
        <tr>
          <td><?= e($row['code']) ?></td>
          <td><?= (int) $row['grade'] ?></td>
          <td class="text-end"><?= $num($row['total'], 0) ?></td>
          <td class="text-end"><?= $num($row['students'], 0) ?></td>
          <td class="text-end"><?= $num($row['avg_score']) ?></td>
          <td><div class="bar" aria-hidden="true"><span style="width:<?= ReportService::barWidth((int) $row['total'], $max) ?>%"></span></div></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>

  <h3 class="h5 mt-4">Theo bài học</h3>
  <?php $max = ReportService::maxOf($report['by_lesson'], 'total'); ?>
  <div class="table-scroll"><table class="table table-sm align-middle">
    <thead><tr><th>Bài học</th><th class="text-end">Lượt</th><th class="text-end">Điểm TB</th><th style="width:30%"></th></tr></thead>
    <tbody>
      <?php foreach ($report['by_lesson'] as $row): ?>
        <tr>
          <td><?= e($row['name']) ?></td>
          <td class="text-end"><?= $num($row['total'], 0) ?></td>
          <td class="text-end"><?= $num($row['avg_score']) ?></td>
          <td><div class="bar" aria-hidden="true"><span style="width:<?= ReportService::barWidth((int) $row['total'], $max) ?>%"></span></div></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>

  <h3 class="h5 mt-4">Mức đánh giá</h3>
  <div class="table-scroll"><table class="table table-sm align-middle">
    <thead><tr><th>Mức</th><th class="text-end">Lượt</th><th class="text-end">Tỷ lệ</th><th style="width:30%"></th></tr></thead>
    <tbody>
      <?php foreach ($report['ratings'] as $row): ?>
        <tr>
          <td><?= e($row['name']) ?></td>
          <td class="text-end"><?= $num($row['total'], 0) ?></td>
          <td class="text-end"><?= $num($row['percent'], 1) ?>%</td>
          <td><div class="bar" aria-hidden="true"><span style="width:<?= (int) round($row['percent']) ?>%"></span></div></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>

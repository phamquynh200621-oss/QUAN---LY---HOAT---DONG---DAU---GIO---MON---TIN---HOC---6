<?php
/** Nội dung báo cáo hoạt động (dùng cho trang xem và trang in). Biến: $report. */
$s   = $report['summary'];
$num = static fn ($v): string => ReportService::number($v, 0);
$block = static function (string $title, string $nameLabel, array $rows) use ($num): void {
    $max = ReportService::maxOf($rows, 'total');
    ?>
    <h3 class="h5 mt-4"><?= e($title) ?></h3>
    <div class="table-scroll"><table class="table table-sm align-middle">
      <thead>
        <tr><th><?= e($nameLabel) ?></th><th class="text-end">Tổng</th><th class="text-end">Đã duyệt</th><th class="text-end">Chờ tổ trưởng</th><th class="text-end">Chờ cấp trường</th><th class="text-end">Bị từ chối</th><th class="text-end">Cần sửa</th><th style="width:20%"></th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= e($row['name']) ?></td>
            <td class="text-end"><?= $num($row['total']) ?></td>
            <td class="text-end"><?= $num($row['approved']) ?></td>
            <td class="text-end"><?= $num($row['pending_team']) ?></td>
            <td class="text-end"><?= $num($row['pending_school']) ?></td>
            <td class="text-end"><?= $num($row['rejected']) ?></td>
            <td class="text-end"><?= $num($row['need_edit']) ?></td>
            <td><div class="bar" aria-hidden="true"><span style="width:<?= ReportService::barWidth((int) $row['total'], $max) ?>%"></span></div></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php
};
?>
<p class="text-secondary small">Không tính hoạt động đã xóa (ngừng sử dụng). Ngày lọc là ngày tạo hoạt động.</p>

<?php if ((int) ($s['total'] ?? 0) === 0): ?>
  <div class="alert alert-info" role="status">Chưa có hoạt động nào phù hợp với bộ lọc.</div>
<?php else: ?>
  <div class="row g-3 mb-2 report-cards">
    <div class="col-6 col-lg-2"><div class="report-card"><div class="report-card-value"><?= $num($s['total']) ?></div><div class="report-card-label">Tổng số</div></div></div>
    <div class="col-6 col-lg-2"><div class="report-card"><div class="report-card-value"><?= $num($s['approved']) ?></div><div class="report-card-label">Đã duyệt</div></div></div>
    <div class="col-6 col-lg-2"><div class="report-card"><div class="report-card-value"><?= $num($s['pending_team']) ?></div><div class="report-card-label">Chờ tổ trưởng</div></div></div>
    <div class="col-6 col-lg-2"><div class="report-card"><div class="report-card-value"><?= $num($s['pending_school']) ?></div><div class="report-card-label">Chờ cấp trường</div></div></div>
    <div class="col-6 col-lg-2"><div class="report-card"><div class="report-card-value"><?= $num($s['rejected']) ?></div><div class="report-card-label">Bị từ chối</div></div></div>
    <div class="col-6 col-lg-2"><div class="report-card"><div class="report-card-value"><?= $num($s['need_edit']) ?></div><div class="report-card-label">Cần chỉnh sửa</div></div></div>
  </div>

  <?php $block('Theo bài học', 'Bài học', $report['by_lesson']); ?>
  <?php $block('Theo giáo viên (người tạo)', 'Giáo viên', $report['by_teacher']); ?>
  <?php $block('Theo hình thức hoạt động', 'Hình thức', $report['by_type']); ?>
<?php endif; ?>

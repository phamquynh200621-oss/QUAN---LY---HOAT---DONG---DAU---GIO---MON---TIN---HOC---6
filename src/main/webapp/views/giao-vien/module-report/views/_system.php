<?php
/** Nội dung báo cáo quản trị theo tiêu chí. Biến: $report (criteria, data, filters). */
$num  = static fn ($v): string => ReportService::number($v, 0);
$data = $report['data'];

$simple = static function (string $title, array $rows) use ($num): void {
    $max = ReportService::maxOf($rows, 'total');
    ?>
    <h3 class="h5 mt-4"><?= e($title) ?></h3>
    <div class="table-scroll"><table class="table table-sm align-middle">
      <thead><tr><th>Mục</th><th class="text-end">Số lượng</th><th style="width:40%"></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= e($row['name']) ?></td>
            <td class="text-end"><?= $num($row['total']) ?></td>
            <td><div class="bar" aria-hidden="true"><span style="width:<?= ReportService::barWidth((int) $row['total'], $max) ?>%"></span></div></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php
};
?>
<?php if ($report['criteria'] === 'accounts'): ?>
  <div class="row g-3 mb-2 report-cards">
    <div class="col-6 col-lg-3"><div class="report-card"><div class="report-card-value"><?= $num($data['created']) ?></div><div class="report-card-label">Tài khoản tạo mới trong kỳ</div></div></div>
    <div class="col-6 col-lg-3"><div class="report-card"><div class="report-card-value"><?= $num($data['logged_in']) ?></div><div class="report-card-label">Tài khoản có đăng nhập trong kỳ (lần gần nhất)</div></div></div>
  </div>
  <h3 class="h5 mt-4">Tài khoản theo vai trò (hiện tại)</h3>
  <div class="table-scroll"><table class="table table-sm align-middle">
    <thead><tr><th>Vai trò</th><th class="text-end">Tổng</th><th class="text-end">Hoạt động</th><th class="text-end">Đã khóa</th></tr></thead>
    <tbody>
      <?php foreach ($data['by_role'] as $row): ?>
        <tr><td><?= e($row['name']) ?></td><td class="text-end"><?= $num($row['total']) ?></td><td class="text-end"><?= $num($row['active']) ?></td><td class="text-end"><?= $num($row['locked']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
<?php elseif ($report['criteria'] === 'activities'): ?>
  <?php $simple('Hoạt động theo trạng thái (tính theo ngày tạo)', $data['by_status']); ?>
<?php else: ?>
  <?php $simple('Phiên tổ chức hoạt động theo trạng thái (tính theo ngày tạo phiên)', $data['sessions']); ?>
  <?php $simple('Kết quả học sinh theo trạng thái lưu (tính theo ngày ghi)', $data['results']); ?>
<?php endif; ?>

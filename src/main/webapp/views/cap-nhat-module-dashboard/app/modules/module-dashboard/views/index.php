<?php
/** Trang tổng quan. Biến: $greeting, $role, $cards, $lists, $actions. */
$tones = ['default' => '', 'warn' => ' is-warn', 'good' => ' is-good'];
?>
<div class="mb-4">
  <h2 class="h4 mb-1"><?= e($greeting) ?></h2>
  <p class="text-secondary mb-0"><?= e($role) ?> · <?= e(date('d/m/Y')) ?></p>
</div>

<?php if ($actions !== []): ?>
  <div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($actions as $i => $action): ?>
      <a class="btn <?= $i === 0 ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e($action['url']) ?>"><?= e($action['label']) ?></a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <?php foreach ($cards as $card): ?>
    <div class="col-12 col-sm-6 col-xl-3">
      <?php $tag = $card['url'] ? 'a' : 'div'; ?>
      <<?= $tag ?> class="dash-card<?= e($tones[$card['tone']] ?? '') ?>"<?= $card['url'] ? ' href="' . e($card['url']) . '"' : '' ?>>
        <span class="dash-card-label"><?= e($card['label']) ?></span>
        <span class="dash-card-value"><?= e($card['value']) ?></span>
        <?php if ($card['sub']): ?><span class="dash-card-sub"><?= e($card['sub']) ?></span><?php endif; ?>
      </<?= $tag ?>>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <?php foreach ($lists as $list): ?>
    <div class="col-12 col-xl-6">
      <section class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="h6 mb-0"><?= e($list['title']) ?></h3>
          <?php if ($list['more_url']): ?><a class="small" href="<?= e($list['more_url']) ?>">Xem tất cả</a><?php endif; ?>
        </div>
        <?php if ($list['items'] === []): ?>
          <div class="card-body text-secondary"><?= e($list['empty']) ?></div>
        <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($list['items'] as $item): ?>
              <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                <div class="text-break">
                  <?php if ($item['url']): ?><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a><?php else: ?><?= e($item['title']) ?><?php endif; ?>
                  <div class="small text-secondary"><?= e($item['sub']) ?></div>
                </div>
                <?php if ($item['badge']): ?><span class="badge <?= e($item['badge'][1]) ?> text-nowrap"><?= e($item['badge'][0]) ?></span><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  <?php endforeach; ?>
</div>

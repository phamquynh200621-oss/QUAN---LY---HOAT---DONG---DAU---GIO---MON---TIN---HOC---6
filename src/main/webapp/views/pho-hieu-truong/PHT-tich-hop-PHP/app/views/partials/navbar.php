<?php
/** Phần bên phải thanh trên: chuông thông báo, tên người dùng, hồ sơ, đăng xuất. Biến cần có: $user. */
$unread = module_exists('module-notification') ? Notification::unreadCount((int) $user['id']) : null;
?>
<div class="ms-auto d-flex align-items-center gap-2">
  <?php if ($unread !== null): ?>
    <a class="btn btn-outline-secondary" href="<?= e(url('/notifications')) ?>">
      Thông báo<?php if ($unread > 0): ?> <span class="badge text-bg-danger"><?= (int) $unread ?><span class="visually-hidden"> chưa đọc</span></span><?php endif; ?>
    </a>
  <?php endif; ?>

  <div class="dropdown">
    <button class="btn user-menu-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
      <span class="user-menu-name"><?= e($user['full_name']) ?></span>
      <span class="user-menu-role"><?= e($user['role_name']) ?></span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
      <?php if (module_exists('module-profile')): ?>
        <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>">Hồ sơ cá nhân</a></li>
        <li><hr class="dropdown-divider"></li>
      <?php endif; ?>
      <li>
        <form method="post" action="<?= e(url('/logout')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="dropdown-item">Đăng xuất</button>
        </form>
      </li>
    </ul>
  </div>
</div>

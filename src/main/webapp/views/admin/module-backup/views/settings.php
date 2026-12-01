<?php
/** Cấu hình sao lưu tự động. Biến: $settings, $zipOk, $zipEncrypted, $cronCommand, $apiUrl, $backupsUrl. */
?>
<div class="row g-4">
  <div class="col-12 col-xl-6">
    <form id="settings-form" class="card" novalidate data-api="<?= e($apiUrl) ?>">
      <div class="card-body">
        <div class="alert d-none" role="alert" data-form-alert></div>

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" value="1"<?= $settings['enabled'] ? ' checked' : '' ?>>
          <label class="form-check-label" for="enabled">Bật sao lưu tự động</label>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="frequency">Tần suất</label>
            <select class="form-select" id="frequency" name="frequency">
              <option value="daily"<?= $settings['frequency'] === 'daily' ? ' selected' : '' ?>>Hằng ngày</option>
              <option value="weekly"<?= $settings['frequency'] === 'weekly' ? ' selected' : '' ?>>Hằng tuần</option>
            </select>
            <div class="invalid-feedback" data-error-for="frequency"></div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="run_time">Giờ chạy</label>
            <input type="time" class="form-control" id="run_time" name="run_time" value="<?= e($settings['run_time']) ?>">
            <div class="invalid-feedback" data-error-for="run_time"></div>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="storage_path">Thư mục lưu (trong dự án)</label>
          <input type="text" class="form-control" id="storage_path" name="storage_path" value="<?= e($settings['storage_path']) ?>" maxlength="200">
          <div class="form-text">Đường dẫn tương đối, ví dụ <code>storage/backups</code>. Nên đặt ngoài thư mục <code>public</code>.</div>
          <div class="invalid-feedback" data-error-for="storage_path"></div>
        </div>

        <div class="mb-0">
          <label class="form-label" for="max_keep">Số bản tự động giữ lại</label>
          <input type="number" class="form-control" id="max_keep" name="max_keep" min="1" max="100" value="<?= (int) $settings['max_keep'] ?>">
          <div class="form-text">Bản tự động cũ hơn sẽ bị xóa. Bản thủ công không bao giờ tự xóa.</div>
          <div class="invalid-feedback" data-error-for="max_keep"></div>
        </div>
      </div>
      <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary">Lưu cấu hình</button>
        <a class="btn btn-outline-secondary" href="<?= e($backupsUrl) ?>">Quay lại</a>
      </div>
    </form>
  </div>

  <div class="col-12 col-xl-6">
    <section class="card mb-4">
      <div class="card-body">
        <h2 class="h5">Đặt lịch chạy trên Windows</h2>
        <p>Cấu hình ở bên trái chỉ quyết định <em>khi nào</em> cần sao lưu. Việc chạy do Windows Task Scheduler gọi script mỗi giờ:</p>
        <ol class="ps-3">
          <li>Mở <strong>Task Scheduler</strong>, chọn <strong>Create Basic Task</strong>.</li>
          <li>Trigger: <strong>Daily</strong>, chọn «Repeat task every 1 hour».</li>
          <li>Action: <strong>Start a program</strong>, dán lệnh dưới đây:</li>
        </ol>
        <pre class="bg-light border rounded p-2 small text-break mb-2"><code><?= e($cronCommand) ?></code></pre>
        <p class="small text-secondary mb-0">Script tự kiểm tra đã tới kỳ chưa nên chạy dư không tạo bản thừa. Máy phải bật và XAMPP MySQL/MySQL Server phải đang chạy vào giờ đó.</p>
      </div>
    </section>

    <section class="card">
      <div class="card-body">
        <h2 class="h5">Mã hóa bản sao lưu</h2>
        <?php if (!$zipOk): ?>
          <p class="text-danger mb-0">PHP chưa bật extension <code>zip</code>.</p>
        <?php elseif ($zipEncrypted): ?>
          <p class="mb-0"><span class="badge text-bg-success">Đang mã hóa AES-256</span> Hãy lưu lại mật khẩu nén ở nơi an toàn: mất mật khẩu thì không mở được bản sao lưu.</p>
        <?php else: ?>
          <p><span class="badge text-bg-warning">Chưa mã hóa</span> Thêm khối sau vào <code>config/app.php</code> (trong mảng trả về), đổi mật khẩu của bạn:</p>
          <pre class="bg-light border rounded p-2 small mb-2"><code>'backup' =&gt; [
    'zip_password' =&gt; 'mat-khau-manh-cua-ban',
],</code></pre>
          <p class="small text-secondary mb-0">Chỉ áp dụng cho bản sao lưu tạo sau đó. Muốn phục hồi bản cũ chưa mã hóa thì để trống lại mật khẩu này.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>

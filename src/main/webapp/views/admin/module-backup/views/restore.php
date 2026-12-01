<?php
/** Phục hồi từ tệp sao lưu tải lên. Biến: $apiUrl, $backupsUrl, $zipEncrypted. */
?>
<div class="row">
  <div class="col-12 col-xl-7">
    <div class="alert alert-warning" role="alert">
      <strong>Cẩn thận:</strong> phục hồi sẽ <strong>thay thế</strong> dữ liệu hiện tại của các bảng trong phạm vi bản sao lưu.
      Hệ thống tự tạo bản sao lưu an toàn trước khi phục hồi, tự hoàn tác nếu có lỗi, và tạm khóa người dùng khác trong lúc chạy.
    </div>

    <form id="upload-form" class="card" novalidate data-api="<?= e($apiUrl) ?>" data-next="<?= e($backupsUrl) ?>">
      <div class="card-body">
        <div class="alert alert-danger d-none" role="alert" data-form-alert></div>

        <div class="mb-3">
          <label class="form-label" for="file">Tệp sao lưu (.zip)</label>
          <input type="file" class="form-control" id="file" name="file" accept=".zip,application/zip">
          <div class="form-text">
            Tệp phải do chính hệ thống này tạo ra<?= $zipEncrypted ? ' và được mã hóa bằng mật khẩu nén đang đặt trong config/app.php' : '' ?>.
            Mọi nội dung đều được kiểm tra trước khi nạp.
          </div>
          <div class="invalid-feedback" data-error-for="file"></div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="admin_password">Nhập lại mật khẩu của bạn để xác nhận</label>
          <input type="password" class="form-control" id="admin_password" name="admin_password" autocomplete="current-password">
          <div class="invalid-feedback" data-error-for="admin_password"></div>
        </div>

        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="confirm" name="confirm" value="1">
          <label class="form-check-label" for="confirm">Tôi hiểu dữ liệu hiện tại sẽ bị thay thế</label>
        </div>
        <div class="text-danger small mt-1" data-error-for="confirm"></div>
      </div>
      <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-warning">Phục hồi</button>
        <a class="btn btn-outline-secondary" href="<?= e($backupsUrl) ?>">Quay lại</a>
      </div>
    </form>
  </div>
</div>

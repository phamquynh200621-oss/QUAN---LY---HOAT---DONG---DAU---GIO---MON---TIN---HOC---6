/** JS của module-report: nút "In báo cáo" mở hộp thoại in của trình duyệt (chọn Lưu thành PDF nếu cần). */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-print]').forEach(function (button) {
    button.addEventListener('click', function () { window.print(); });
  });
});

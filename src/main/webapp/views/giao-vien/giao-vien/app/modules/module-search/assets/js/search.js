/** JS của module-search: hiện thông báo của thao tác trước (thêm/sửa/xóa hoạt động) sau khi chuyển về danh sách. */
document.addEventListener('DOMContentLoaded', function () {
  const message = sessionStorage.getItem('activityMessage');
  const box = document.getElementById('page-alert');
  if (!message || !box) return;
  sessionStorage.removeItem('activityMessage');
  box.className = 'alert alert-success';
  box.textContent = message;
});

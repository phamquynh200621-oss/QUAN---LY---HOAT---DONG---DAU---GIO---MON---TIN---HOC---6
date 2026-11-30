/**
 * JS của module-notification: đánh dấu đã đọc (từng thông báo hoặc tất cả).
 * Bấm vào tên hoạt động trong thông báo sẽ đánh dấu đã đọc rồi mới chuyển trang.
 */
document.addEventListener('DOMContentLoaded', function () {
  const page = document.querySelector('[data-notifications]');
  if (!page) return;

  const api = page.dataset.api;
  const alertBox = document.getElementById('page-alert');

  function showError(message) {
    alertBox.className = 'alert alert-danger';
    alertBox.textContent = message;
  }

  document.querySelectorAll('[data-mark-read]').forEach(function (button) {
    button.addEventListener('click', async function () {
      try {
        await window.api(api + '/' + button.dataset.id + '/read', { method: 'PATCH' });
        window.location.reload();
      } catch (error) {
        showError(error.message);
      }
    });
  });

  const readAll = document.querySelector('[data-read-all]');
  if (readAll) readAll.addEventListener('click', async function () {
    try {
      await window.api(api + '/read-all', { method: 'POST' });
      window.location.reload();
    } catch (error) {
      showError(error.message);
    }
  });

  document.querySelectorAll('a[data-open]').forEach(function (link) {
    link.addEventListener('click', async function (event) {
      if (link.dataset.read === '1') return;   // đã đọc: đi thẳng
      event.preventDefault();
      try {
        await window.api(api + '/' + link.dataset.id + '/read', { method: 'PATCH' });
      } catch (error) { /* vẫn chuyển trang dù không đánh dấu được */ }
      window.location.href = link.href;
    });
  });
});

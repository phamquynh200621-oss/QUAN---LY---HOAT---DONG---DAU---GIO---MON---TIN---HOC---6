/**
 * JS của module-approval:
 *  - Trang duyệt: gửi quyết định (approve / request-edit / reject) tới API rồi quay về hàng chờ.
 *  - Hàng chờ: hiện thông báo kết quả của lần duyệt trước (lưu trong sessionStorage).
 */
document.addEventListener('DOMContentLoaded', function () {
  const alertBox = document.getElementById('page-alert');

  const stored = sessionStorage.getItem('approvalMessage');
  if (stored && alertBox) {
    sessionStorage.removeItem('approvalMessage');
    alertBox.className = 'alert alert-success';
    alertBox.textContent = stored;
  }

  const form = document.getElementById('review-form');
  if (!form) return;

  const noteBox = form.elements.note;
  const noteError = form.querySelector('[data-error-for="note"]');
  const buttons = form.querySelectorAll('[data-decision]');

  function showError(message) {
    alertBox.className = 'alert alert-danger';
    alertBox.textContent = message;
    alertBox.scrollIntoView({ block: 'nearest' });
  }

  buttons.forEach(function (button) {
    button.addEventListener('click', async function () {
      const decision = button.dataset.decision;
      noteError.textContent = '';
      noteBox.classList.remove('is-invalid');
      alertBox.className = 'alert d-none';

      if (decision !== 'approve' && noteBox.value.trim() === '') {
        noteBox.classList.add('is-invalid');
        noteError.textContent = decision === 'reject' ? 'Hãy ghi lý do từ chối.' : 'Hãy ghi nội dung cần chỉnh sửa.';
        noteBox.focus();
        return;
      }
      const confirmText = { 'approve': 'Tiếp nhận hoạt động này?', 'reject': 'Từ chối hoạt động này?', 'request-edit': 'Yêu cầu người tạo chỉnh sửa?' };
      if (!window.confirm(confirmText[decision])) return;

      buttons.forEach(function (b) { b.disabled = true; });
      try {
        const result = await window.api(form.dataset.api + '/' + decision, { method: 'POST', body: { note: noteBox.value } });
        sessionStorage.setItem('approvalMessage', result.message);
        window.location.href = form.dataset.list;
      } catch (error) {
        showError(error.message);
        if (error.errors && error.errors.note) noteError.textContent = error.errors.note;
        buttons.forEach(function (b) { b.disabled = false; });
      }
    });
  });
});

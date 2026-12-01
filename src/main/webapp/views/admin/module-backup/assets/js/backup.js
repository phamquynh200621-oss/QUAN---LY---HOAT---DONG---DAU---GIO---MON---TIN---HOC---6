/**
 * JS của module-backup. Nhận biết trang bằng id:
 *  - Danh sách: tạo bản sao lưu (#create-form), phục hồi (#restore-form), xóa ([data-delete]).
 *  - Cấu hình tự động (#settings-form). Phục hồi từ tệp tải lên (#upload-form).
 * Các thao tác sao lưu/phục hồi có thể mất vài giây đến vài chục giây; nút bị khóa và hiện "Đang xử lý...".
 */
document.addEventListener('DOMContentLoaded', function () {
  const pageAlert = document.getElementById('page-alert');
  const stored = sessionStorage.getItem('backupMessage');
  if (stored && pageAlert) {
    sessionStorage.removeItem('backupMessage');
    pageAlert.className = 'alert alert-success';
    pageAlert.textContent = stored;
  }

  function showPageError(message) {
    if (!pageAlert) { window.alert(message); return; }
    pageAlert.className = 'alert alert-danger';
    pageAlert.textContent = message;
    pageAlert.scrollIntoView({ block: 'nearest' });
  }

  function clearErrors(form) {
    const box = form.querySelector('[data-form-alert]');
    if (box) box.className = 'alert alert-danger d-none';
    form.querySelectorAll('.is-invalid').forEach(function (n) { n.classList.remove('is-invalid'); });
    form.querySelectorAll('[data-error-for]').forEach(function (n) { n.textContent = ''; });
  }

  function showErrors(form, error) {
    const box = form.querySelector('[data-form-alert]');
    if (box) { box.textContent = error.message; box.className = 'alert alert-danger'; }
    Object.keys(error.errors || {}).forEach(function (field) {
      const input = form.elements[field];
      const slot = form.querySelector('[data-error-for="' + field + '"]');
      if (input && input.classList) input.classList.add('is-invalid');
      if (slot) slot.textContent = error.errors[field];
    });
  }

  // Gửi một form: lấy dữ liệu, gọi API, rồi chạy onSuccess; luôn khóa nút trong lúc chờ.
  function submitForm(form, buildRequest, onSuccess) {
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      clearErrors(form);
      const button = form.querySelector('[type="submit"]');
      const original = button.textContent;
      button.disabled = true;
      button.textContent = 'Đang xử lý...';
      try {
        const request = buildRequest();
        const result = await window.api(request.url, { method: request.method, body: request.body });
        onSuccess(result);
      } catch (error) {
        showErrors(form, error);
        button.disabled = false;
        button.textContent = original;
      }
    });
  }

  function reloadWith(message) {
    sessionStorage.setItem('backupMessage', message);
    window.location.reload();
  }

  // ----- Danh sách -----
  const page = document.querySelector('[data-backup]');
  if (page) {
    const api = page.dataset.api;

    const createModalEl = document.getElementById('create-modal');
    const createModal = new bootstrap.Modal(createModalEl);
    const createForm = document.getElementById('create-form');
    const createButton = document.querySelector('[data-create]');
    if (createButton) createButton.addEventListener('click', function () { clearErrors(createForm); createForm.reset(); createModal.show(); });
    submitForm(createForm, function () {
      return { url: api, method: 'POST', body: { scope: createForm.elements.scope.value, note: createForm.elements.note.value } };
    }, function (result) { reloadWith(result.message); });

    const restoreModalEl = document.getElementById('restore-modal');
    const restoreModal = new bootstrap.Modal(restoreModalEl);
    const restoreForm = document.getElementById('restore-form');
    let restoreId = null;
    document.querySelectorAll('[data-restore]').forEach(function (button) {
      button.addEventListener('click', function () {
        const row = button.closest('tr');
        restoreId = row.dataset.id;
        clearErrors(restoreForm);
        restoreForm.reset();
        restoreModalEl.querySelector('[data-restore-name]').textContent = row.dataset.name;
        restoreModal.show();
      });
    });
    submitForm(restoreForm, function () {
      return {
        url: api + '/' + restoreId + '/restore', method: 'POST',
        body: { admin_password: restoreForm.elements.admin_password.value, confirm: restoreForm.elements.confirm.checked },
      };
    }, function (result) { reloadWith(result.message); });

    document.querySelectorAll('[data-delete]').forEach(function (button) {
      button.addEventListener('click', async function () {
        const row = button.closest('tr');
        if (!window.confirm('Xóa bản sao lưu ' + row.dataset.name + '? Tệp trên ổ đĩa cũng bị xóa và không hoàn tác được.')) return;
        button.disabled = true;
        try {
          const result = await window.api(api + '/' + row.dataset.id, { method: 'DELETE' });
          reloadWith(result.message);
        } catch (error) {
          showPageError(error.message);
          button.disabled = false;
        }
      });
    });
  }

  // ----- Cấu hình tự động -----
  const settingsForm = document.getElementById('settings-form');
  if (settingsForm) {
    submitForm(settingsForm, function () {
      return {
        url: settingsForm.dataset.api, method: 'PUT',
        body: {
          enabled: settingsForm.elements.enabled.checked ? 1 : 0,
          frequency: settingsForm.elements.frequency.value,
          run_time: settingsForm.elements.run_time.value,
          storage_path: settingsForm.elements.storage_path.value,
          max_keep: settingsForm.elements.max_keep.value,
        },
      };
    }, function (result) {
      const box = settingsForm.querySelector('[data-form-alert]');
      box.className = 'alert alert-success';
      box.textContent = result.message;
      const button = settingsForm.querySelector('[type="submit"]');
      button.disabled = false;
      button.textContent = 'Lưu cấu hình';
    });
  }

  // ----- Phục hồi từ tệp tải lên -----
  const uploadForm = document.getElementById('upload-form');
  if (uploadForm) {
    submitForm(uploadForm, function () {
      const body = new FormData();
      if (uploadForm.elements.file.files.length) body.append('file', uploadForm.elements.file.files[0]);
      body.append('admin_password', uploadForm.elements.admin_password.value);
      body.append('confirm', uploadForm.elements.confirm.checked ? '1' : '0');
      return { url: uploadForm.dataset.api, method: 'POST', body: body };
    }, function (result) {
      sessionStorage.setItem('backupMessage', result.message);
      window.location.href = uploadForm.dataset.next;
    });
  }
});

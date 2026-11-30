/**
 * JS của form thêm/sửa hoạt động:
 *  - Ô "Bài học" lọc theo "Chủ đề" đã chọn.
 *  - Bộ câu hỏi và đáp án: thêm/xóa câu hỏi và đáp án; dựng bằng DOM (không dùng innerHTML) nên an toàn với nội dung người dùng.
 *  - Gửi dạng multipart (có tệp): thêm mới POST /api/activities; sửa POST /api/activities/{id} kèm _method=PUT.
 */
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('activity-form');
  if (!form) return;

  const editing = form.dataset.editing === '1';
  const lessons = JSON.parse(form.dataset.lessons || '[]');
  const initialQuestions = JSON.parse(form.dataset.questions || '[]');
  const topicSelect = form.elements.topic_id;
  const lessonSelect = form.elements.lesson_id;
  const formAlert = form.querySelector('[data-form-alert]');
  const submitButton = form.querySelector('[type="submit"]');
  const questionList = document.getElementById('question-list');
  const noQuestions = form.querySelector('[data-no-questions]');

  // ----- Chủ đề -> bài học -----
  function fillLessons(selectedId) {
    const topicId = parseInt(topicSelect.value, 10);
    lessonSelect.innerHTML = '';
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Chọn bài học';
    lessonSelect.appendChild(placeholder);

    lessons.filter(function (l) { return parseInt(l.topic_id, 10) === topicId; }).forEach(function (l) {
      const option = document.createElement('option');
      option.value = l.id;
      option.textContent = l.name + (l.status === 'inactive' ? ' (ngừng sử dụng)' : '');
      if (parseInt(l.id, 10) === selectedId) option.selected = true;
      lessonSelect.appendChild(option);
    });
  }
  topicSelect.addEventListener('change', function () { fillLessons(0); });
  fillLessons(parseInt(form.dataset.selectedLesson, 10) || 0);

  // ----- Câu hỏi và đáp án -----
  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function refreshQuestionNumbers() {
    const cards = questionList.querySelectorAll('[data-question]');
    cards.forEach(function (card, index) {
      card.querySelector('[data-question-title]').textContent = 'Câu hỏi ' + (index + 1);
    });
    noQuestions.classList.toggle('d-none', cards.length > 0);
  }

  function addAnswer(container, answer) {
    const row = el('div', 'd-flex gap-2 align-items-center mb-2');
    row.setAttribute('data-answer', '');

    const text = el('input', 'form-control form-control-sm');
    text.type = 'text';
    text.maxLength = 500;
    text.placeholder = 'Nội dung đáp án';
    text.setAttribute('aria-label', 'Nội dung đáp án');
    text.value = answer ? answer.text : '';
    text.setAttribute('data-answer-text', '');

    const checkWrap = el('div', 'form-check text-nowrap mb-0');
    const check = el('input', 'form-check-input');
    check.type = 'checkbox';
    check.checked = !!(answer && answer.is_correct);
    check.setAttribute('data-answer-correct', '');
    const checkId = 'c' + Math.random().toString(36).slice(2);
    check.id = checkId;
    const checkLabel = el('label', 'form-check-label small', 'Đúng');
    checkLabel.htmlFor = checkId;
    checkWrap.appendChild(check);
    checkWrap.appendChild(checkLabel);

    const remove = el('button', 'btn btn-outline-danger btn-sm', 'Xóa');
    remove.type = 'button';
    remove.addEventListener('click', function () { row.remove(); });

    row.appendChild(text);
    row.appendChild(checkWrap);
    row.appendChild(remove);
    container.appendChild(row);
  }

  function addQuestion(question) {
    const card = el('div', 'border rounded p-3 mb-3');
    card.setAttribute('data-question', '');

    const head = el('div', 'd-flex justify-content-between align-items-center mb-2');
    head.appendChild(el('strong', '', ''));
    head.firstChild.setAttribute('data-question-title', '');
    const remove = el('button', 'btn btn-outline-danger btn-sm', 'Xóa câu hỏi');
    remove.type = 'button';
    remove.addEventListener('click', function () { card.remove(); refreshQuestionNumbers(); });
    head.appendChild(remove);

    const text = el('textarea', 'form-control mb-2');
    text.rows = 2;
    text.maxLength = 1000;
    text.placeholder = 'Nội dung câu hỏi';
    text.setAttribute('aria-label', 'Nội dung câu hỏi');
    text.value = question ? question.text : '';
    text.setAttribute('data-question-text', '');

    const answers = el('div', 'mb-2');
    answers.setAttribute('data-answers', '');
    (question ? question.answers : []).forEach(function (a) { addAnswer(answers, a); });

    const addAnswerButton = el('button', 'btn btn-outline-secondary btn-sm mb-2', 'Thêm đáp án');
    addAnswerButton.type = 'button';
    addAnswerButton.addEventListener('click', function () {
      if (answers.querySelectorAll('[data-answer]').length >= 8) return;
      addAnswer(answers, null);
    });

    const explanation = el('input', 'form-control form-control-sm');
    explanation.type = 'text';
    explanation.maxLength = 1000;
    explanation.placeholder = 'Giải thích (không bắt buộc)';
    explanation.setAttribute('aria-label', 'Giải thích');
    explanation.value = question ? question.explanation : '';
    explanation.setAttribute('data-question-explanation', '');

    card.appendChild(head);
    card.appendChild(text);
    card.appendChild(answers);
    card.appendChild(addAnswerButton);
    card.appendChild(explanation);
    questionList.appendChild(card);
    refreshQuestionNumbers();
  }

  initialQuestions.forEach(addQuestion);
  refreshQuestionNumbers();
  form.querySelector('[data-add-question]').addEventListener('click', function () {
    if (questionList.querySelectorAll('[data-question]').length >= 50) return;
    addQuestion(null);
  });

  function collectQuestions() {
    return Array.prototype.map.call(questionList.querySelectorAll('[data-question]'), function (card) {
      return {
        text: card.querySelector('[data-question-text]').value,
        explanation: card.querySelector('[data-question-explanation]').value,
        answers: Array.prototype.map.call(card.querySelectorAll('[data-answer]'), function (row) {
          return {
            text: row.querySelector('[data-answer-text]').value,
            is_correct: row.querySelector('[data-answer-correct]').checked,
          };
        }),
      };
    });
  }

  // ----- Gửi form -----
  function clearErrors() {
    formAlert.className = 'alert alert-danger d-none';
    form.querySelectorAll('.is-invalid').forEach(function (n) { n.classList.remove('is-invalid'); });
    form.querySelectorAll('[data-error-for]').forEach(function (n) { n.textContent = ''; });
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    clearErrors();
    submitButton.disabled = true;

    try {
      const body = new FormData();
      ['title', 'topic_id', 'lesson_id', 'type_id', 'description', 'content'].forEach(function (name) {
        body.append(name, form.elements[name].value);
      });
      body.append('questions', JSON.stringify(collectQuestions()));
      Array.prototype.forEach.call(form.elements.files.files, function (file) { body.append('files[]', file); });
      form.querySelectorAll('[data-remove-file]:checked').forEach(function (box) { body.append('remove_file_ids[]', box.value); });
      if (editing) body.append('_method', 'PUT');   // PHP chỉ đọc multipart của POST

      const result = await window.api(form.dataset.api, { method: 'POST', body: body });
      sessionStorage.setItem('activityMessage', result.message);
      window.location.href = form.dataset.showBase + '/' + result.data.id;
    } catch (error) {
      formAlert.textContent = error.message;
      formAlert.className = 'alert alert-danger';
      Object.keys(error.errors || {}).forEach(function (field) {
        const input = form.elements[field];
        const slot = form.querySelector('[data-error-for="' + field + '"]');
        if (input && input.classList) input.classList.add('is-invalid');
        if (slot) slot.textContent = error.errors[field];
      });
      formAlert.scrollIntoView({ block: 'nearest' });
    } finally {
      submitButton.disabled = false;
    }
  });
});

(function () {
  const boot = window.__BOOT__ || {};
  const base = boot.base || '';
  const csrf = boot.csrf || '';

  const $ = (sel) => document.querySelector(sel);
  const modalRoot = $('#modal-root');

  function apiUrl(path) {
    return base + path;
  }

  async function apiJson(path, method, bodyObj) {
    const opts = {
      method,
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
    };
    if (method !== 'GET' && method !== 'HEAD') {
      opts.body = JSON.stringify({ ...bodyObj, csrf_token: csrf });
    }
    const res = await fetch(apiUrl(path), opts);
    const data = await res.json().catch(() => ({}));
    return { res, data };
  }

  function openModal(html) {
    modalRoot.innerHTML = html;
    modalRoot.classList.add('open');
    modalRoot.setAttribute('aria-hidden', 'false');
  }

  function closeModal() {
    modalRoot.classList.remove('open');
    modalRoot.setAttribute('aria-hidden', 'true');
    modalRoot.innerHTML = '';
  }

  modalRoot.addEventListener('click', (e) => {
    if (e.target === modalRoot) closeModal();
  });

  $('#btn-logout').addEventListener('click', async () => {
    try {
      await apiJson('/api/logout.php', 'POST', {});
      window.location.href = apiUrl('/login.php');
    } catch (e) {
      window.AlertToast.show('Could not log out.', 'error');
    }
  });

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  let criteriaList = [];

  async function loadEventsSelect() {
    const { data } = await apiJson('/api/events.php', 'GET', {});
    if (!data.ok) return;
    const sel = $('#sf-event');
    const prev = sel.value;
    sel.innerHTML = '<option value="">Select event…</option>';
    data.events.forEach((ev) => {
      const o = document.createElement('option');
      o.value = String(ev.id);
      o.textContent = ev.event_name + ' (' + ev.event_date + ')';
      sel.appendChild(o);
    });
    if (prev) sel.value = prev;
  }

  function renderCriteriaFields(prefix, scoresMap) {
    const host = prefix === 'sf' ? $('#sf-criteria') : modalRoot.querySelector('#m-crit-host');
    if (!host) return;
    host.innerHTML = '';
    criteriaList.forEach((c) => {
      const val = scoresMap && scoresMap[c.id] ? scoresMap[c.id].rating : '';
      const lab = document.createElement('label');
      lab.className = 'field';
      lab.innerHTML =
        '<span>' +
        escapeHtml(c.name) +
        '</span><select name="c_' +
        c.id +
        '" ' +
        (prefix === 'sf' ? 'required' : '') +
        '><option value="">Select…</option>' +
        [1, 2, 3, 4, 5]
          .map((n) => '<option value="' + n + '"' + (Number(val) === n ? ' selected' : '') + '>' + n + '</option>')
          .join('') +
        '</select>';
      host.appendChild(lab);
    });
  }

  async function loadCriteriaAndForm() {
    const { data } = await apiJson('/api/criteria.php', 'GET', {});
    if (!data.ok) {
      window.AlertToast.show(data.error || 'Could not load criteria', 'error');
      return;
    }
    criteriaList = data.criteria || [];
    renderCriteriaFields('sf', null);
  }

  async function refreshMyEvaluations() {
    const { data } = await apiJson('/api/evaluations.php', 'GET', {});
    if (!data.ok) {
      window.AlertToast.show(data.error || 'Could not load your evaluations', 'error');
      return;
    }
    const tb = $('#my-eval-tbody');
    tb.innerHTML = '';
    data.evaluations.forEach((row) => {
      const tr = document.createElement('tr');
      tr.innerHTML =
        '<td>' +
        escapeHtml(row.event_name) +
        '<div class="small muted">' +
        escapeHtml(row.event_date) +
        '</div></td><td>' +
        row.overall_rating +
        '</td><td class="small">' +
        escapeHtml(row.created_at) +
        '</td><td class="row-actions"><button type="button" class="btn small btn-edit" data-id="' +
        row.id +
        '">Edit</button> <button type="button" class="btn small danger btn-del" data-id="' +
        row.id +
        '">Delete</button></td>';
      tb.appendChild(tr);
    });
  }

  $('#form-eval').addEventListener('submit', async (e) => {
    e.preventDefault();
    const event_id = Number($('#sf-event').value);
    const overall_rating = Number($('#sf-overall').value);
    const comments = $('#sf-comments').value.trim();
    const criterion_scores = {};
    for (const c of criteriaList) {
      const sel = document.querySelector('#sf-criteria [name="c_' + c.id + '"]');
      if (!sel || !sel.value) {
        window.AlertToast.show('Please rate all criteria.', 'error');
        return;
      }
      criterion_scores[c.id] = Number(sel.value);
    }
    const { data } = await apiJson('/api/evaluations.php', 'POST', {
      event_id,
      overall_rating,
      comments,
      criterion_scores,
    });
    if (!data.ok) {
      window.AlertToast.show(data.error || 'Submit failed', 'error');
      return;
    }
    window.AlertToast.show('Evaluation submitted.', 'success');
    $('#form-eval').reset();
    await loadCriteriaAndForm();
    await loadEventsSelect();
    await refreshMyEvaluations();
  });

  $('#my-eval-tbody').addEventListener('click', async (e) => {
    const edit = e.target.closest('.btn-edit');
    const del = e.target.closest('.btn-del');
    if (edit) await openEdit(Number(edit.getAttribute('data-id')));
    if (del) openDelete(Number(del.getAttribute('data-id')));
  });

  function openDelete(id) {
    openModal(
      '<div class="modal"><h3>Delete your evaluation</h3><p class="muted">This cannot be undone.</p>' +
        '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
        '<button type="button" class="btn danger" id="ok-del">Delete</button></div></div>'
    );
    modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
    modalRoot.querySelector('#ok-del').addEventListener('click', async () => {
      const { data } = await apiJson('/api/evaluations.php', 'DELETE', { id });
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Delete failed', 'error');
        return;
      }
      closeModal();
      window.AlertToast.show('Evaluation removed.', 'success');
      await refreshMyEvaluations();
    });
  }

  async function openEdit(id) {
    const [{ data: evData }, { data: evList }] = await Promise.all([
      apiJson('/api/evaluations.php?id=' + encodeURIComponent(id), 'GET', {}),
      apiJson('/api/events.php', 'GET', {}),
    ]);
    if (!evData.ok) {
      window.AlertToast.show(evData.error || 'Could not load evaluation', 'error');
      return;
    }
    const ev = evData.evaluation;
    const scores = ev.criterion_scores || {};
    const eventOpts = (evList.events || [])
      .map(
        (x) =>
          '<option value="' +
          x.id +
          '"' +
          (Number(ev.event_id) === Number(x.id) ? ' selected' : '') +
          '>' +
          escapeHtml(x.event_name) +
          '</option>'
      )
      .join('');

    openModal(
      '<div class="modal"><h3>Edit evaluation</h3><div class="stack">' +
        '<label class="field"><span>Event</span><select id="m-ev">' +
        eventOpts +
        '</select></label>' +
        '<label class="field"><span>Overall rating</span><select id="m-ov">' +
        [1, 2, 3, 4, 5]
          .map((n) => '<option value="' + n + '"' + (Number(ev.overall_rating) === n ? ' selected' : '') + '>' + n + '</option>')
          .join('') +
        '</select></label>' +
        '<div id="m-crit-host" class="stack"></div>' +
        '<label class="field"><span>Comments</span><textarea id="m-co">' +
        escapeHtml(ev.comments || '') +
        '</textarea></label></div>' +
        '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
        '<button type="button" class="btn primary" id="m-save">Save</button></div></div>'
    );
    renderCriteriaFields('modal', scores);
    modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
    modalRoot.querySelector('#m-save').addEventListener('click', async () => {
      const criterion_scores = {};
      for (const c of criteriaList) {
        const sel = modalRoot.querySelector('[name="c_' + c.id + '"]');
        if (!sel || !sel.value) {
          window.AlertToast.show('Please rate all criteria.', 'error');
          return;
        }
        criterion_scores[c.id] = Number(sel.value);
      }
      const payload = {
        id,
        event_id: Number(modalRoot.querySelector('#m-ev').value),
        overall_rating: Number(modalRoot.querySelector('#m-ov').value),
        comments: modalRoot.querySelector('#m-co').value,
        criterion_scores,
      };
      const { data } = await apiJson('/api/evaluations.php', 'PUT', payload);
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Update failed', 'error');
        return;
      }
      closeModal();
      window.AlertToast.show('Evaluation updated.', 'success');
      await refreshMyEvaluations();
    });
  }

  async function init() {
    await Promise.all([loadEventsSelect(), loadCriteriaAndForm(), refreshMyEvaluations()]);
  }

  init().catch(() => window.AlertToast.show('Failed to load page.', 'error'));
})();

(function () {
  const boot = window.__BOOT__ || {};
  const base = boot.base || '';
  let csrf = boot.csrf || '';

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
    if (!res.ok && res.status !== 422) {
      throw new Error(data.error || res.statusText);
    }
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

  /* Tabs */
  document.querySelectorAll('.tab').forEach((btn) => {
    btn.addEventListener('click', () => {
      const tab = btn.getAttribute('data-tab');
      document.querySelectorAll('.tab').forEach((b) => b.classList.toggle('active', b === btn));
      document.querySelectorAll('[data-tab-panel]').forEach((p) => {
        p.classList.toggle('active', p.getAttribute('data-tab-panel') === tab);
      });
    });
  });

  /* Logout */
  $('#btn-logout').addEventListener('click', async () => {
    try {
      await apiJson('/api/logout.php', 'POST', {});
      window.location.href = apiUrl('/login.php');
    } catch (e) {
      window.AlertToast.show('Could not log out.', 'error');
    }
  });

  let chartDist;
  let chartCrit;

  function destroyCharts() {
    if (chartDist) {
      chartDist.destroy();
      chartDist = null;
    }
    if (chartCrit) {
      chartCrit.destroy();
      chartCrit = null;
    }
  }

  function buildQuery(params) {
    const q = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => {
      if (v !== '' && v !== null && v !== undefined) q.set(k, String(v));
    });
    const s = q.toString();
    return s ? '?' + s : '';
  }

  async function loadFilterEvents() {
    const { data } = await apiJson('/api/events.php', 'GET', {});
    if (!data.ok) return;
    const sel = $('#f-event');
    const keep = sel.value;
    sel.innerHTML = '<option value="">All events</option>';
    data.events.forEach((ev) => {
      const o = document.createElement('option');
      o.value = String(ev.id);
      o.textContent = ev.event_name + ' (' + ev.event_date + ')';
      sel.appendChild(o);
    });
    if (keep) sel.value = keep;
  }

  async function refreshAnalytics() {
    const params = {
      event_id: $('#f-event').value,
      date_from: $('#f-from').value,
      date_to: $('#f-to').value,
    };
    const { data } = await apiJson('/api/analytics.php' + buildQuery(params), 'GET', {});
    if (!data.ok) {
      window.AlertToast.show(data.error || 'Analytics failed', 'error');
      return;
    }
    const distLabels = ['1', '2', '3', '4', '5'];
    const distData = distLabels.map((_, i) => data.rating_distribution[i + 1] || 0);
    const critLabels = (data.criteria_averages || []).map((c) => c.name);
    const critData = (data.criteria_averages || []).map((c) => c.avg);

    destroyCharts();
    const common = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#cbd5e1' } } },
      scales: {
        x: { ticks: { color: '#94a3b8' }, grid: { color: '#334155' } },
        y: { ticks: { color: '#94a3b8' }, grid: { color: '#334155' }, beginAtZero: true },
      },
    };

    const ctx1 = document.getElementById('chart-dist');
    if (ctx1) {
      chartDist = new Chart(ctx1, {
        type: 'bar',
        data: {
          labels: distLabels,
          datasets: [
            {
              label: 'Responses',
              data: distData,
              backgroundColor: 'rgba(56, 189, 248, 0.55)',
              borderColor: 'rgba(14, 165, 233, 1)',
              borderWidth: 1,
            },
          ],
        },
        options: { ...common, plugins: { ...common.plugins, title: { display: true, text: 'Total: ' + data.total + ' · Avg: ' + data.avg_overall, color: '#94a3b8' } } },
      });
    }

    const ctx2 = document.getElementById('chart-crit');
    if (ctx2) {
      chartCrit = new Chart(ctx2, {
        type: 'bar',
        data: {
          labels: critLabels,
          datasets: [
            {
              label: 'Average (1–5)',
              data: critData,
              backgroundColor: 'rgba(167, 139, 250, 0.55)',
              borderColor: 'rgba(139, 92, 246, 1)',
              borderWidth: 1,
            },
          ],
        },
        options: {
          indexAxis: 'y',
          ...common,
        },
      });
    }
  }

  async function refreshEvaluations() {
    const minR = $('#f-minr').value;
    const maxR = $('#f-maxr').value;
    if (minR && maxR && Number(minR) > Number(maxR)) {
      window.AlertToast.show('Min rating cannot be greater than max rating.', 'error');
      return;
    }
    const params = {
      event_id: $('#f-event').value,
      date_from: $('#f-from').value,
      date_to: $('#f-to').value,
      min_rating: minR,
      max_rating: maxR,
    };
    const { data } = await apiJson('/api/evaluations.php' + buildQuery(params), 'GET', {});
    if (!data.ok) {
      window.AlertToast.show(data.error || 'Could not load evaluations', 'error');
      return;
    }
    const tb = $('#eval-tbody');
    tb.innerHTML = '';
    $('#eval-count').textContent = '(' + data.evaluations.length + ')';
    data.evaluations.forEach((row) => {
      const tr = document.createElement('tr');
      tr.innerHTML =
        '<td>' +
        row.id +
        '</td><td>' +
        escapeHtml(row.user_name) +
        '<div class="small muted">' +
        escapeHtml(row.student_number) +
        '</div></td><td>' +
        escapeHtml(row.event_name) +
        '</td><td>' +
        row.overall_rating +
        '</td><td class="small">' +
        escapeHtml(row.created_at) +
        '</td><td class="row-actions"><button type="button" class="btn small btn-edit-eval" data-id="' +
        row.id +
        '">Edit</button> <button type="button" class="btn small danger btn-del-eval" data-id="' +
        row.id +
        '">Delete</button></td>';
      tb.appendChild(tr);
    });
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  $('#f-apply').addEventListener('click', async () => {
    await Promise.all([refreshEvaluations(), refreshAnalytics()]);
    window.AlertToast.show('Filters applied.', 'success');
  });

  document.getElementById('eval-tbody').addEventListener('click', async (e) => {
    const edit = e.target.closest('.btn-edit-eval');
    const del = e.target.closest('.btn-del-eval');
    if (edit) await openEvalEdit(Number(edit.getAttribute('data-id')));
    if (del) openEvalDelete(Number(del.getAttribute('data-id')));
  });

  function openEvalDelete(id) {
    openModal(
      '<div class="modal" role="dialog"><h3>Delete evaluation</h3><p class="muted">This cannot be undone.</p>' +
        '<div class="modal-actions">' +
        '<button type="button" class="btn" data-close>Cancel</button>' +
        '<button type="button" class="btn danger" id="confirm-del-eval">Delete</button></div></div>'
    );
    modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
    modalRoot.querySelector('#confirm-del-eval').addEventListener('click', async () => {
      const { data } = await apiJson('/api/evaluations.php', 'DELETE', { id });
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Delete failed', 'error');
        return;
      }
      closeModal();
      window.AlertToast.show('Evaluation deleted.', 'success');
      await Promise.all([refreshEvaluations(), refreshAnalytics()]);
    });
  }

  async function openEvalEdit(id) {
    const [{ data: evData }, { data: evList }, { data: critData }] = await Promise.all([
      apiJson('/api/evaluations.php?id=' + encodeURIComponent(id), 'GET', {}),
      apiJson('/api/events.php', 'GET', {}),
      apiJson('/api/criteria.php?all=1', 'GET', {}),
    ]);
    if (!evData.ok || !evList.ok) {
      window.AlertToast.show(evData.error || 'Could not load evaluation', 'error');
      return;
    }
    const ev = evData.evaluation;
    const scores = ev.criterion_scores || {};
    const critRows = (critData.criteria || []).filter((c) => Number(c.active) === 1);
    let critHtml = '';
    critRows.forEach((c) => {
      const cid = c.id;
      const val = scores[cid] ? scores[cid].rating : 3;
      critHtml +=
        '<label class="field"><span>' +
        escapeHtml(c.name) +
        '</span><select name="c_' +
        cid +
        '">' +
        [1, 2, 3, 4, 5]
          .map((n) => '<option value="' + n + '"' + (Number(val) === n ? ' selected' : '') + '>' + n + '</option>')
          .join('') +
        '</select></label>';
    });

    const eventOpts = evList.events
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
      '<div class="modal" role="dialog"><h3>Edit evaluation #' +
        id +
        '</h3>' +
        '<p class="small muted">' +
        escapeHtml(ev.user_name) +
        ' · ' +
        escapeHtml(ev.student_number) +
        '</p>' +
        '<div class="stack">' +
        '<label class="field"><span>Event</span><select id="m-ev-event">' +
        eventOpts +
        '</select></label>' +
        '<label class="field"><span>Overall rating</span><select id="m-ev-overall">' +
        [1, 2, 3, 4, 5]
          .map((n) => '<option value="' + n + '"' + (Number(ev.overall_rating) === n ? ' selected' : '') + '>' + n + '</option>')
          .join('') +
        '</select></label>' +
        critHtml +
        '<label class="field"><span>Comments</span><textarea id="m-ev-comments">' +
        escapeHtml(ev.comments || '') +
        '</textarea></label>' +
        '</div>' +
        '<div class="modal-actions">' +
        '<button type="button" class="btn" data-close>Cancel</button>' +
        '<button type="button" class="btn primary" id="m-ev-save">Save</button></div></div>'
    );
    modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
    modalRoot.querySelector('#m-ev-save').addEventListener('click', async () => {
      const criterion_scores = {};
      critRows.forEach((c) => {
        const sel = modalRoot.querySelector('[name="c_' + c.id + '"]');
        criterion_scores[c.id] = Number(sel.value);
      });
      const payload = {
        id,
        event_id: Number(modalRoot.querySelector('#m-ev-event').value),
        overall_rating: Number(modalRoot.querySelector('#m-ev-overall').value),
        comments: modalRoot.querySelector('#m-ev-comments').value,
        criterion_scores,
      };
      const { data } = await apiJson('/api/evaluations.php', 'PUT', payload);
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Update failed', 'error');
        return;
      }
      closeModal();
      window.AlertToast.show('Evaluation updated.', 'success');
      await Promise.all([refreshEvaluations(), refreshAnalytics()]);
    });
  }

  /* Events CRUD */
  async function refreshEventsTable() {
    const { data } = await apiJson('/api/events.php', 'GET', {});
    if (!data.ok) return;
    const tb = $('#events-tbody');
    tb.innerHTML = '';
    data.events.forEach((ev) => {
      const tr = document.createElement('tr');
      tr.innerHTML =
        '<td>' +
        escapeHtml(ev.event_name) +
        '</td><td>' +
        escapeHtml(ev.event_date) +
        '</td><td class="row-actions"><button type="button" class="btn small btn-edit-event" data-id="' +
        ev.id +
        '">Edit</button> <button type="button" class="btn small danger btn-del-event" data-id="' +
        ev.id +
        '">Delete</button></td>';
      tb.appendChild(tr);
    });
  }

  $('#btn-event-new').addEventListener('click', () => {
    openModal(
      '<div class="modal"><h3>New event</h3><div class="stack">' +
        '<label class="field"><span>Name</span><input id="m-en-name"></label>' +
        '<label class="field"><span>Date</span><input id="m-en-date" type="date"></label></div>' +
        '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
        '<button type="button" class="btn primary" id="m-en-save">Create</button></div></div>'
    );
    modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
    modalRoot.querySelector('#m-en-save').addEventListener('click', async () => {
      const payload = {
        event_name: modalRoot.querySelector('#m-en-name').value.trim(),
        event_date: modalRoot.querySelector('#m-en-date').value,
      };
      const { data } = await apiJson('/api/events.php', 'POST', payload);
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Could not create', 'error');
        return;
      }
      closeModal();
      window.AlertToast.show('Event created.', 'success');
      await refreshEventsTable();
      await loadFilterEvents();
    });
  });

  $('#events-tbody').addEventListener('click', async (e) => {
    const ed = e.target.closest('.btn-edit-event');
    const dl = e.target.closest('.btn-del-event');
    if (ed) {
      const id = Number(ed.getAttribute('data-id'));
      const tr = ed.closest('tr');
      const cells = tr ? tr.querySelectorAll('td') : [];
      const name = cells[0] ? cells[0].textContent : '';
      const date = cells[1] ? cells[1].textContent.trim() : '';
      openModal(
        '<div class="modal"><h3>Edit event</h3><div class="stack">' +
          '<label class="field"><span>Name</span><input id="m-ee-name" value="' +
          escapeHtml(name) +
          '"></label>' +
          '<label class="field"><span>Date</span><input id="m-ee-date" type="date" value="' +
          escapeHtml(date) +
          '"></label></div>' +
          '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
          '<button type="button" class="btn primary" id="m-ee-save">Save</button></div></div>'
      );
      modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
      modalRoot.querySelector('#m-ee-save').addEventListener('click', async () => {
        const payload = {
          id,
          event_name: modalRoot.querySelector('#m-ee-name').value.trim(),
          event_date: modalRoot.querySelector('#m-ee-date').value,
        };
        const { data } = await apiJson('/api/events.php', 'PUT', payload);
        if (!data.ok) {
          window.AlertToast.show(data.error || 'Update failed', 'error');
          return;
        }
        closeModal();
        window.AlertToast.show('Event updated.', 'success');
        await refreshEventsTable();
        await loadFilterEvents();
      });
    }
    if (dl) {
      const id = Number(dl.getAttribute('data-id'));
      openModal(
        '<div class="modal"><h3>Delete event</h3><p class="muted">Deletes linked evaluations.</p>' +
          '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
          '<button type="button" class="btn danger" id="m-ed-ok">Delete</button></div></div>'
      );
      modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
      modalRoot.querySelector('#m-ed-ok').addEventListener('click', async () => {
        const { data } = await apiJson('/api/events.php', 'DELETE', { id });
        if (!data.ok) {
          window.AlertToast.show(data.error || 'Delete failed', 'error');
          return;
        }
        closeModal();
        window.AlertToast.show('Event deleted.', 'success');
        await refreshEventsTable();
        await loadFilterEvents();
      });
    }
  });

  /* Criteria */
  async function refreshCriteriaTable() {
    const { data } = await apiJson('/api/criteria.php?all=1', 'GET', {});
    if (!data.ok) return;
    const tb = $('#criteria-tbody');
    tb.innerHTML = '';
    data.criteria.forEach((c) => {
      const tr = document.createElement('tr');
      tr.innerHTML =
        '<td>' +
        escapeHtml(c.name) +
        '</td><td>' +
        c.sort_order +
        '</td><td>' +
        (c.active == 1 ? 'Yes' : 'No') +
        '</td><td class="row-actions"><button type="button" class="btn small btn-edit-crit" data-id="' +
        c.id +
        '">Edit</button> ' +
        (c.active == 1
          ? '<button type="button" class="btn small danger btn-deact-crit" data-id="' + c.id + '">Deactivate</button>'
          : '') +
        '</td>';
      tb.appendChild(tr);
    });
  }

  $('#btn-crit-new').addEventListener('click', () => {
    openModal(
      '<div class="modal"><h3>New criterion</h3><div class="stack">' +
        '<label class="field"><span>Name</span><input id="m-cn-name"></label>' +
        '<label class="field"><span>Sort order</span><input id="m-cn-ord" type="number" value="0"></label></div>' +
        '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
        '<button type="button" class="btn primary" id="m-cn-save">Create</button></div></div>'
    );
    modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
    modalRoot.querySelector('#m-cn-save').addEventListener('click', async () => {
      const payload = {
        name: modalRoot.querySelector('#m-cn-name').value.trim(),
        sort_order: Number(modalRoot.querySelector('#m-cn-ord').value || 0),
      };
      const { data } = await apiJson('/api/criteria.php', 'POST', payload);
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Could not create', 'error');
        return;
      }
      closeModal();
      window.AlertToast.show('Criterion added.', 'success');
      await refreshCriteriaTable();
    });
  });

  $('#criteria-tbody').addEventListener('click', async (e) => {
    const ed = e.target.closest('.btn-edit-crit');
    const de = e.target.closest('.btn-deact-crit');
    if (ed) {
      const id = Number(ed.getAttribute('data-id'));
      const { data } = await apiJson('/api/criteria.php?all=1', 'GET', {});
      const c = (data.criteria || []).find((x) => Number(x.id) === id);
      if (!c) return;
      openModal(
        '<div class="modal"><h3>Edit criterion</h3><div class="stack">' +
          '<label class="field"><span>Name</span><input id="m-ce-name" value="' +
          escapeHtml(c.name) +
          '"></label>' +
          '<label class="field"><span>Sort order</span><input id="m-ce-ord" type="number" value="' +
          c.sort_order +
          '"></label>' +
          '<label class="field"><span>Active</span><select id="m-ce-act"><option value="1">Yes</option><option value="0">No</option></select></label></div>' +
          '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
          '<button type="button" class="btn primary" id="m-ce-save">Save</button></div></div>'
      );
      modalRoot.querySelector('#m-ce-act').value = String(c.active);
      modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
      modalRoot.querySelector('#m-ce-save').addEventListener('click', async () => {
        const payload = {
          id,
          name: modalRoot.querySelector('#m-ce-name').value.trim(),
          sort_order: Number(modalRoot.querySelector('#m-ce-ord').value || 0),
          active: Number(modalRoot.querySelector('#m-ce-act').value),
        };
        const { data: out } = await apiJson('/api/criteria.php', 'PUT', payload);
        if (!out.ok) {
          window.AlertToast.show(out.error || 'Update failed', 'error');
          return;
        }
        closeModal();
        window.AlertToast.show('Criterion updated.', 'success');
        await refreshCriteriaTable();
      });
    }
    if (de) {
      const id = Number(de.getAttribute('data-id'));
      const { data } = await apiJson('/api/criteria.php', 'DELETE', { id });
      if (!data.ok) window.AlertToast.show(data.error || 'Failed', 'error');
      else {
        window.AlertToast.show('Criterion deactivated.', 'success');
        await refreshCriteriaTable();
      }
    }
  });

  /* Users */
  let selfUserId = 0;
  async function refreshUsersTable() {
    const { data } = await apiJson('/api/users.php', 'GET', {});
    if (!data.ok) return;
    selfUserId = data.self_id || 0;
    const tb = $('#users-tbody');
    tb.innerHTML = '';
    data.users.forEach((u) => {
      const tr = document.createElement('tr');
      const delBtn =
        Number(u.id) === selfUserId
          ? ''
          : '<button type="button" class="btn small danger btn-del-user" data-id="' + u.id + '">Delete</button>';
      tr.innerHTML =
        '<td>' +
        escapeHtml(u.name) +
        '</td><td>' +
        escapeHtml(u.student_number) +
        '</td><td>' +
        escapeHtml(u.role) +
        '</td><td class="row-actions"><button type="button" class="btn small btn-edit-user" data-id="' +
        u.id +
        '">Edit</button> ' +
        delBtn +
        '</td>';
      tb.appendChild(tr);
    });
  }

  $('#btn-user-new').addEventListener('click', () => {
    openModal(
      '<div class="modal"><h3>New user</h3><div class="stack">' +
        '<label class="field"><span>Name</span><input id="m-un-name"></label>' +
        '<label class="field"><span>Student / officer number</span><input id="m-un-sn"></label>' +
        '<label class="field"><span>Role</span><select id="m-un-role"><option value="student">student</option><option value="admin">admin</option></select></label>' +
        '<label class="field"><span>Password</span><input id="m-un-pw" type="password"></label></div>' +
        '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
        '<button type="button" class="btn primary" id="m-un-save">Create</button></div></div>'
    );
    modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
    modalRoot.querySelector('#m-un-save').addEventListener('click', async () => {
      const payload = {
        name: modalRoot.querySelector('#m-un-name').value.trim(),
        student_number: modalRoot.querySelector('#m-un-sn').value.trim(),
        role: modalRoot.querySelector('#m-un-role').value,
        password: modalRoot.querySelector('#m-un-pw').value,
      };
      const { data } = await apiJson('/api/users.php', 'POST', payload);
      if (!data.ok) {
        window.AlertToast.show(data.error || 'Could not create user', 'error');
        return;
      }
      closeModal();
      window.AlertToast.show('User created.', 'success');
      await refreshUsersTable();
    });
  });

  $('#users-tbody').addEventListener('click', async (e) => {
    const ed = e.target.closest('.btn-edit-user');
    const dl = e.target.closest('.btn-del-user');
    if (ed) {
      const id = Number(ed.getAttribute('data-id'));
      const { data } = await apiJson('/api/users.php', 'GET', {});
      const u = (data.users || []).find((x) => Number(x.id) === id);
      if (!u) return;
      openModal(
        '<div class="modal"><h3>Edit user</h3><div class="stack">' +
          '<label class="field"><span>Name</span><input id="m-ue-name" value="' +
          escapeHtml(u.name) +
          '"></label>' +
          '<label class="field"><span>Number</span><input id="m-ue-sn" value="' +
          escapeHtml(u.student_number) +
          '"></label>' +
          '<label class="field"><span>Role</span><select id="m-ue-role"><option value="student">student</option><option value="admin">admin</option></select></label>' +
          '<label class="field"><span>New password (optional)</span><input id="m-ue-pw" type="password"></label></div>' +
          '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
          '<button type="button" class="btn primary" id="m-ue-save">Save</button></div></div>'
      );
      modalRoot.querySelector('#m-ue-role').value = u.role;
      modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
      modalRoot.querySelector('#m-ue-save').addEventListener('click', async () => {
        const payload = {
          id,
          name: modalRoot.querySelector('#m-ue-name').value.trim(),
          student_number: modalRoot.querySelector('#m-ue-sn').value.trim(),
          role: modalRoot.querySelector('#m-ue-role').value,
          password: modalRoot.querySelector('#m-ue-pw').value,
        };
        const { data: out } = await apiJson('/api/users.php', 'PUT', payload);
        if (!out.ok) {
          window.AlertToast.show(out.error || 'Update failed', 'error');
          return;
        }
        closeModal();
        window.AlertToast.show('User updated.', 'success');
        await refreshUsersTable();
      });
    }
    if (dl) {
      const id = Number(dl.getAttribute('data-id'));
      openModal(
        '<div class="modal"><h3>Delete user</h3><p class="muted">Removes their evaluations.</p>' +
          '<div class="modal-actions"><button type="button" class="btn" data-close>Cancel</button>' +
          '<button type="button" class="btn danger" id="m-ud-ok">Delete</button></div></div>'
      );
      modalRoot.querySelector('[data-close]').addEventListener('click', closeModal);
      modalRoot.querySelector('#m-ud-ok').addEventListener('click', async () => {
        const { data } = await apiJson('/api/users.php', 'DELETE', { id });
        if (!data.ok) {
          window.AlertToast.show(data.error || 'Delete failed', 'error');
          return;
        }
        closeModal();
        window.AlertToast.show('User deleted.', 'success');
        await refreshUsersTable();
      });
    }
  });

  async function init() {
    await loadFilterEvents();
    await Promise.all([refreshEvaluations(), refreshAnalytics(), refreshEventsTable(), refreshCriteriaTable(), refreshUsersTable()]);
    setInterval(async () => {
      const overview = document.querySelector('[data-tab-panel="overview"]');
      if (overview && overview.classList.contains('active')) {
        await Promise.all([refreshEvaluations(), refreshAnalytics()]);
      }
    }, 25000);
  }

  init().catch(() => window.AlertToast.show('Failed to load dashboard.', 'error'));
})();

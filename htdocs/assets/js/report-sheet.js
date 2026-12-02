/* Report fill table: spreadsheet keys, paste, per-cell autosave, comment side panel, release (PRD 7.5–7.6). */
(function () {
  'use strict';
  const root = document.getElementById('report-sheet');
  if (!root) return;
  const L = JSON.parse(root.dataset.lang);
  const classId = +root.dataset.class;
  const total = +root.dataset.total;
  const params = JSON.parse(root.dataset.params);
  const serverRows = JSON.parse(root.dataset.rows);
  const pendingKeys = new Set(); // "sid:key" with unsaved local edits
  const known = {}; // last server value per "sid:key", to detect edits by another tutor

  function flat(r) {
    const o = {
      student_id: r.student_id, name: r.name, avg: r.avg, attended: r.attended ?? '', comment: r.comment || '', comment_by: r.comment_by,
      certificate: !!r.certificate, status: r.status, status_label: r.status_label, complete: r.complete, updated_by: r.updated_by,
      updated_at: r.updated_at, ref: r.ref || {}, _state: '',
    };
    params.forEach((p) => { o['p' + p.id] = r.scores[p.id] ?? ''; });
    return o;
  }
  const rows = serverRows.map(flat);
  const editableKeys = params.map((p) => 'p' + p.id).concat(['attended', 'certificate']);
  rows.forEach((r) => editableKeys.forEach((k) => { known[r.student_id + ':' + k] = String(r[k]); }));

  const scoreOk = (v) => v === '' || (/^\d{1,3}$/.test(String(v)) && +v <= 100) ? null : L['report.err_score'];
  const attOk = (v) => v === '' || (/^\d{1,3}$/.test(String(v)) && +v <= total) ? null : L['report.err_attended'].replace('{max}', total);

  const columns = [
    {
      key: 'name', label: L['report.col_student'], type: 'custom', readonly: true, sticky: true, cellClass: 'namecol',
      render(td, row) {
        td.innerHTML = '<strong></strong><span class="rowmeta"></span><span class="rowmeta state"></span>';
        td.children[0].textContent = row.name;
        td.children[1].textContent = row.updated_by ? L['report.last_edit'].replace('{name}', row.updated_by).replace('{date}', row.updated_at) : '';
        td.children[2].textContent = row._state || '';
        td.children[2].style.color = row._stateErr ? 'var(--danger)' : '';
      },
    },
    ...params.map((p) => ({
      key: 'p' + p.id, label: p.name, type: 'number', validate: scoreOk, headerHint: p.description || '',
      display(td, row) {
        td.innerHTML = '<span class="val"></span><span class="ref"></span>';
        td.children[0].textContent = row['p' + p.id];
        const ref = row.ref[p.id];
        td.children[1].textContent = 'LMS: ' + (ref === undefined ? '—' : ref);
        td.children[1].title = L['report.lms_tip'];
      },
    })),
    { key: 'avg', label: L['report.col_avg'], type: 'number', readonly: true, format: (v) => (v === null || v === undefined ? '' : v) },
    { key: 'attended', label: L['report.col_attendance'], type: 'number', validate: attOk, format: (v) => (v === '' || v === null ? '' : v + ' / ' + total) },
    {
      key: 'comment', label: L['report.col_comment'], type: 'custom', cellClass: 'comment-cell',
      render(td, row) {
        td.textContent = row.comment ? (row.comment.length > 40 ? row.comment.slice(0, 40) + '…' : row.comment) : L['report.not_filled'];
        td.classList.toggle('empty-c', !row.comment);
      },
      activate: (i) => openPanel(i),
    },
    { key: 'certificate', label: L['report.col_certificate'], type: 'check' },
    {
      key: 'status_label', label: L['report.col_status'], type: 'custom', readonly: true, cellClass: 'status-cell',
      render(td, row) {
        const cls = row.status === 'released' ? 'badge-green' : (row.complete ? 'badge-lime' : 'badge-warning');
        td.innerHTML = '<span class="badge ' + cls + '"></span>';
        td.firstChild.textContent = row.status_label;
      },
    },
  ];

  const sheet = Sheet.create(document.getElementById('fill-grid'), {
    columns, rows, className: 'fill-sheet', caption: L['report.col_student'],
    onChange: (i, key, value, row, err) => {
      if (err) return; // invalid values are not saved (PRD 7.5)
      queueSave(i, key, value);
    },
    onPaste: (r) => JS.toast(L['report.pasted'].replace('{filled}', r.filled).replace('{rejected}', r.rejected)),
  });
  const all = () => sheet.allRows();

  /* ---------- autosave ---------- */
  const timers = {};
  function setState(i, text, err) {
    const r = all()[i];
    r._state = text;
    r._stateErr = !!err;
    sheet.setRow(i, {});
  }
  function queueSave(i, key, value, attempt = 0) {
    const r = all()[i];
    const k = r.student_id + ':' + key;
    pendingKeys.add(k);
    clearTimeout(timers[k]);
    timers[k] = setTimeout(async () => {
      setState(i, L['common.saving']);
      try {
        const res = await JS.api('reports/cell', { class_id: classId, student_id: r.student_id, field: key, value: key === 'certificate' ? (all()[i].certificate ? '1' : '0') : String(all()[i][key] ?? '') });
        pendingKeys.delete(k);
        applyServerRow(i, res.row, key);
        setState(i, L['common.saved']);
      } catch (e) {
        if (e.status === 422) {
          pendingKeys.delete(k);
          sheet.setCellError(i, key, e.message);
          setState(i, e.message, true);
          return;
        }
        setState(i, L['common.save_failed'], true);
        const wait = [2000, 4000, 8000][Math.min(attempt, 2)];
        setTimeout(() => queueSave(i, key, all()[i][key], attempt + 1), wait);
      }
    }, attempt ? 0 : 500);
  }

  /** Merge the server's latest row; flash cells another tutor changed since we last saw them. */
  function applyServerRow(i, serverRow, savedKey) {
    const fresh = flat(serverRow);
    const cur = all()[i];
    const patch = { avg: fresh.avg, status: fresh.status, status_label: fresh.status_label, complete: fresh.complete, updated_by: fresh.updated_by, updated_at: fresh.updated_at, comment: fresh.comment, comment_by: fresh.comment_by, ref: fresh.ref };
    const flashKeys = [];
    editableKeys.forEach((k) => {
      const kk = cur.student_id + ':' + k;
      const sv = String(fresh[k]);
      if (k !== savedKey && !pendingKeys.has(kk) && sv !== known[kk]) { patch[k] = fresh[k]; flashKeys.push(k); }
      known[kk] = sv;
    });
    sheet.setRow(i, patch);
    flashKeys.forEach((k) => {
      const el = sheet.cellEl(i, k);
      if (!el) return;
      el.classList.add('flash');
      el.title = L['report.changed_by_other'];
      setTimeout(() => el.classList.remove('flash'), 1600);
    });
  }

  /* ---------- comment panel ---------- */
  const panel = document.getElementById('comment-panel');
  const ta = document.getElementById('cp-text');
  const count = document.getElementById('cp-count');
  const errBox = document.getElementById('cp-err');
  const cpState = document.getElementById('cp-state');
  const labels = document.getElementById('summary-labels').dataset;
  let pi = -1;
  let original = '';
  let returnFocus = null;

  function updCount() {
    const n = ta.value.trim().length;
    count.textContent = n + ' / 1500';
    count.classList.toggle('over', n > 1500 || (n > 0 && n < 20));
  }
  ta.addEventListener('input', () => { updCount(); cpState.textContent = ''; });

  async function openPanel(i) {
    if (!panel.hidden && pi !== i && !(await saveComment())) return;
    returnFocus = returnFocus || document.activeElement;
    pi = i;
    const r = all()[i];
    document.getElementById('cp-name').textContent = r.name;
    ta.value = r.comment || '';
    original = ta.value;
    errBox.hidden = true;
    cpState.textContent = '';
    updCount();
    document.getElementById('cp-prev').disabled = i === 0;
    document.getElementById('cp-next').disabled = i >= all().length - 1;
    const dl = document.getElementById('cp-summary');
    const scores = params.map((p) => p.name + ': ' + (r['p' + p.id] === '' ? '—' : r['p' + p.id])).join(', ');
    const put = (items) => {
      dl.innerHTML = '';
      items.forEach(([k, v]) => { const dt = document.createElement('dt'); dt.textContent = k; const dd = document.createElement('dd'); dd.textContent = v; dl.append(dt, dd); });
    };
    const base = [[labels.attendance, r.attended === '' ? '—' : r.attended + ' / ' + total], [L['report.col_avg'], scores || '—']];
    put(base);
    panel.hidden = false;
    ta.focus();
    try {
      const res = await JS.api('reports/summary', { class_id: classId, student_id: r.student_id }, 'GET');
      const s = res.summary;
      const trend = s.trend ? L['report.trend_' + s.trend] : '—';
      if (pi === i) put(base.concat([[labels.tests, String(s.tests)], [labels.avg, s.avg ?? '—'], [labels.trend, trend], [labels.strong, s.strong || '—'], [labels.weak, s.weak || '—']]));
    } catch (e) { /* summary is optional */ }
  }

  /** Save if changed. Returns false when the text is invalid so navigation stops. */
  async function saveComment() {
    if (pi < 0) return true;
    const text = ta.value.trim();
    if (text === original.trim()) return true;
    if (text.length < 20 || text.length > 1500) {
      errBox.textContent = L['report.err_comment'];
      errBox.hidden = false;
      ta.setAttribute('aria-invalid', 'true');
      ta.focus();
      return false;
    }
    ta.removeAttribute('aria-invalid');
    errBox.hidden = true;
    cpState.textContent = L['common.saving'];
    const i = pi;
    try {
      const res = await JS.api('reports/comment', { class_id: classId, student_id: all()[i].student_id, comment: text });
      original = text;
      applyServerRow(i, res.row, 'comment');
      cpState.textContent = L['common.saved'];
      return true;
    } catch (e) {
      cpState.textContent = e.message;
      return false;
    }
  }
  function closePanel() {
    panel.hidden = true;
    pi = -1;
    if (returnFocus) { returnFocus.focus(); returnFocus = null; }
  }
  document.getElementById('cp-save').addEventListener('click', saveComment);
  document.getElementById('cp-prev').addEventListener('click', () => pi > 0 && openPanel(pi - 1));
  document.getElementById('cp-next').addEventListener('click', () => pi < all().length - 1 && openPanel(pi + 1));
  document.getElementById('cp-close').addEventListener('click', async () => { if (await saveComment()) closePanel(); });
  panel.addEventListener('keydown', async (e) => { if (e.key === 'Escape') { e.preventDefault(); if (await saveComment()) closePanel(); } });

  /* ---------- release ---------- */
  document.getElementById('btn-release').addEventListener('click', async () => {
    const drafts = all().filter((r) => r.status === 'draft');
    const ready = drafts.filter((r) => r.complete);
    const notReady = drafts.filter((r) => !r.complete);
    const p = document.getElementById('dlg-release-text');
    const ok = document.getElementById('dlg-release-ok');
    ok.hidden = ready.length === 0;
    p.textContent = ready.length === 0
      ? L['report.release_none']
      : L['report.release_text'].replace('{x}', ready.length).replace('{y}', notReady.length).replace('{names}', notReady.map((r) => r.name).join(', ') || '—');
    if (!(await JS.ask(document.getElementById('dlg-release')))) return;
    try {
      const res = await JS.api('reports/release', { class_id: classId });
      JS.toast(res.message);
      setTimeout(() => location.reload(), 800);
    } catch (e) { JS.toast(e.message, 'error'); }
  });
})();

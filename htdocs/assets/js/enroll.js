/* Classes & Enrollment: two spreadsheet tables, Check then Save in one transaction (PRD 7.1). */
(function () {
  'use strict';
  const root = document.getElementById('enroll');
  if (!root) return;
  const L = JSON.parse(root.dataset.lang);
  const summary = document.getElementById('enroll-summary');
  const warnBox = document.getElementById('enroll-warnings');
  const btnCheck = document.getElementById('btn-check');
  const btnSave = document.getElementById('btn-save');
  const saveHint = document.getElementById('save-hint');
  const filter = document.getElementById('class-filter');
  let checked = null; // last successful check result
  let nameChoices = {};

  let dirty = false; // unsaved edits in either table
  const invalidate = () => { dirty = true; checked = null; btnSave.disabled = true; saveHint.textContent = L['enroll.check_first']; };
  // Pasted class lists are easy to lose by clicking a nav link; ask before leaving.
  window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  const classes = Sheet.create(document.getElementById('sheet-classes'), {
    caption: L['enroll.col_class'],
    columns: [
      { key: 'name', label: L['enroll.col_class'], sticky: true },
      { key: 'program', label: L['enroll.col_program'] },
      { key: 'start', label: L['enroll.col_start'] },
      { key: 'end', label: L['enroll.col_end'] },
      { key: 'sessions', label: L['enroll.col_sessions'], type: 'number' },
      { key: 'tutors', label: L['enroll.col_tutors'] },
    ],
    rows: JSON.parse(root.dataset.classes),
    addRows: true, deleteRows: true, deleteLabel: L['enroll.delete_row'], showErrors: true, errorHeader: L['enroll.problem'],
    onChange: () => { invalidate(); refreshFilter(); },
    onDelete: () => { invalidate(); },
  });
  const students = Sheet.create(document.getElementById('sheet-students'), {
    caption: L['enroll.col_name'],
    columns: [
      { key: 'name', label: L['enroll.col_name'], sticky: true },
      { key: 'username', label: L['enroll.col_username'] },
      { key: 'class', label: L['enroll.col_class'] },
    ],
    rows: JSON.parse(root.dataset.students),
    addRows: true, deleteRows: true, deleteLabel: L['enroll.delete_row'], showErrors: true, errorHeader: L['enroll.problem'],
    onChange: invalidate,
    onDelete: () => { invalidate(); },
  });

  function refreshFilter() {
    const cur = filter.value;
    const names = [...new Set(classes.getRows().map((r) => r.name).concat(students.getRows().map((r) => r.class)).filter(Boolean))].sort();
    filter.innerHTML = '';
    const all = new Option(L['enroll.all_classes'], '');
    filter.add(all);
    names.forEach((n) => filter.add(new Option(n, n)));
    filter.value = names.includes(cur) ? cur : '';
  }
  filter.addEventListener('change', () => {
    const v = filter.value.toLowerCase();
    students.filter((r) => !v || String(r.class).toLowerCase() === v);
  });
  refreshFilter();

  root.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
    const sheet = b.dataset.copy === 'classes' ? classes : students;
    try { await navigator.clipboard.writeText(sheet.toTsv()); JS.toast(L['enroll.copied']); } catch (e) { /* clipboard blocked */ }
  }));

  function payload(extra) {
    const c = classes.indexed();
    const s = students.indexed();
    const strip = ({ _hidden, ...r }) => r;
    return { c, s, body: Object.assign({ classes: c.map((x) => strip(x.row)), students: s.map((x) => strip(x.row)) }, extra || {}) };
  }

  function mapErrors(list, errs) {
    const out = {};
    Object.entries(errs || {}).forEach(([k, msg]) => { if (list[+k]) out[list[+k].i] = msg; });
    return out;
  }

  function renderWarnings(res) {
    warnBox.innerHTML = '';
    nameChoices = {};
    if (res.blocked && res.blocked.length) {
      const div = document.createElement('div');
      div.className = 'alert alert-error';
      div.textContent = L['enroll.blocked'] + ' ' + res.blocked.map((b) => b.name + ' (' + b.class + ')').join(', ');
      warnBox.appendChild(div);
    }
    (res.nameWarnings || []).forEach((w, idx) => {
      nameChoices[w.username] = false;
      const div = document.createElement('div');
      div.className = 'alert alert-warning';
      div.setAttribute('role', 'group');
      const txt = L['enroll.name_warning'].replace('{username}', w.username).replace('{old}', w.old).replace('{new}', w.new);
      div.innerHTML = '<div style="flex:1"><p style="margin:0 0 8px"></p><div class="btn-row"></div></div>';
      div.querySelector('p').textContent = txt;
      const row = div.querySelector('.btn-row');
      [['1', L['enroll.name_use_new']], ['0', L['enroll.name_keep']]].forEach(([v, label]) => {
        const lab = document.createElement('label');
        lab.className = 'check';
        lab.innerHTML = '<input type="radio" name="nw-' + idx + '" value="' + v + '"' + (v === '0' ? ' checked' : '') + '> <span></span>';
        lab.querySelector('span').textContent = label;
        lab.querySelector('input').addEventListener('change', () => { nameChoices[w.username] = v === '1'; });
        row.appendChild(lab);
      });
      warnBox.appendChild(div);
    });
  }

  btnCheck.addEventListener('click', async () => {
    const p = payload();
    summary.textContent = L['enroll.checking'];
    btnCheck.disabled = true;
    try {
      const res = await JS.api('classes/check', p.body);
      classes.setRowErrors(mapErrors(p.c, res.errors.classes));
      students.setRowErrors(mapErrors(p.s, res.errors.students));
      summary.textContent = res.summary;
      renderWarnings(res);
      const ok = res.problems === 0 && !(res.blocked && res.blocked.length);
      checked = ok ? res : null;
      btnSave.disabled = !ok;
      saveHint.textContent = ok ? '' : L['enroll.fix_rows'];
      summary.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } catch (e) {
      summary.textContent = '';
      JS.toast(e.message, 'error');
    } finally {
      btnCheck.disabled = false;
    }
  });

  btnSave.addEventListener('click', async () => {
    if (!checked) return;
    let confirmRemovals = false;
    if (checked.removals.length) {
      const ul = document.getElementById('remove-list');
      ul.innerHTML = '';
      checked.removals.forEach((r) => { const li = document.createElement('li'); li.textContent = r.name + ' — ' + r.class; ul.appendChild(li); });
      if (!(await JS.ask(document.getElementById('dlg-remove')))) return;
      confirmRemovals = true;
    }
    const updateNames = Object.keys(nameChoices).filter((u) => nameChoices[u]);
    const p = payload({ confirm_removals: confirmRemovals, update_names: updateNames });
    btnSave.disabled = true;
    saveHint.textContent = L['common.saving'];
    try {
      const res = await JS.api('classes/save', p.body);
      dirty = false;
      JS.toast(res.message);
      summary.textContent = res.message;
      warnBox.innerHTML = '';
      saveHint.textContent = '';
      checked = null;
      const box = document.getElementById('enroll-created');
      box.innerHTML = '';
      if (res.created.length) {
        const frag = document.getElementById('tpl-created').content.cloneNode(true);
        const tbody = frag.querySelector('tbody');
        res.created.forEach((c) => {
          const tr = tbody.insertRow();
          tr.insertCell().textContent = c.name;
          tr.insertCell().textContent = c.username;
          const td = tr.insertCell();
          const span = document.createElement('span');
          span.className = 'pw-box';
          span.textContent = c.password;
          td.appendChild(span);
        });
        box.appendChild(frag);
        box.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    } catch (e) {
      JS.toast(e.message, 'error');
      saveHint.textContent = e.message;
      btnSave.disabled = false;
    }
  });
})();

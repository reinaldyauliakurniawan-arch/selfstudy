/*
 * Spreadsheet grid used by Classes & Enrollment and the report fill table.
 * Sheet.create(container, {
 *   columns: [{ key, label, type: 'text'|'number'|'check'|'custom', readonly, paste (default true for editable),
 *               validate(v,row) -> error|null, render(td,row,i) for custom, activate(i) for custom Enter/click, sticky }],
 *   rows: [...objects], addRows: bool, deleteRows: bool, rowLabel(i,row) -> string,
 *   onChange(i, key, value, row), onPaste({filled, rejected}), onDelete(i,row), extraCell(tr,row,i)
 * })
 * Keyboard: arrows move, Enter edits / commits and moves down, Tab moves right, Esc cancels, Delete clears.
 */
(function () {
  'use strict';

  function create(container, opts) {
    const cols = opts.columns;
    let rows = opts.rows.map((r) => ({ ...r }));
    let cur = { r: 0, c: firstEditable() };
    let editing = null;
    const errors = new Map(); // rowIndex -> message
    const cellErr = new Map(); // "r:key" -> message

    const wrap = document.createElement('div');
    wrap.className = 'sheet-wrap';
    const table = document.createElement('table');
    table.className = 'sheet ' + (opts.className || '');
    if (opts.caption) {
      const cap = document.createElement('caption');
      cap.className = 'visually-hidden';
      cap.textContent = opts.caption;
      table.appendChild(cap);
    }
    const thead = table.createTHead();
    const tbody = table.createTBody();
    wrap.appendChild(table);
    container.innerHTML = '';
    container.appendChild(wrap);

    function firstEditable() { const i = cols.findIndex((c) => !c.readonly); return i < 0 ? 0 : i; }
    function blankRow() { const o = {}; cols.forEach((c) => { o[c.key] = c.type === 'check' ? false : ''; }); return o; }
    function isBlank(row) { return cols.every((c) => c.readonly || c.type === 'custom' || row[c.key] === '' || row[c.key] === false || row[c.key] == null); }
    function ensureTrailingBlank() {
      if (opts.addRows && (rows.length === 0 || !isBlank(rows[rows.length - 1]))) rows.push(blankRow());
    }

    function renderHead() {
      thead.innerHTML = '';
      const tr = thead.insertRow();
      const th0 = document.createElement('th');
      th0.innerHTML = '<span class="visually-hidden">#</span>';
      tr.appendChild(th0);
      cols.forEach((c) => {
        const th = document.createElement('th');
        th.scope = 'col';
        th.textContent = c.label;
        if (c.sticky) th.classList.add('sticky-col');
        if (c.headerHint) th.title = c.headerHint;
        tr.appendChild(th);
      });
      if (opts.showErrors) { const th = document.createElement('th'); th.textContent = opts.errorHeader || 'Problem'; tr.appendChild(th); }
    }

    function cellText(c, v) {
      if (c.format) return c.format(v);
      return v == null ? '' : String(v);
    }

    function renderBody() {
      ensureTrailingBlank();
      tbody.innerHTML = '';
      rows.forEach((row, i) => {
        const tr = tbody.insertRow();
        tr.dataset.i = i;
        if (row._hidden) tr.hidden = true;
        if (errors.has(i)) tr.classList.add('row-error');
        const num = tr.insertCell();
        num.className = 'rownum';
        if (opts.deleteRows && !(opts.addRows && i === rows.length - 1 && isBlank(row))) {
          const del = document.createElement('button');
          del.type = 'button';
          del.className = 'btn btn-ghost btn-sm btn-icon';
          del.setAttribute('aria-label', (opts.deleteLabel || 'Delete row') + ' ' + (i + 1));
          del.innerHTML = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>';
          del.addEventListener('click', () => removeRow(i));
          num.appendChild(del);
        } else {
          num.textContent = i + 1;
        }
        cols.forEach((c, ci) => {
          const td = tr.insertCell();
          td.className = 'cell' + (c.type === 'number' ? ' num' : '') + (c.readonly ? ' readonly' : '') + (c.sticky ? ' sticky-col' : '') + (c.cellClass ? ' ' + c.cellClass : '');
          td.dataset.c = ci;
          td.tabIndex = -1;
          const ek = i + ':' + c.key;
          if (cellErr.has(ek)) { td.classList.add('invalid'); td.title = cellErr.get(ek); td.setAttribute('aria-invalid', 'true'); }
          if (c.type === 'custom') c.render(td, row, i);
          else if (c.type === 'check') {
            td.classList.add('check-cell');
            td.setAttribute('role', 'checkbox');
            td.setAttribute('aria-checked', String(!!row[c.key]));
            td.setAttribute('aria-label', c.label);
            td.innerHTML = row[c.key] ? '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>' : '';
          } else if (c.display) c.display(td, row, i);
          else td.textContent = cellText(c, row[c.key]);
        });
        if (opts.showErrors) { const td = tr.insertCell(); td.className = 'err-msg'; td.textContent = errors.get(i) || ''; }
        if (opts.extraCell) opts.extraCell(tr, row, i);
      });
      focusCell(false);
    }

    function td(r, c) { const tr = tbody.rows[r]; return tr ? tr.cells[c + 1] : null; }

    function focusCell(doFocus = true) {
      tbody.querySelectorAll('td.cell[tabindex="0"]').forEach((el) => { el.tabIndex = -1; });
      cur.r = Math.max(0, Math.min(cur.r, rows.length - 1));
      cur.c = Math.max(0, Math.min(cur.c, cols.length - 1));
      const el = td(cur.r, cur.c);
      if (el) { el.tabIndex = 0; if (doFocus) el.focus(); }
    }

    function move(dr, dc) {
      let r = cur.r + dr;
      while (r >= 0 && r < rows.length && rows[r]._hidden) r += dr || 1;
      if (r < 0 || r >= rows.length) r = cur.r;
      cur = { r, c: Math.max(0, Math.min(cur.c + dc, cols.length - 1)) };
      focusCell();
    }

    function setValue(i, key, value, silent) {
      const c = cols.find((x) => x.key === key);
      rows[i][key] = value;
      const ek = i + ':' + key;
      const err = c.validate ? c.validate(value, rows[i]) : null;
      if (err) cellErr.set(ek, err); else cellErr.delete(ek);
      const wasLast = opts.addRows && i === rows.length - 1;
      if (!silent && opts.onChange) opts.onChange(i, key, value, rows[i], err);
      if (wasLast && !isBlank(rows[i])) { renderBody(); return; }
      redrawCell(i, cols.indexOf(c));
    }

    function redrawCell(i, ci) {
      const el = td(i, ci);
      if (!el) return;
      const c = cols[ci];
      const row = rows[i];
      const ek = i + ':' + c.key;
      el.classList.toggle('invalid', cellErr.has(ek));
      if (cellErr.has(ek)) { el.title = cellErr.get(ek); el.setAttribute('aria-invalid', 'true'); } else { el.removeAttribute('title'); el.removeAttribute('aria-invalid'); }
      if (c.type === 'custom') { el.innerHTML = ''; c.render(el, row, i); }
      else if (c.type === 'check') {
        el.setAttribute('aria-checked', String(!!row[c.key]));
        el.innerHTML = row[c.key] ? '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>' : '';
      } else if (c.display) { el.innerHTML = ""; c.display(el, row, i); }
      else el.textContent = cellText(c, row[c.key]);
    }

    function startEdit(initial) {
      const c = cols[cur.c];
      if (c.readonly) return;
      if (c.type === 'custom') { if (c.activate) c.activate(cur.r); return; }
      if (c.type === 'check') { setValue(cur.r, c.key, !rows[cur.r][c.key]); focusCell(); return; }
      const el = td(cur.r, cur.c);
      const input = document.createElement('input');
      input.type = 'text';
      input.className = 'cell-edit';
      input.setAttribute('aria-label', c.label + ', row ' + (cur.r + 1));
      if (c.type === 'number') input.inputMode = 'numeric';
      input.value = initial !== undefined ? initial : (rows[cur.r][c.key] ?? '');
      el.appendChild(input);
      editing = { input, r: cur.r, c: cur.c, original: rows[cur.r][c.key] };
      input.focus();
      if (initial === undefined) input.select();
    }

    function commit() {
      if (!editing) return;
      const { input, r, c } = editing;
      const col = cols[c];
      let v = input.value.trim();
      editing = null;
      input.remove();
      if (String(rows[r][col.key] ?? '') !== v) setValue(r, col.key, v);
    }
    function cancel() { if (!editing) return; editing.input.remove(); editing = null; focusCell(); }

    function removeRow(i) {
      const row = rows[i];
      if (opts.onDelete && opts.onDelete(i, row) === false) return;
      rows.splice(i, 1);
      shiftErrors(i);
      renderBody();
      cur.r = Math.min(i, rows.length - 1);
      focusCell();
    }
    function shiftErrors(i) {
      const ne = new Map();
      errors.forEach((m, k) => { if (k < i) ne.set(k, m); else if (k > i) ne.set(k - 1, m); });
      errors.clear(); ne.forEach((m, k) => errors.set(k, m));
      const nc = new Map();
      cellErr.forEach((m, k) => { const [r, key] = k.split(':'); const ri = +r; if (ri < i) nc.set(k, m); else if (ri > i) nc.set((ri - 1) + ':' + key, m); });
      cellErr.clear(); nc.forEach((m, k) => cellErr.set(k, m));
    }

    tbody.addEventListener('keydown', (e) => {
      if (editing) {
        if (e.key === 'Enter') { e.preventDefault(); commit(); move(1, 0); }
        else if (e.key === 'Tab') { e.preventDefault(); commit(); move(0, e.shiftKey ? -1 : 1); }
        else if (e.key === 'Escape') { e.preventDefault(); cancel(); }
        return;
      }
      if (!e.target.classList.contains('cell')) return;
      const k = e.key;
      if (k === 'ArrowDown') { e.preventDefault(); move(1, 0); }
      else if (k === 'ArrowUp') { e.preventDefault(); move(-1, 0); }
      else if (k === 'ArrowRight') { e.preventDefault(); move(0, 1); }
      else if (k === 'ArrowLeft') { e.preventDefault(); move(0, -1); }
      else if (k === 'Tab') {
        const atEdge = e.shiftKey ? cur.c === 0 : cur.c === cols.length - 1;
        if (!atEdge) { e.preventDefault(); move(0, e.shiftKey ? -1 : 1); }
      } else if (k === 'Enter' || k === 'F2') { e.preventDefault(); startEdit(); }
      else if (k === ' ' && ['check', 'custom'].includes(cols[cur.c].type)) { e.preventDefault(); startEdit(); }
      else if ((k === 'Delete' || k === 'Backspace') && !cols[cur.c].readonly && !['custom', 'check'].includes(cols[cur.c].type)) { e.preventDefault(); setValue(cur.r, cols[cur.c].key, ''); }
      else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey && !cols[cur.c].readonly && !['custom', 'check'].includes(cols[cur.c].type)) { e.preventDefault(); startEdit(k); }
      else if ((e.ctrlKey || e.metaKey) && k.toLowerCase() === 'c') {
        const v = rows[cur.r][cols[cur.c].key];
        if (navigator.clipboard) navigator.clipboard.writeText(v == null ? '' : String(v)).catch(() => {});
      }
    });
    tbody.addEventListener('focusin', (e) => {
      const cell = e.target.closest('td.cell');
      if (!cell) return;
      const r = +cell.parentElement.dataset.i;
      const c = +cell.dataset.c;
      if (editing && (editing.r !== r || editing.c !== c)) commit();
      cur = { r, c };
      tbody.querySelectorAll('td.cell[tabindex="0"]').forEach((el) => { if (el !== cell) el.tabIndex = -1; });
      cell.tabIndex = 0;
    });
    tbody.addEventListener('focusout', (e) => {
      if (editing && e.target === editing.input) setTimeout(() => { if (editing && document.activeElement !== editing.input) commit(); }, 0);
    });
    tbody.addEventListener('dblclick', (e) => { if (e.target.closest('td.cell')) startEdit(); });
    tbody.addEventListener('click', (e) => {
      const cell = e.target.closest('td.cell');
      if (!cell || editing) return;
      const c = cols[+cell.dataset.c];
      if (c.type === 'check' || (c.type === 'custom' && c.activate && !e.target.closest('button,a'))) { cell.focus(); startEdit(); }
    });

    // Paste TSV from Excel / Google Sheets starting at the active cell.
    table.addEventListener('paste', (e) => {
      const text = (e.clipboardData || window.clipboardData).getData('text');
      if (!text) return;
      if (editing && !/[\t\n]/.test(text.trim())) return; // plain paste inside an input
      e.preventDefault();
      if (editing) cancel();
      const lines = text.replace(/\r/g, '').replace(/\n+$/, '').split('\n').map((l) => l.split('\t'));
      let filled = 0;
      let rejected = 0;
      const changed = [];
      lines.forEach((vals, dr) => {
        let r = cur.r + dr;
        if (r >= rows.length) {
          if (!opts.addRows) return;
          while (rows.length <= r) rows.push(blankRow());
        }
        vals.forEach((raw, dc) => {
          const ci = cur.c + dc;
          if (ci >= cols.length) return; // extra columns ignored
          const c = cols[ci];
          if (c.readonly || c.type === 'custom' || c.paste === false) return;
          let v = raw.trim();
          if (c.type === 'check') v = /^(1|y|yes|true|x|✓)$/i.test(v);
          const err = c.validate ? c.validate(v, rows[r]) : null;
          rows[r][c.key] = v;
          if (err) { cellErr.set(r + ':' + c.key, err); rejected++; } else { cellErr.delete(r + ':' + c.key); filled++; }
          changed.push([r, c.key, v, err]);
        });
      });
      renderBody();
      if (opts.onChange) changed.forEach(([r, k, v, err]) => opts.onChange(r, k, v, rows[r], err, true));
      if (opts.onPaste) opts.onPaste({ filled, rejected });
      focusCell();
    });

    renderHead();
    renderBody();

    return {
      el: table,
      getRows: () => rows.filter((r) => !isBlank(r)),
      /** Non-blank rows with their sheet index, so server errors can be mapped back. */
      indexed: () => rows.map((row, i) => ({ i, row })).filter((x) => !isBlank(x.row)),
      allRows: () => rows,
      setRows(newRows) { rows = newRows.map((r) => ({ ...r })); errors.clear(); cellErr.clear(); renderBody(); },
      setRowErrors(map) { errors.clear(); Object.entries(map).forEach(([k, v]) => errors.set(+k, v)); renderBody(); },
      setRow(i, patch) { Object.assign(rows[i], patch); [...cols.keys()].forEach((ci) => redrawCell(i, ci)); },
      setCellError(i, key, msg) { if (msg) cellErr.set(i + ':' + key, msg); else cellErr.delete(i + ':' + key); redrawCell(i, cols.findIndex((c) => c.key === key)); },
      cellEl: (i, key) => td(i, cols.findIndex((c) => c.key === key)),
      filter(fn) { rows.forEach((r) => { r._hidden = !isBlank(r) && !fn(r); }); renderBody(); },
      redraw: renderBody,
      toTsv() { return [cols.map((c) => c.label)].concat(this.getRows().map((r) => cols.map((c) => cellText(c, r[c.key])))).map((l) => l.join('\t')).join('\n'); },
    };
  }

  window.Sheet = { create };
})();

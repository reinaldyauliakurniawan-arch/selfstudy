/* Shared helpers: AJAX with CSRF, toast, dialogs, nav toggle, char counters. */
(function () {
  'use strict';
  const csrf = document.body.dataset.csrf;

  /** POST JSON to ?r=route. Resolves with parsed JSON; rejects with Error(message) on failure. */
  async function api(route, data, method = 'POST') {
    const opts = { method, headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf } };
    if (method === 'POST') {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(data || {});
    }
    let res;
    try {
      res = await fetch('index.php?r=' + route + (method === 'GET' && data ? '&' + new URLSearchParams(data) : ''), opts);
    } catch (e) {
      const err = new Error('network');
      err.network = true;
      throw err;
    }
    let json = null;
    try { json = await res.json(); } catch (e) { /* non-JSON response */ }
    if (!res.ok || !json || json.ok === false) {
      const err = new Error((json && json.error) || 'Something went wrong. Please try again.');
      err.status = res.status;
      err.data = json;
      throw err;
    }
    return json;
  }

  function toast(msg, type) {
    const box = document.getElementById('toasts');
    if (!box) return;
    const el = document.createElement('div');
    el.className = 'toast' + (type === 'error' ? ' toast-error' : '');
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(() => el.remove(), type === 'error' ? 6000 : 3500);
  }

  function debounce(fn, ms) {
    let t;
    return function (...args) { clearTimeout(t); t = setTimeout(() => fn.apply(this, args), ms); };
  }

  /** Open a <dialog>; resolves true when a [value=ok] button closes it. */
  function ask(dialog) {
    return new Promise((resolve) => {
      dialog.returnValue = '';
      dialog.showModal();
      dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
    });
  }

  function storage(key, value) {
    try {
      if (value === undefined) return JSON.parse(localStorage.getItem(key) || 'null');
      if (value === null) localStorage.removeItem(key);
      else localStorage.setItem(key, JSON.stringify(value));
    } catch (e) { /* storage blocked: ignore */ }
    return null;
  }

  window.JS = { api, toast, debounce, ask, storage, csrf };

  // Mobile nav toggle
  const toggle = document.querySelector('.nav-toggle');
  const nav = document.getElementById('main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  // Close profile <details> on outside click / Esc
  document.addEventListener('click', (e) => {
    document.querySelectorAll('details.profile[open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('details.profile[open]').forEach((d) => { d.open = false; d.querySelector('summary').focus(); });
  });

  // Character counters: <textarea data-count="1500" data-min="20">
  document.querySelectorAll('[data-count]').forEach((el) => {
    const out = document.createElement('div');
    out.className = 'counter';
    out.setAttribute('aria-live', 'polite');
    el.insertAdjacentElement('afterend', out);
    const max = +el.dataset.count;
    const min = +(el.dataset.min || 0);
    const upd = () => {
      const n = el.value.length;
      out.textContent = n + ' / ' + max;
      out.classList.toggle('over', n > max || (n > 0 && n < min));
    };
    el.addEventListener('input', upd);
    upd();
  });

  // Forms with data-confirm open the named dialog before submitting.
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      if (form.dataset.confirmed) return;
      e.preventDefault();
      const dlg = document.getElementById(form.dataset.confirm);
      if (await ask(dlg)) { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); }
    });
  });

  // [data-open=dialogId] opens a dialog; [data-close] inside a dialog closes it.
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open]');
    if (opener) { const d = document.getElementById(opener.dataset.open); if (d) d.showModal(); }
    const closer = e.target.closest('dialog [data-close]');
    if (closer) closer.closest('dialog').close();
  });
  document.querySelectorAll('dialog[data-autoopen]').forEach((d) => d.showModal());

  /** Build CSV text from rows of cells (RFC 4180 quoting). */
  function toCsv(rows) {
    return rows.map((r) => r.map((c) => {
      const s = String(c ?? '');
      return /[",\n\r]/.test(s) ? '"' + s.replace(/"/g, '""') + '"' : s;
    }).join(',')).join('\r\n');
  }
  function downloadCsv(name, rows) {
    const blob = new Blob(['﻿' + toCsv(rows)], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    document.body.appendChild(a);
    a.click();
    setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 0);
  }
  window.JS.downloadCsv = downloadCsv;
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-csv-table]');
    if (!btn) return;
    const table = document.getElementById(btn.dataset.csvTable);
    const rows = [...table.rows].map((tr) => [...tr.cells].map((td) => td.textContent.trim()));
    downloadCsv(btn.dataset.csvName || 'export.csv', rows);
  });

  // Print buttons: toast hint, then print dialog (PRD 7.7).
  document.querySelectorAll('[data-print]').forEach((btn) => {
    btn.addEventListener('click', () => {
      toast(btn.dataset.print);
      setTimeout(() => window.print(), 400);
    });
  });

  // After a server-side validation error, take the user to the first invalid field.
  const firstInvalid = document.querySelector('[aria-invalid="true"]');
  if (firstInvalid) firstInvalid.focus();
})();

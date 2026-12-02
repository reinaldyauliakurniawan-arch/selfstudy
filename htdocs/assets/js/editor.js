/* Question and passage editor: type switch, option rows, live preview (rendered by the server), Drive player preview. */
(function () {
  'use strict';
  const form = document.querySelector('[data-preview-form]');
  if (!form) return;
  const L = document.getElementById('tpl-lang');
  const letters = ['A', 'B', 'C', 'D', 'E'];

  // Type switch
  function syncType() {
    const checked = form.querySelector('input[name=type]:checked');
    if (!checked) return;
    document.querySelectorAll('[data-for-type]').forEach((el) => { el.hidden = el.dataset.forType !== checked.value; });
  }
  form.querySelectorAll('input[name=type]').forEach((r) => r.addEventListener('change', syncType));
  syncType();

  // Multiple-choice options (2–5)
  const optList = document.getElementById('opt-list');
  const addOpt = document.getElementById('add-opt');
  function relabel() {
    if (!optList) return;
    const rows = [...optList.children];
    rows.forEach((row, i) => {
      const L1 = letters[i];
      row.querySelector('input[type=radio]').value = i;
      row.querySelector('input[type=radio]').setAttribute('aria-label', L.dataset.correct.replace('{L}', L1));
      row.querySelector('.letter').textContent = L1;
      row.querySelector('input[type=text]').setAttribute('aria-label', L.dataset.option.replace('{L}', L1));
      row.querySelector('[data-remove-opt]').setAttribute('aria-label', L.dataset.remove.replace('{L}', L1));
      row.querySelector('[data-remove-opt]').disabled = rows.length <= 2;
    });
    addOpt.disabled = rows.length >= 5;
    renderOptions();
  }
  if (optList) {
    addOpt.addEventListener('click', () => {
      if (optList.children.length >= 5) return;
      const row = optList.children[0].cloneNode(true);
      row.querySelector('input[type=text]').value = '';
      row.querySelector('input[type=radio]').checked = false;
      optList.appendChild(row);
      relabel();
      row.querySelector('input[type=text]').focus();
    });
    optList.addEventListener('click', (e) => {
      const b = e.target.closest('[data-remove-opt]');
      if (!b || optList.children.length <= 2) return;
      b.closest('.option-row').remove();
      relabel();
      addOpt.focus();
    });
    optList.addEventListener('input', renderOptions);
    optList.addEventListener('change', renderOptions);
    relabel();
  }

  // Accepted answers (1–10)
  const accList = document.getElementById('acc-list');
  const addAcc = document.getElementById('add-acc');
  function syncAcc() {
    const rows = [...accList.children];
    rows.forEach((row, i) => {
      row.querySelector('input').setAttribute('aria-label', L.dataset.accepted.replace('{N}', i + 1));
      row.querySelector('[data-remove-acc]').disabled = rows.length <= 1;
    });
    addAcc.disabled = rows.length >= 10;
  }
  if (accList) {
    addAcc.addEventListener('click', () => {
      if (accList.children.length >= 10) return;
      const row = accList.children[0].cloneNode(true);
      row.querySelector('input').value = '';
      accList.appendChild(row);
      syncAcc();
      row.querySelector('input').focus();
    });
    accList.addEventListener('click', (e) => {
      const b = e.target.closest('[data-remove-acc]');
      if (!b || accList.children.length <= 1) return;
      b.closest('.option-row').remove();
      syncAcc();
      addAcc.focus();
    });
    syncAcc();
  }

  function renderOptions() {
    const box = document.getElementById('pv-options');
    if (!box || !optList) return;
    box.innerHTML = '';
    [...optList.children].forEach((row, i) => {
      const text = row.querySelector('input[type=text]').value;
      const div = document.createElement('div');
      div.className = 'opt';
      if (row.querySelector('input[type=radio]').checked) div.style.borderColor = 'var(--green-700)';
      div.innerHTML = '<span></span><span class="letter"></span><span></span>';
      div.children[1].textContent = letters[i];
      div.children[2].textContent = text;
      box.appendChild(div);
    });
  }

  // Server-rendered preview for 6.2 formatting
  form.querySelectorAll('textarea[data-preview]').forEach((ta) => {
    const target = document.getElementById('pv-' + ta.dataset.preview);
    if (!target) return;
    const lines = ta.dataset.lines === '1';
    ta.addEventListener('input', JS.debounce(async () => {
      try {
        const res = await JS.api('questions/preview', { text: ta.value, lines });
        target.innerHTML = res.html;
      } catch (e) { /* preview is best effort */ }
    }, 300));
  });

  // Google Drive link → player preview (server validates again on save)
  const drive = form.querySelector('[data-drive]');
  if (drive) {
    const box = document.getElementById('pv-drive');
    const err = document.getElementById('drive-err');
    const re = [
      /^https:\/\/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]{20,})(?:\/(?:view|preview)?)?(?:[?#].*)?$/,
      /^https:\/\/drive\.google\.com\/open\?(?:.*&)?id=([A-Za-z0-9_-]{20,})(?:&.*)?$/,
      /^https:\/\/drive\.google\.com\/uc\?(?:.*&)?id=([A-Za-z0-9_-]{20,})(?:&.*)?$/,
    ];
    const upd = () => {
      const v = drive.value.trim();
      let id = null;
      re.some((r) => { const m = v.match(r); if (m) id = m[1]; return !!m; });
      box.innerHTML = '';
      err.hidden = !v || !!id;
      drive.setAttribute('aria-invalid', String(!!v && !id));
      if (id) {
        const f = document.createElement('iframe');
        f.className = 'drive-player';
        f.src = 'https://drive.google.com/file/d/' + id + '/preview';
        f.title = drive.dataset.title;
        f.allow = 'autoplay';
        box.appendChild(f);
      }
    };
    drive.addEventListener('change', upd);
    drive.addEventListener('input', JS.debounce(upd, 400));
    upd();
  }
})();

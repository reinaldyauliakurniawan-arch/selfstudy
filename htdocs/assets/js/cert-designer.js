/* Certificate designer: select, drag or arrow-key fields, edit properties, save as JSON (PRD 7.4). */
(function () {
  'use strict';
  const root = document.getElementById('cert-editor');
  if (!root) return;
  const W = 1123;
  const H = 794;
  const L = JSON.parse(root.dataset.lang);
  const fixed = JSON.parse(root.dataset.fixed);
  const defaults = JSON.parse(root.dataset.defaults);
  let fields = JSON.parse(root.dataset.fields);
  const cert = root.querySelector('.cert');
  const status = document.getElementById('cf-status');
  const $ = (id) => document.getElementById(id);
  let sel = $('cf-field').value;
  let dirty = false;

  const tx = { left: '0', center: '-50%', right: '-100%' };
  function apply(key) {
    const f = fields[key];
    const el = cert.querySelector('[data-field="' + key + '"]');
    if (!el) return;
    el.style.left = f.x + '%';
    el.style.top = f.y + '%';
    el.style.transform = 'translate(' + tx[f.align] + ',-50%)';
    el.style.fontWeight = f.weight;
    el.style.color = 'var(--' + f.color + ')';
    el.style.textAlign = f.align;
    el.style.maxWidth = f.max_width + '%';
    if (f.wrap) el.style.width = f.max_width + '%';
    el.dataset.size = f.size;
    el.classList.toggle('hidden-field', !f.visible);
    if (fixed.includes(key) && key !== 'label_left') el.textContent = f.text;
    if (key === 'label_left') el.textContent = f.text === 'Tutor' ? 'Tutors' : f.text; // sample has two tutors
    if (key === 'logo') { const img = el.querySelector('img'); if (img) img.style.height = f.size + 'px'; }
    window.CertFit(cert);
  }
  function markDirty() { dirty = true; status.textContent = L['cert.unsaved']; }

  function select(key, focus) {
    sel = key;
    $('cf-field').value = key;
    cert.querySelectorAll('.f').forEach((el) => el.classList.toggle('sel', el.dataset.field === key));
    const f = fields[key];
    $('cf-visible').checked = !!f.visible;
    $('cf-text-wrap').hidden = !fixed.includes(key);
    $('cf-text').value = f.text || '';
    $('cf-x').value = f.x;
    $('cf-y').value = f.y;
    $('cf-size').value = f.size;
    $('cf-weight').value = f.weight;
    $('cf-color').value = f.color;
    $('cf-align').value = f.align;
    $('cf-mw').value = f.max_width;
    if (focus) cert.querySelector('[data-field="' + key + '"]').focus();
  }

  const bind = (id, prop, conv) => $(id).addEventListener('input', () => {
    const v = id === 'cf-visible' ? ($(id).checked ? 1 : 0) : conv($(id).value);
    if (conv === Number && Number.isNaN(v)) return;
    fields[sel][prop] = v;
    apply(sel);
    markDirty();
  });
  bind('cf-visible', 'visible', Number);
  $('cf-visible').addEventListener('change', () => $('cf-visible').dispatchEvent(new Event('input')));
  bind('cf-text', 'text', String);
  bind('cf-x', 'x', Number);
  bind('cf-y', 'y', Number);
  bind('cf-size', 'size', Number);
  bind('cf-weight', 'weight', Number);
  bind('cf-color', 'color', String);
  bind('cf-align', 'align', String);
  bind('cf-mw', 'max_width', Number);
  ['cf-weight', 'cf-color', 'cf-align'].forEach((id) => $(id).addEventListener('change', () => $(id).dispatchEvent(new Event('input'))));
  $('cf-field').addEventListener('change', () => select($('cf-field').value, false));

  const round = (n) => Math.round(n * 100) / 100;
  function nudge(key, dxPx, dyPx) {
    const f = fields[key];
    f.x = round(Math.min(100, Math.max(0, f.x + dxPx / W * 100)));
    f.y = round(Math.min(100, Math.max(0, f.y + dyPx / H * 100)));
    apply(key);
    $('cf-x').value = f.x;
    $('cf-y').value = f.y;
    markDirty();
  }

  cert.querySelectorAll('.f').forEach((el) => {
    const key = el.dataset.field;
    el.addEventListener('focus', () => select(key, false));
    el.addEventListener('keydown', (e) => {
      const step = e.shiftKey ? 10 : 1;
      const map = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
      if (map[e.key]) { e.preventDefault(); nudge(key, ...map[e.key]); }
    });
    el.addEventListener('pointerdown', (e) => {
      e.preventDefault();
      el.focus();
      select(key, false);
      const scale = cert.getBoundingClientRect().width / W;
      let lastX = e.clientX;
      let lastY = e.clientY;
      el.setPointerCapture(e.pointerId);
      const move = (ev) => {
        nudge(key, (ev.clientX - lastX) / scale, (ev.clientY - lastY) / scale);
        lastX = ev.clientX;
        lastY = ev.clientY;
      };
      const up = () => { el.removeEventListener('pointermove', move); el.removeEventListener('pointerup', up); };
      el.addEventListener('pointermove', move);
      el.addEventListener('pointerup', up);
    });
  });

  async function save() {
    try {
      const res = await JS.api('settings/certificate_fields', { fields });
      dirty = false;
      status.textContent = res.message;
      JS.toast(res.message);
    } catch (e) {
      status.textContent = e.message;
      JS.toast(e.message, 'error');
    }
  }
  $('cf-save').addEventListener('click', save);
  $('cf-reset').addEventListener('click', () => {
    fields = JSON.parse(JSON.stringify(defaults));
    Object.keys(fields).forEach(apply);
    select(sel, false);
    markDirty();
  });
  window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  Object.keys(fields).forEach(apply);
  select(sel, false);
  window.CertScale();
})();

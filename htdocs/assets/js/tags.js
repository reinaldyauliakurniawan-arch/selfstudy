/* Skill tag input with autocomplete. Markup: .tag-input[data-tags][data-create][data-max] > input[type=hidden] + input[type=text] */
(function () {
  'use strict';
  document.querySelectorAll('[data-tags]').forEach((box) => {
    const hidden = box.querySelector('input[type=hidden]');
    const input = box.querySelector('input[type=text]');
    const allowCreate = box.dataset.create === '1';
    const max = +(box.dataset.max || 3);
    let tags = hidden.value ? hidden.value.split(',').map((s) => s.trim()).filter(Boolean) : [];
    const list = document.createElement('ul');
    list.className = 'suggest';
    list.id = input.id + '-list';
    list.setAttribute('role', 'listbox');
    list.hidden = true;
    box.appendChild(list);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');
    let items = [];
    let active = -1;

    const clean = (s) => s.replace(/\s+/g, ' ').trim();
    const has = (n) => tags.some((t) => t.toLowerCase() === n.toLowerCase());

    function sync() {
      hidden.value = tags.join(',');
      box.querySelectorAll('.tag-chip').forEach((c) => c.remove());
      tags.forEach((t, i) => {
        const chip = document.createElement('span');
        chip.className = 'tag-chip';
        chip.textContent = t;
        const x = document.createElement('button');
        x.type = 'button';
        x.setAttribute('aria-label', 'Remove ' + t);
        x.innerHTML = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>';
        x.addEventListener('click', () => { tags.splice(i, 1); sync(); input.focus(); box.dispatchEvent(new Event('change', { bubbles: true })); });
        chip.appendChild(x);
        box.insertBefore(chip, input);
      });
      input.disabled = tags.length >= max;
      input.placeholder = tags.length >= max ? '' : (input.dataset.ph || input.placeholder);
    }
    input.dataset.ph = input.placeholder;

    function add(name) {
      name = clean(name);
      if (!name || has(name) || tags.length >= max || name.length > 60) return;
      const match = items.find((i) => i.toLowerCase() === name.toLowerCase());
      if (!match && !allowCreate) return;
      tags.push(match || name);
      input.value = '';
      close();
      sync();
      box.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function close() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; }
    function show() {
      list.innerHTML = '';
      const opts = items.filter((i) => !has(i));
      opts.forEach((name, i) => {
        const li = document.createElement('li');
        li.id = list.id + '-' + i;
        li.setAttribute('role', 'option');
        li.textContent = name;
        li.addEventListener('mousedown', (e) => { e.preventDefault(); add(name); });
        list.appendChild(li);
      });
      list.hidden = opts.length === 0;
      input.setAttribute('aria-expanded', String(!list.hidden));
      // Without free-text tags, Enter should pick the top suggestion instead of doing nothing.
      active = !allowCreate && opts.length ? 0 : -1;
      highlight();
    }
    function highlight() {
      [...list.children].forEach((li, i) => li.setAttribute('aria-selected', String(i === active)));
      const cur = list.children[active];
      if (cur) input.setAttribute('aria-activedescendant', cur.id); else input.removeAttribute('aria-activedescendant');
    }
    const search = JS.debounce(async () => {
      const qv = clean(input.value);
      if (!qv) { items = []; close(); return; }
      try {
        const res = await JS.api('questions/tags', { q: qv }, 'GET');
        items = res.tags;
        show();
      } catch (e) { /* suggestions are optional */ }
    }, 200);

    input.addEventListener('input', search);
    input.addEventListener('keydown', (e) => {
      const n = list.children.length;
      if (e.key === 'ArrowDown' && n) { e.preventDefault(); active = (active + 1) % n; highlight(); }
      else if (e.key === 'ArrowUp' && n) { e.preventDefault(); active = (active - 1 + n) % n; highlight(); }
      else if (e.key === 'Enter' || e.key === ',') {
        if (input.value.trim() || active >= 0) {
          e.preventDefault();
          add(active >= 0 && list.children[active] ? list.children[active].textContent : input.value);
        }
      } else if (e.key === 'Escape') { close(); }
      else if (e.key === 'Backspace' && !input.value && tags.length) { tags.pop(); sync(); }
    });
    input.addEventListener('blur', () => setTimeout(close, 150));
    sync();
  });
})();

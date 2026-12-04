/* Test-taking screen: navigation, autosave with retry + localStorage backup, flags, server-based timer (PRD 6.7). */
(function () {
  'use strict';
  const root = document.getElementById('exam');
  if (!root) return;
  const L = JSON.parse(root.dataset.lang);
  const attemptId = +root.dataset.attempt;
  const isToefl = root.dataset.toefl === '1';
  const position = +root.dataset.position;
  const isLast = root.dataset.last === '1';
  const preview = root.dataset.preview === '1'; // staff preview: no attempt, nothing is saved
  const cards = [...document.querySelectorAll('.qcard')];
  const navBtns = [...document.querySelectorAll('#qnav button')];
  const saveState = document.getElementById('save-state');
  const split = document.getElementById('split');
  const panePassage = document.getElementById('pane-passage');
  const paneQuestions = document.getElementById('pane-questions');
  const paneTabs = document.getElementById('pane-tabs');
  const btnPrev = document.getElementById('btn-prev');
  const btnNext = document.getElementById('btn-next');
  const segBtns = [...document.querySelectorAll('[data-go-section]')];
  const storeKey = 'jsl-att-' + attemptId;
  const posKey = 'jsl-pos-' + attemptId + '-' + position; // reopen on the last viewed question
  let idx = 0;
  let closed = false;

  /* ---------- navigation ---------- */
  function show(i, focus) {
    if (i < 0 || i >= cards.length) return;
    cards[idx].hidden = true;
    navBtns[idx].classList.remove('current');
    navBtns[idx].removeAttribute('aria-current');
    idx = i;
    try { localStorage.setItem(posKey, String(idx)); } catch (e) { /* position memory is optional */ }
    const card = cards[idx];
    card.hidden = false;
    navBtns[idx].classList.add('current');
    navBtns[idx].setAttribute('aria-current', 'step');
    navBtns[idx].scrollIntoView({ block: 'nearest' }); // keep the current tile visible in the navigator's own scroll box
    document.getElementById('q-counter').textContent = (idx + 1) + ' / ' + cards.length;
    btnPrev.disabled = idx === 0;
    btnNext.disabled = idx === cards.length - 1;
    segBtns.forEach((b) => b.toggleAttribute('aria-current', b.dataset.goSection === card.dataset.section));
    const pid = card.dataset.passage;
    // Listening audio sits in a card above the question; only reading passages use the split view.
    const island = document.getElementById('island');
    const islandItem = island && island.querySelector('[data-island="' + pid + '"]');
    if (island) {
      island.querySelectorAll('[data-island]').forEach((s) => { s.hidden = s !== islandItem; });
      island.hidden = !islandItem;
    }
    const hasPassage = pid && pid !== '0' && !!panePassage.querySelector('[data-passage="' + pid + '"]');
    split.classList.toggle('has-passage', !!hasPassage);
    panePassage.hidden = !hasPassage;
    paneTabs.hidden = !hasPassage;
    if (hasPassage) {
      panePassage.querySelectorAll('[data-passage]').forEach((s) => { s.hidden = s.dataset.passage !== pid; });
      if (window.matchMedia('(max-width: 1023px)').matches) selectPane(paneTabs.dataset.active || 'questions');
    } else {
      paneQuestions.removeAttribute('hidden-mobile');
    }
    if (focus) {
      const h = card.querySelector('.qnum');
      h.tabIndex = -1;
      h.focus({ preventScroll: true });
      paneQuestions.scrollTop = 0;
      window.scrollTo({ top: 0 });
    }
  }
  // Mobile: tabs between passage and questions; each pane keeps its own scroll position.
  function selectPane(which) {
    paneTabs.dataset.active = which;
    const showPassage = which === 'passage';
    document.getElementById('tab-passage').setAttribute('aria-selected', String(showPassage));
    document.getElementById('tab-questions').setAttribute('aria-selected', String(!showPassage));
    if (showPassage) { panePassage.removeAttribute('hidden-mobile'); paneQuestions.setAttribute('hidden-mobile', ''); }
    else { paneQuestions.removeAttribute('hidden-mobile'); panePassage.setAttribute('hidden-mobile', ''); }
  }
  document.getElementById('tab-passage').addEventListener('click', () => selectPane('passage'));
  document.getElementById('tab-questions').addEventListener('click', () => selectPane('questions'));

  navBtns.forEach((b, i) => b.addEventListener('click', () => show(i, true)));
  segBtns.forEach((b) => b.addEventListener('click', () => show(+b.dataset.go, true)));
  btnPrev.addEventListener('click', () => show(idx - 1, true));
  btnNext.addEventListener('click', () => show(idx + 1, true));
  // Audio cards can shrink to their header. The player stays loaded (only clipped), so playback continues.
  const audioKey = 'jsl-audio-hidden';
  const setAudioHidden = (hide) => {
    document.querySelectorAll('.audio-card').forEach((c) => {
      c.classList.toggle('collapsed', hide);
      const b = c.querySelector('[data-audio-toggle]');
      b.setAttribute('aria-expanded', String(!hide));
      b.textContent = L[hide ? 'exam.show' : 'exam.hide'];
    });
    try { localStorage.setItem(audioKey, hide ? '1' : '0'); } catch (e) { /* preference is optional */ }
  };
  document.querySelectorAll('[data-audio-toggle]').forEach((b) => b.addEventListener('click', () => setAudioHidden(b.getAttribute('aria-expanded') === 'true')));
  try { if (localStorage.getItem(audioKey) === '1') setAudioHidden(true); } catch (e) { /* ignore */ }
  // Focus mode: collapse the top bar to its tools (timer, counter, submit).
  const barToggle = document.getElementById('bar-toggle');
  const setBarHidden = (hide) => {
    root.classList.toggle('bar-hidden', hide);
    barToggle.setAttribute('aria-expanded', String(!hide));
    barToggle.setAttribute('aria-label', barToggle.dataset[hide ? 'labelShow' : 'labelHide']);
    barToggle.title = barToggle.getAttribute('aria-label');
    try { localStorage.setItem('jsl-bar-hidden', hide ? '1' : '0'); } catch (e) { /* preference is optional */ }
  };
  barToggle.addEventListener('click', () => setBarHidden(barToggle.getAttribute('aria-expanded') === 'true'));
  try { setBarHidden(localStorage.getItem('jsl-bar-hidden') === '1'); } catch (e) { setBarHidden(false); }
  const qnavToggle = document.getElementById('qnav-toggle');
  qnavToggle.addEventListener('click', () => {
    const open = qnavToggle.getAttribute('aria-expanded') !== 'true';
    qnavToggle.setAttribute('aria-expanded', String(open));
    qnavToggle.textContent = L[open ? 'exam.hide' : 'exam.show'];
    document.getElementById('qnav-body').hidden = !open;
  });

  document.addEventListener('keydown', (e) => {
    if (closed || e.ctrlKey || e.metaKey || e.altKey) return;
    if (document.querySelector('dialog[open]')) return;
    const t = e.target;
    const typing = t.matches('input[type=text], textarea, select');
    if (typing) return;
    if (t.matches('input[type=radio]') && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) return;
    if (e.key === 'ArrowLeft') { e.preventDefault(); show(idx - 1, true); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); show(idx + 1, true); }
    else if (/^[a-eA-E]$/.test(e.key)) {
      const radio = cards[idx].querySelectorAll('input[type=radio]')[e.key.toUpperCase().charCodeAt(0) - 65];
      if (radio) { e.preventDefault(); radio.checked = true; radio.dispatchEvent(new Event('change', { bubbles: true })); radio.focus(); }
    }
  });

  /* ---------- answers & autosave ---------- */
  const pending = {};
  let timer = null;
  let inflight = false;
  let failures = 0;
  const backoff = [2000, 4000, 8000];

  function setState(text, err) { saveState.textContent = text; saveState.classList.toggle('err', !!err); }
  function backup() { JS.storage(storeKey, Object.keys(pending).length ? pending : null); }
  function isAnswered(card) {
    if (card.dataset.type === 'mc') return !!card.querySelector('input[type=radio]:checked');
    return card.querySelector('input[type=text]').value.trim() !== '';
  }
  function markNav(card) {
    const i = +card.dataset.idx;
    navBtns[i].classList.toggle('answered', isAnswered(card));
    let flag = navBtns[i].querySelector('.flag');
    if (card.dataset.flag === '1' && !flag) {
      flag = document.createElement('span');
      flag.className = 'flag';
      flag.innerHTML = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 21V4M5 4h11l-2 4 2 4H5"/></svg>';
      navBtns[i].appendChild(flag);
    } else if (card.dataset.flag !== '1' && flag) flag.remove();
    const done = cards.filter(isAnswered).length;
    document.getElementById('progress-fill').style.width = Math.round(done / cards.length * 100) + '%';
    document.getElementById('progress-text').textContent = L['exam.answered_progress'].replace('{n}', done).replace('{total}', cards.length);
    navBtns[i].setAttribute('aria-label', navBtns[i].getAttribute('aria-label').replace(/ \(.*\)$/, '') + (card.dataset.flag === '1' ? ' (' + L['exam.flag'] + ')' : ''));
  }
  function queue(qid, patch) {
    if (preview) return;
    pending[qid] = Object.assign(pending[qid] || {}, patch);
    backup();
    clearTimeout(timer);
    timer = setTimeout(flush, 800);
  }

  async function flush() {
    if (inflight || closed) return;
    const ids = Object.keys(pending);
    if (!ids.length) return;
    inflight = true;
    setState(L['common.saving']);
    try {
      for (const qid of ids) {
        const payload = pending[qid];
        await JS.api('exam/answer', Object.assign({ attempt_id: attemptId, question_id: +qid }, payload));
        if (pending[qid] === payload) delete pending[qid];
      }
      failures = 0;
      backup();
      setState(Object.keys(pending).length ? L['common.saving'] : L['common.saved']);
    } catch (e) {
      if (e.data && e.data.closed) { closeWith(e.message); inflight = false; return; }
      setState(L['common.save_failed'], true);
      const wait = backoff[Math.min(failures, backoff.length - 1)];
      failures++;
      clearTimeout(timer);
      timer = setTimeout(flush, wait);
    }
    inflight = false;
    if (Object.keys(pending).length && failures === 0) { clearTimeout(timer); timer = setTimeout(flush, 100); }
  }

  /** Send everything before submitting. Resolves true when nothing is left unsaved. */
  async function flushAll() {
    clearTimeout(timer);
    for (let tries = 0; tries < 6 && Object.keys(pending).length && !closed; tries++) {
      while (inflight) await new Promise((r) => setTimeout(r, 100));
      await flush();
      if (Object.keys(pending).length) await new Promise((r) => setTimeout(r, 1000 * (tries + 1)));
    }
    return Object.keys(pending).length === 0;
  }

  cards.forEach((card) => {
    const qid = card.dataset.q;
    if (card.dataset.type === 'mc') {
      card.addEventListener('change', (e) => {
        if (!e.target.matches('input[type=radio]')) return;
        queue(qid, { selected_option: +e.target.value });
        markNav(card);
      });
    } else {
      const input = card.querySelector('input[type=text]');
      input.addEventListener('input', () => { queue(qid, { answer_text: input.value }); markNav(card); });
    }
    const fb = card.querySelector('[data-flag-btn]');
    fb.addEventListener('click', () => {
      const on = card.dataset.flag !== '1';
      card.dataset.flag = on ? '1' : '0';
      fb.setAttribute('aria-pressed', String(on));
      queue(qid, { is_flagged: on });
      markNav(card);
    });
    markNav(card);
  });

  // Restore answers that never reached the server (closed tab, lost connection).
  const saved = JS.storage(storeKey);
  if (saved) {
    Object.entries(saved).forEach(([qid, p]) => {
      const card = cards.find((c) => c.dataset.q === qid);
      if (!card) return;
      if ('selected_option' in p) { const r = card.querySelectorAll('input[type=radio]')[p.selected_option]; if (r) r.checked = true; }
      if ('answer_text' in p) card.querySelector('input[type=text]').value = p.answer_text;
      if ('is_flagged' in p) { card.dataset.flag = p.is_flagged ? '1' : '0'; card.querySelector('[data-flag-btn]').setAttribute('aria-pressed', String(!!p.is_flagged)); }
      pending[qid] = p;
      markNav(card);
    });
    flush();
  }
  window.addEventListener('online', () => { failures = 0; flush(); });
  window.addEventListener('beforeunload', (e) => { if (Object.keys(pending).length && !closed) { e.preventDefault(); e.returnValue = ''; } });

  /* ---------- closing ---------- */
  function closeWith(message) {
    if (closed) return;
    closed = true;
    JS.storage(storeKey, null);
    const dlg = document.getElementById('dlg-closed');
    document.getElementById('dlg-closed-text').textContent = message;
    dlg.addEventListener('close', () => { location.href = 'index.php?r=exam/result&id=' + attemptId; }, { once: true });
    dlg.showModal();
  }

  async function finish(auto) {
    await flushAll();
    if (closed) return;
    closed = true;
    try {
      const res = isToefl && !isLast
        ? await JS.api('exam/finish_section', { attempt_id: attemptId, position })
        : await JS.api('exam/submit', { attempt_id: attemptId });
      JS.storage(storeKey, null);
      location.href = res.next;
    } catch (e) {
      closed = false;
      JS.toast(e.message, 'error');
      if (auto) setTimeout(() => finish(true), 3000);
    }
  }

  const finishBtn = document.getElementById('btn-finish') || document.getElementById('btn-submit');
  if (finishBtn) finishBtn.addEventListener('click', async () => {
    const unanswered = cards.filter((c) => !isAnswered(c)).length;
    const flagged = cards.filter((c) => c.dataset.flag === '1').length;
    const p = document.getElementById('dlg-submit-text');
    p.textContent = p.dataset.tpl.replace('{unanswered}', unanswered).replace('{flagged}', flagged);
    if (await JS.ask(document.getElementById('dlg-submit'))) finish(false);
  });

  /* ---------- timer: counts down from the server's remaining seconds ---------- */
  const rem = root.dataset.remaining;
  if (rem !== '') {
    const endAt = Date.now() + (+rem) * 1000;
    const text = document.getElementById('timer-text');
    const box = document.getElementById('timer');
    const live = document.getElementById('timer-live');
    const banner = document.getElementById('time-banner');
    const announced = {};
    const fmt = (s) => {
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      const sec = s % 60;
      return (h ? h + ':' + String(m).padStart(2, '0') : String(m).padStart(2, '0')) + ':' + String(sec).padStart(2, '0');
    };
    const tick = () => {
      const s = Math.max(0, Math.round((endAt - Date.now()) / 1000));
      text.textContent = fmt(s);
      box.classList.toggle('warn', s <= 300);
      [[600, 'exam.time_left_10'], [300, 'exam.time_left_5'], [60, 'exam.time_left_1']].forEach(([at, key]) => {
        if (s <= at && s > at - 5 && !announced[at]) { announced[at] = true; live.textContent = L[key]; }
      });
      if (s <= 60 && s > 0) banner.hidden = false;
      if (s === 0) {
        clearInterval(iv);
        banner.hidden = true;
        JS.toast(L['exam.time_up']);
        finish(true);
      }
    };
    const iv = setInterval(tick, 1000);
    tick();
  }

  let start = 0;
  try { start = +localStorage.getItem(posKey) || 0; } catch (e) { /* ignore */ }
  show(start < cards.length ? start : 0, false);
})();

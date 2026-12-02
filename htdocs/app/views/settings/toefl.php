<?= partial('settings/nav', ['settingsTab' => $settingsTab]) ?>
<section aria-labelledby="tc-title">
  <h2 id="tc-title"><?= e(t('settings.toefl')) ?></h2>
  <p class="muted"><?= e(t('toefl.intro')) ?></p>
  <div id="toefl-sheet" data-rows="<?= e(json_encode($rows)) ?>" data-lang="<?= e(json_encode(t_many(['toefl.raw', 'tests.stype_listening', 'tests.stype_structure', 'tests.stype_reading', 'toefl.err_cell', 'toefl.pasted']))) ?>"></div>
  <div class="btn-row sticky-bar section"><button class="btn btn-primary" type="button" id="toefl-save"><?= e(t('common.save')) ?></button><span class="hint" id="toefl-status" role="status"></span></div>
</section>
<script>
(function () {
  const box = document.getElementById('toefl-sheet');
  const L = JSON.parse(box.dataset.lang);
  const rng = { listening: [31, 68], structure: [31, 68], reading: [31, 67] };
  const check = (type) => (val, row) => {
    if (type === 'structure' && +row.raw > 40) return null;
    const ok = /^\d+$/.test(String(val)) && +val >= rng[type][0] && +val <= rng[type][1];
    return ok ? null : L['toefl.err_cell'].replace('{lo}', rng[type][0]).replace('{hi}', rng[type][1]);
  };
  const sheet = Sheet.create(box, {
    caption: L['toefl.raw'],
    columns: [
      { key: 'raw', label: L['toefl.raw'], readonly: true, type: 'number' },
      { key: 'listening', label: L['tests.stype_listening'], type: 'number', validate: check('listening') },
      { key: 'structure', label: L['tests.stype_structure'], type: 'number', validate: check('structure') },
      { key: 'reading', label: L['tests.stype_reading'], type: 'number', validate: check('reading') },
    ],
    rows: JSON.parse(box.dataset.rows),
    onPaste: (r) => JS.toast(L['toefl.pasted'].replace('{filled}', r.filled).replace('{rejected}', r.rejected)),
  });
  document.getElementById('toefl-save').addEventListener('click', async () => {
    const st = document.getElementById('toefl-status');
    try {
      const res = await JS.api('settings/toefl_save', { rows: sheet.allRows() });
      st.textContent = res.message;
      JS.toast(res.message);
    } catch (e) {
      st.textContent = e.message;
      JS.toast(e.message, 'error');
    }
  });
})();
</script>

<div class="page-head">
  <div><h1><?= e(t('nav.classes_admin')) ?></h1><p><?= e(t('enroll.intro')) ?></p></div>
</div>
<nav class="tabs" aria-label="<?= e(t('nav.classes_admin')) ?>">
  <a href="<?= e(url('classes/index')) ?>"<?= $tab === 'list' ? ' aria-current="page"' : '' ?>><?= e(t('enroll.tab_list')) ?></a>
  <a href="<?= e(url('classes/index', ['tab' => 'sheets'])) ?>"<?= $tab === 'sheets' ? ' aria-current="page"' : '' ?>><?= e(t('enroll.tab_sheets')) ?></a>
</nav>

<?php if ($tab === 'list'): ?>
  <?= partial('classes/list', ['classes' => $classes, 'embedded' => true]) ?>
  <?php if (!$classes): ?><p style="text-align:center;margin-top:16px"><a class="btn btn-primary" href="<?= e(url('classes/index', ['tab' => 'sheets'])) ?>"><?= e(t('enroll.go_sheets')) ?></a></p><?php endif ?>
<?php else: ?>
<div id="enroll" data-classes="<?= e(json_encode($sheetClasses)) ?>" data-students="<?= e(json_encode($sheetStudents)) ?>" data-lang="<?= e(json_encode(t_many([
    'enroll.col_class', 'enroll.col_program', 'enroll.col_start', 'enroll.col_end', 'enroll.col_sessions', 'enroll.col_tutors',
    'enroll.col_name', 'enroll.col_username', 'enroll.problem', 'enroll.delete_row', 'enroll.checking', 'enroll.check_first', 'enroll.fix_rows',
    'enroll.name_use_new', 'enroll.name_keep', 'enroll.name_warning', 'enroll.copied', 'common.saving', 'enroll.all_classes', 'enroll.blocked',
]))) ?>">
  <div class="alert alert-info"><?= icon('info') ?><span><?= e(t('enroll.howto')) ?></span></div>
  <p class="sheet-summary" id="enroll-summary" role="status" aria-live="polite"></p>
  <div id="enroll-warnings"></div>

  <section class="section" aria-labelledby="t1-title">
    <div class="section-head"><h2 id="t1-title"><?= e(t('enroll.table1')) ?></h2>
      <div class="btn-row"><button class="btn btn-ghost btn-sm" type="button" data-copy="classes"><?= e(t('enroll.copy')) ?></button></div>
    </div>
    <p class="hint"><?= e(t('enroll.table1_hint')) ?></p>
    <div id="sheet-classes"></div>
  </section>

  <section class="section" aria-labelledby="t2-title">
    <div class="section-head"><h2 id="t2-title"><?= e(t('enroll.table2')) ?></h2>
      <div class="btn-row">
        <label class="visually-hidden" for="class-filter"><?= e(t('enroll.filter')) ?></label>
        <select id="class-filter" style="min-width:200px"></select>
        <button class="btn btn-ghost btn-sm" type="button" data-copy="students"><?= e(t('enroll.copy')) ?></button>
      </div>
    </div>
    <p class="hint"><?= e(t('enroll.table2_hint')) ?></p>
    <div id="sheet-students"></div>
  </section>

  <div class="btn-row section sticky-bar">
    <button class="btn btn-secondary" type="button" id="btn-check"><?= e(t('common.check')) ?></button>
    <button class="btn btn-primary" type="button" id="btn-save" disabled><?= e(t('common.save')) ?></button>
    <span class="hint" id="save-hint"><?= e(t('enroll.check_first')) ?></span>
  </div>

  <div id="enroll-created"></div>

  <dialog id="dlg-remove" aria-labelledby="dlg-remove-t"><form method="dialog">
    <div class="dialog-body"><h2 id="dlg-remove-t"><?= e(t('enroll.remove_title')) ?></h2><p><?= e(t('enroll.remove_text')) ?></p><ul id="remove-list"></ul></div>
    <div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-danger" value="ok"><?= e(t('enroll.remove_ok')) ?></button></div>
  </form></dialog>
</div>
<template id="tpl-created"><?= partial('partials/creds', ['creds' => []]) ?></template>
<?php endif ?>

<p class="breadcrumb"><a href="<?= e(url('classes/index')) ?>"><?= e(t(is_admin() ? 'nav.classes_admin' : 'nav.classes')) ?></a></p>
<div class="page-head">
  <div>
    <h1><?= e($class['name']) ?></h1>
    <p class="meta">
      <span><?= e($class['program_name']) ?></span>
      <span class="num"><?= e(fmt_period($class['period_start'], $class['period_end'])) ?></span>
      <span class="num"><?= e(t('classes.sessions_n', ['n' => $class['total_sessions']])) ?></span>
      <span><?= e(implode(', ', array_column($class['tutors'], 'name'))) ?></span>
    </p>
  </div>
</div>
<nav class="tabs" aria-label="<?= e(t('classes.tabs')) ?>">
  <?php foreach (['students' => 'classes.tab_students', 'progress' => 'nav.progress', 'report' => 'classes.tab_report'] as $k => $label): ?>
  <a href="<?= e(url('classes/show', ['id' => $class['id'], 'tab' => $k])) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?></a>
  <?php endforeach ?>
</nav>
<?php require APP_DIR . '/views/classes/tab_' . $tab . '.php'; ?>

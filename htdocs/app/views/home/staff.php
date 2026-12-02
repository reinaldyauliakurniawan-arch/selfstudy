<div class="page-head"><div><h1><?= e(t('nav.home')) ?></h1><p><?= e(t('home.staff_intro')) ?></p></div></div>
<section aria-labelledby="h-classes">
  <h2 id="h-classes"><?= e(t('home.my_classes')) ?></h2>
  <?php if (!$classes && is_admin()): ?>
    <div class="empty">
      <p><?= e(t('home.setup_intro')) ?></p>
      <ol class="setup-steps">
        <li><a href="<?= e(url('programs/index')) ?>"><?= e(t('home.setup_program')) ?></a></li>
        <li><a href="<?= e(url('users/index')) ?>"><?= e(t('home.setup_tutor')) ?></a></li>
        <li><a href="<?= e(url('classes/index', ['tab' => 'sheets'])) ?>"><?= e(t('home.setup_enroll')) ?></a></li>
      </ol>
    </div>
  <?php elseif (!$classes): ?>
    <?= empty_state(t(is_admin() ? 'classes.empty_admin' : 'classes.empty_tutor'), is_admin() ? t('enroll.go_sheets') : null, is_admin() ? url('classes/index', ['tab' => 'sheets']) : null) ?>
  <?php else: ?>
  <div class="grid grid-3">
    <?php foreach ($classes as $c): ?>
    <a class="card card-link" href="<?= e(url('classes/show', ['id' => $c['id'], 'tab' => 'report'])) ?>">
      <h3><?= e($c['name']) ?></h3>
      <p class="meta"><span><?= e($c['program_name']) ?></span><span class="num"><?= e(fmt_date($c['period_start'])) ?> – <?= e(fmt_date($c['period_end'])) ?></span></p>
      <p class="meta" style="margin-top:8px">
        <span class="num"><?= e(t('classes.students_n', ['n' => $c['students']])) ?></span>
        <?php if ($c['incomplete'] > 0): ?><span class="badge badge-warning"><?= e(t('home.incomplete_n', ['n' => $c['incomplete']])) ?></span>
        <?php elseif ($c['students'] > 0): ?><span class="badge badge-green"><?= e(t('home.all_complete')) ?></span><?php endif ?>
      </p>
    </a>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

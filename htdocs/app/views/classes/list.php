<?php if (empty($embedded)): ?>
<div class="page-head"><div><h1><?= e(t('nav.classes')) ?></h1><p><?= e(t('classes.intro_tutor')) ?></p></div></div>
<?php endif ?>
<?php if (!$classes): ?>
  <?= empty_state(t(is_admin() ? 'classes.empty_admin' : 'classes.empty_tutor')) ?>
<?php else: ?>
<div class="grid grid-3">
  <?php foreach ($classes as $c): ?>
  <a class="card card-link" href="<?= e(url('classes/show', ['id' => $c['id']])) ?>">
    <h2 style="font-size:18px"><?= e($c['name']) ?></h2>
    <p class="meta"><span><?= e($c['program_name']) ?></span><span class="num"><?= e(fmt_date($c['period_start'])) ?> – <?= e(fmt_date($c['period_end'])) ?></span></p>
    <p class="meta" style="margin-top:8px"><span class="num"><?= e(t('classes.students_n', ['n' => $c['student_count']])) ?></span><span><?= e($c['tutor_names'] ?: '—') ?></span></p>
  </a>
  <?php endforeach ?>
</div>
<?php endif ?>

<div class="page-head"><div><h1><?= e(t('nav.home')) ?></h1><p><?= e(t('home.student_intro')) ?></p></div>
  <div class="actions"><a class="btn btn-primary" href="<?= e(url('exam/index')) ?>"><?= e(t('home.browse_tests')) ?></a></div></div>

<?php if ($active): ?>
<section aria-labelledby="h-active">
  <h2 id="h-active"><?= e(t('home.continue')) ?></h2>
  <div class="grid grid-3">
    <?php foreach ($active as $a): ?>
    <div class="card card-accent">
      <h3><?= e($a['title']) ?></h3>
      <p class="meta"><?php if ($a['kind'] === 'retry'): ?><span class="badge badge-lime"><?= e(t('exam.retry_label')) ?></span><?php endif ?><span class="num"><?= e(fmt_datetime($a['started_at'])) ?></span></p>
      <a class="btn btn-primary" style="margin-top:12px" href="<?= e(url('exam/take', ['id' => $a['id']])) ?>"><?= e(t('exam.continue')) ?></a>
    </div>
    <?php endforeach ?>
  </div>
</section>
<?php endif ?>

<?php if ($reports): ?>
<section class="section" aria-labelledby="h-reports">
  <h2 id="h-reports"><?= e(t('home.new_reports')) ?></h2>
  <div class="grid grid-3">
    <?php foreach ($reports as $r): ?>
    <a class="card card-link" href="<?= e(url('reports/show', ['id' => $r['id']])) ?>">
      <div class="chips" style="margin-bottom:8px"><span class="badge badge-new"><?= e(t('exam.new')) ?></span></div>
      <h3><?= e($r['class_name']) ?></h3>
      <p class="meta"><span><?= e($r['program_name']) ?></span><span><?= e(t('report.released_on', ['date' => fmt_date($r['released_at'])])) ?></span></p>
    </a>
    <?php endforeach ?>
  </div>
</section>
<?php endif ?>

<section class="section" aria-labelledby="h-next">
  <h2 id="h-next"><?= e(t('progress.next')) ?></h2>
  <?= partial('progress/next', ['next' => $next]) ?>
</section>

<section class="section" aria-labelledby="h-recent">
  <h2 id="h-recent"><?= e(t('home.recent')) ?></h2>
  <?php if (!$recent): ?>
    <?= empty_state(t('home.no_recent'), t('home.browse_tests'), url('exam/index')) ?>
  <?php else: ?>
  <div class="grid grid-3">
    <?php foreach ($recent as $a): ?>
    <a class="card card-link" href="<?= e(url('exam/result', ['id' => $a['id']])) ?>">
      <p class="caption"><?= e(fmt_date($a['submitted_at'])) ?></p>
      <h3><?= e($a['title']) ?></h3>
      <p class="score-big num" style="font-size:30px"><?= $a['mode'] === 'toefl' ? (int) $a['score_toefl'] : (int) $a['score_normal'] . ' <small style="font-size:16px">/ 100</small>' ?></p>
    </a>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

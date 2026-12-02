<div class="page-head"><div><h1><?= e(t('nav.reports')) ?></h1><p><?= e(t('report.list_intro')) ?></p></div></div>
<?php if (!$rows): ?>
  <?= empty_state(t('report.list_empty')) ?>
<?php else: ?>
<div class="grid grid-3">
  <?php foreach ($rows as $r): ?>
  <a class="card card-link" href="<?= e(url('reports/show', ['id' => $r['id']])) ?>">
    <div class="chips" style="margin-bottom:8px"><span class="badge"><?= e($r['program_name']) ?></span><?php if ($r['issue_certificate'] && $r['certificate_number']): ?><span class="badge badge-lime"><?= e(t('report.has_certificate')) ?></span><?php endif ?></div>
    <h2 style="font-size:18px"><?= e($r['class_name']) ?></h2>
    <p class="meta"><span class="num"><?= e(fmt_period($r['period_start'], $r['period_end'])) ?></span></p>
    <p class="meta" style="margin-top:8px"><span><?= e(t('report.released_on', ['date' => fmt_date($r['released_at'])])) ?></span></p>
  </a>
  <?php endforeach ?>
</div>
<?php endif ?>

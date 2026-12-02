<?php if (!$next['skill']): ?>
  <p class="muted"><?= e(t('progress.next_need_data')) ?></p>
<?php elseif (!$next['tests']): ?>
  <div class="empty"><p><?= e(t('progress.next_none')) ?></p></div>
<?php else: ?>
<div class="grid grid-3">
  <?php foreach ($next['tests'] as $tst): ?>
  <a class="card card-link" href="<?= e(url('exam/start', ['test' => $tst['id']])) ?>">
    <div class="chips" style="margin-bottom:8px"><span class="badge badge-lime"><?= e(t('progress.trains', ['skill' => $next['skill']['name'], 'n' => $tst['n']])) ?></span><?php if (!$tst['tried']): ?><span class="badge badge-new"><?= e(t('exam.new')) ?></span><?php endif ?></div>
    <h3><?= e($tst['title']) ?></h3>
    <p class="meta"><span><?= e(t('tests.mode_' . $tst['mode'])) ?></span></p>
  </a>
  <?php endforeach ?>
</div>
<?php endif ?>

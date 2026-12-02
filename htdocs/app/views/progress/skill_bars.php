<ul class="skill-bars">
  <?php foreach ($skills as $s): ?>
  <li class="<?= $s['enough'] ? '' : 'insufficient' ?>">
    <div class="row">
      <strong><?= e($s['name']) ?></strong>
      <span class="num"><?= $s['enough'] ? e($s['pct'] . '% · ' . t('common.questions_n', ['n' => $s['total']])) : e(t('progress.not_enough') . ' · ' . t('common.questions_n', ['n' => $s['total']])) ?></span>
    </div>
    <div class="bar" role="img" aria-label="<?= e($s['name'] . ': ' . $s['pct'] . '%') ?>"><span style="width:<?= (int) $s['pct'] ?>%"></span></div>
  </li>
  <?php endforeach ?>
</ul>

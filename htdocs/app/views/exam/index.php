<div class="page-head"><div><h1><?= e(t('nav.tests')) ?></h1><p><?= e(t('exam.list_intro')) ?></p></div></div>
<nav class="tabs" aria-label="<?= e(t('common.filter')) ?>">
  <?php foreach (['' => 'common.all', 'todo' => 'exam.f_todo', 'done' => 'exam.f_done'] as $k => $label): ?>
  <a href="<?= e(url('exam/index', array_filter(['f' => $k]))) ?>"<?= $filter === $k ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?></a>
  <?php endforeach ?>
</nav>
<?php if (!$rows): ?>
  <?= empty_state(t($filter ? 'exam.empty_filter' : 'exam.empty')) ?>
<?php else: ?>
<div class="grid grid-3">
  <?php foreach ($rows as $r):
    $minutes = $r['timer_policy'] === 'off' ? null : ($r['mode'] === 'toefl' ? $r['toefl_minutes'] : $r['time_limit_minutes']);
    $left = $r['max_attempts'] ? max(0, (int) $r['max_attempts'] - (int) $r['used']) : null; ?>
  <a class="card card-link" href="<?= e(url('exam/start', ['test' => $r['id']])) ?>">
    <div class="chips" style="margin-bottom:8px">
      <?php if ($r['mode'] === 'toefl'): ?><span class="badge"><?= e(t('tests.mode_toefl')) ?></span><?php endif ?>
      <?php if (!$r['done'] && !$r['active_id']): ?><span class="badge badge-new"><?= e(t('exam.new')) ?></span><?php endif ?>
      <?php if ($r['active_id']): ?><span class="badge badge-warning"><?= e(t('tests.in_progress')) ?></span><?php endif ?>
    </div>
    <h2 style="font-size:18px"><?= e($r['title']) ?></h2>
    <p class="meta">
      <span class="num"><?= e(t('common.questions_n', ['n' => $r['qcount']])) ?></span>
      <span class="num"><?= $minutes ? e(t('common.minutes_n', ['n' => $minutes])) : e(t('exam.no_timer')) ?></span>
    </p>
    <p class="meta" style="margin-top:8px">
      <span><?= e(t('exam.best')) ?>: <strong class="num"><?= $r['best'] === null ? '—' : (int) $r['best'] ?></strong></span>
      <span><?= e(t('exam.attempts_left')) ?>: <strong class="num"><?= $left === null ? e(t('common.unlimited')) : $left ?></strong></span>
    </p>
  </a>
  <?php endforeach ?>
</div>
<?php endif ?>

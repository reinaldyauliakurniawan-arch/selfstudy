<?php
$left = $test['max_attempts'] ? max(0, (int) $test['max_attempts'] - $used) : null;
$isToefl = $test['mode'] === 'toefl';
?>
<p class="breadcrumb"><a href="<?= e(url('exam/index')) ?>"><?= e(t('nav.tests')) ?></a></p>
<div class="card" style="max-width:720px">
  <?php if ($test['mode'] === 'toefl'): ?><div class="chips" style="margin-bottom:8px"><span class="badge"><?= e(t('tests.mode_toefl')) ?></span></div><?php endif ?>
  <h1><?= e($test['title']) ?></h1>
  <?php if ($test['description']): ?><p class="muted" style="white-space:pre-line"><?= e($test['description']) ?></p><?php endif ?>

  <div class="table-wrap" style="margin:16px 0">
    <table class="table">
      <thead><tr><th><?= e(t('exam.section')) ?></th><th class="num"><?= e(t('tests.questions')) ?></th><?php if ($test['timer_policy'] !== 'off' && $isToefl): ?><th class="num"><?= e(t('exam.time')) ?></th><?php endif ?></tr></thead>
      <tbody>
      <?php foreach ($sections as $s): ?>
        <tr><td><?= e($s['title']) ?></td><td class="num"><?= (int) $s['qcount'] ?></td><?php if ($test['timer_policy'] !== 'off' && $isToefl): ?><td class="num"><?= e(t('common.minutes_n', ['n' => $s['time_limit_minutes']])) ?></td><?php endif ?></tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <dl class="kv" style="margin-bottom:24px">
    <?php if (!$isToefl): ?><dt><?= e(t('exam.time')) ?></dt><dd class="num"><?= $test['timer_policy'] === 'off' ? e(t('exam.no_timer')) : e(t('common.minutes_n', ['n' => $test['time_limit_minutes']])) ?></dd><?php endif ?>
    <dt><?= e(t('exam.attempts_left')) ?></dt><dd class="num"><?= $left === null ? e(t('common.unlimited')) : $left ?></dd>
    <?php if ($isToefl): ?><dt><?= e(t('exam.note')) ?></dt><dd><?= e(t('exam.toefl_note')) ?></dd><?php endif ?>
  </dl>

  <?php if ($active): ?>
    <a class="btn btn-primary" href="<?= e(url('exam/take', ['id' => $active])) ?>"><?= e(t('exam.continue')) ?></a>
  <?php elseif ($left === 0): ?>
    <div class="alert alert-info"><?= icon('info') ?><span><?= e(t('exam.no_attempts_left')) ?></span></div>
  <?php else: ?>
  <form method="post" action="<?= e(url('exam/begin')) ?>">
    <?= csrf_field() ?><input type="hidden" name="test_id" value="<?= (int) $test['id'] ?>">
    <?php if ($test['timer_policy'] === 'student_choice'): ?>
    <fieldset>
      <legend><?= e(t('exam.choose_mode')) ?></legend>
      <div class="grid grid-2">
        <label class="opt" style="grid-template-columns:auto 1fr"><input type="radio" name="timed" value="0" checked><span><strong><?= e(t('exam.practice')) ?></strong><br><span class="muted small"><?= e(t('exam.practice_desc')) ?></span></span></label>
        <label class="opt" style="grid-template-columns:auto 1fr"><input type="radio" name="timed" value="1"><span><strong><?= e(t('exam.timed')) ?></strong><br><span class="muted small"><?= e(t('exam.timed_desc')) ?></span></span></label>
      </div>
    </fieldset>
    <?php elseif ($test['timer_policy'] === 'always_on'): ?>
      <p class="hint"><?= icon('clock') ?> <?= e(t('exam.timer_on')) ?></p>
    <?php endif ?>
    <button class="btn btn-primary" type="submit"><?= e(t('exam.start')) ?></button>
  </form>
  <?php endif ?>
</div>

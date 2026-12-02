<?php
/** @var array $summary $trend $skills $next $student */
?>
<?php if ($staff): ?>
<p class="breadcrumb"><?php if (!empty($backClass)): ?><a href="<?= e(url('classes/show', ['id' => $backClass['id'], 'tab' => 'progress'])) ?>"><?= e($backClass['name']) ?></a><?php else: ?><a href="<?= e(url('classes/index')) ?>"><?= e(t('nav.classes')) ?></a><?php endif ?></p>
<?php endif ?>
<div class="page-head"><div>
  <h1><?= e($staff ? t('progress.of', ['name' => $student['name']]) : t('nav.my_progress')) ?></h1>
  <p><?= e(t($staff ? 'progress.intro_staff' : 'progress.intro')) ?></p>
</div></div>

<div class="grid grid-4">
  <div class="card"><div class="stat"><span class="label"><?= e(t('progress.done')) ?></span><span class="value"><?= (int) $summary['done'] ?></span></div></div>
  <div class="card"><div class="stat"><span class="label"><?= e(t('progress.last_normal')) ?></span><span class="value"><?= $summary['last_normal'] ?? '—' ?></span></div></div>
  <div class="card"><div class="stat"><span class="label"><?= e(t('progress.avg5')) ?></span><span class="value"><?= $summary['avg5'] ?? '—' ?></span></div></div>
  <div class="card"><div class="stat"><span class="label"><?= e(t('progress.last_toefl')) ?></span><span class="value"><?= $summary['last_toefl'] ?? '—' ?></span></div></div>
</div>

<section class="card section" aria-labelledby="trend-title" id="trend" data-trend="<?= e(json_encode($trend)) ?>" data-lang="<?= e(json_encode(t_many(['progress.score', 'progress.min2']))) ?>">
  <div class="section-head">
    <h2 id="trend-title"><?= e(t('progress.trend')) ?></h2>
    <div class="tabs" role="tablist" style="margin:0;border:0">
      <button type="button" role="tab" aria-selected="true" data-series="normal" id="tab-normal" aria-controls="trend-panel"><?= e(t('progress.tab_normal')) ?><span class="tab-range"> (0–100)</span></button>
      <button type="button" role="tab" aria-selected="false" data-series="toefl" id="tab-toefl" aria-controls="trend-panel"><?= e(t('progress.tab_toefl')) ?><span class="tab-range"> (310–677)</span></button>
    </div>
  </div>
  <div id="trend-panel" role="tabpanel" aria-labelledby="tab-normal">
    <div class="chart-box"><canvas id="trend-chart" role="img" aria-label="<?= e(t('progress.chart_label')) ?>"></canvas></div>
    <p class="trend-empty" id="trend-empty" hidden><?= e(t('progress.min2')) ?></p>
    <details class="disclosure">
      <summary><?= icon('chevron-down') ?><?= e(t('progress.as_table')) ?></summary>
      <div class="table-wrap"><table class="table" id="trend-table"><thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('tests.title')) ?></th><th class="num"><?= e(t('progress.score')) ?></th></tr></thead><tbody></tbody></table></div>
    </details>
  </div>
</section>

<section class="card section" aria-labelledby="skills-title">
  <h2 id="skills-title"><?= e(t('progress.skills')) ?></h2>
  <p class="muted small"><?= e(t('progress.skills_note')) ?></p>
  <?php if (!$skills): ?>
    <p class="muted"><?= e(t('progress.no_skills')) ?></p>
  <?php else: ?>
  <?= partial('progress/skill_bars', ['skills' => $skills]) ?>
  <?php endif ?>
</section>

<?php if (!$staff): ?>
<section class="section" aria-labelledby="next-title">
  <h2 id="next-title"><?= e(t('progress.next')) ?></h2>
  <?= partial('progress/next', ['next' => $next]) ?>
</section>
<?php endif ?>

<?php if ($staff): ?>
<section class="section" aria-labelledby="att-title">
  <h2 id="att-title"><?= e(t('progress.attempts')) ?></h2>
  <?php if (!$attempts): ?><?= empty_state(t('progress.no_attempts')) ?><?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e(t('tests.title')) ?></th><th><?= e(t('common.date')) ?></th><th class="num"><?= e(t('progress.score')) ?></th><th><span class="visually-hidden"><?= e(t('common.actions')) ?></span></th></tr></thead>
    <tbody>
    <?php foreach ($attempts as $a): ?>
      <tr>
        <td><?= e($a['title']) ?><?= $a['kind'] === 'retry' ? ' <span class="badge badge-lime">' . e(t('exam.retry_label')) . '</span>' : '' ?></td>
        <td class="num"><?= e(fmt_datetime($a['submitted_at'] ?? $a['started_at'])) ?></td>
        <td class="num"><?php if ($a['status'] !== 'submitted'): ?><span class="badge badge-warning"><?= e(t('tests.in_progress')) ?></span><?php elseif ($a['kind'] === 'retry'): ?><?= (int) $a['correct_count'] ?> / <?= (int) $a['n'] ?><?php else: ?><?= e($a['mode'] === 'toefl' ? $a['score_toefl'] : $a['score_normal']) ?><?php endif ?></td>
        <td><?php if ($a['status'] === 'submitted'): ?><a href="<?= e(url('exam/result', ['id' => $a['id']])) ?>"><?= e(t('common.open')) ?></a><?php endif ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <?php endif ?>
</section>
<?php endif ?>

<p class="breadcrumb"><a href="<?= e(url('tests/index')) ?>"><?= e(t('nav.tests')) ?></a></p>
<div class="page-head"><div><h1><?= e(t('tests.results_title', ['title' => $test['title']])) ?></h1><p><?= e(t('tests.mode_' . $test['mode'])) ?></p></div></div>
<?php if (!$students): ?>
  <?= empty_state(t('tests.results_empty')) ?>
<?php else: ?>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('users.name')) ?></th><th class="num"><?= e(t('tests.best')) ?></th><th class="num"><?= e(t('tests.attempts')) ?></th><th><?= e(t('common.date')) ?></th><th><?= e(t('tests.open_attempt')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td><a href="<?= e(url('progress/student', ['id' => $s['id']])) ?>"><?= e($s['name']) ?></a></td>
        <td class="num"><?= $s['best'] === null ? '—' : (int) $s['best'] ?></td>
        <td class="num"><?= count($s['attempts']) ?></td>
        <td class="num"><?= e(fmt_date($s['last'])) ?></td>
        <td><div class="btn-row">
          <?php foreach ($s['attempts'] as $i => $a): ?>
            <?php if ($a['status'] === 'submitted'): ?>
              <a class="btn btn-ghost btn-sm" href="<?= e(url('exam/result', ['id' => $a['id']])) ?>"><?= e('#' . ($i + 1) . ' · ' . ($test['mode'] === 'toefl' ? $a['score_toefl'] : $a['score_normal'])) ?></a>
            <?php else: ?>
              <span class="badge badge-warning"><?= e('#' . ($i + 1) . ' ' . t('tests.in_progress')) ?></span>
            <?php endif ?>
          <?php endforeach ?>
        </div></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php endif ?>

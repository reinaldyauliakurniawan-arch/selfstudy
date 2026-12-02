<?php
$lang = t_many([
    'report.col_student', 'report.col_avg', 'report.col_attendance', 'report.col_comment', 'report.col_certificate', 'report.col_status',
    'report.not_filled', 'report.lms_tip', 'report.err_score', 'report.err_attended', 'report.pasted', 'report.last_edit',
    'common.saving', 'common.saved', 'common.save_failed', 'report.release_text', 'report.release_none', 'report.trend_up', 'report.trend_down', 'report.trend_flat',
    'report.err_comment', 'report.changed_by_other',
]);
?>
<?php if (!$params): ?>
  <div class="alert alert-warning"><?= icon('alert') ?><span><?= e(t('report.no_params')) ?><?php if (is_admin()): ?> <a href="<?= e(url('programs/edit', ['id' => $class['program_id']])) ?>"><?= e(t('report.set_params')) ?></a><?php endif ?></span></div>
<?php elseif (!$reportRows): ?>
  <?= empty_state(t('classes.no_students')) ?>
<?php else: ?>
<div id="report-sheet" data-class="<?= (int) $class['id'] ?>" data-total="<?= (int) $class['total_sessions'] ?>"
  data-params="<?= e(json_encode($params)) ?>" data-rows="<?= e(json_encode($reportRows)) ?>" data-lang="<?= e(json_encode($lang)) ?>">
  <div class="sheet-toolbar">
    <p class="meta" style="margin:0"><span><?= e($class['program_name']) ?></span><span class="num"><?= e(fmt_period($class['period_start'], $class['period_end'])) ?></span><span class="num"><?= e(t('classes.sessions_n', ['n' => $class['total_sessions']])) ?></span></p>
    <span class="spacer"></span>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('reports/print', ['class_id' => $class['id'], 'kind' => 'reports'])) ?>"><?= icon('print') ?><?= e(t('report.print_reports')) ?></a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('reports/print', ['class_id' => $class['id'], 'kind' => 'certificates'])) ?>"><?= icon('print') ?><?= e(t('report.print_certs')) ?></a>
    <button class="btn btn-primary btn-sm" type="button" id="btn-release"><?= e(t('report.release')) ?></button>
  </div>
  <p class="hint"><?= e(t('report.sheet_hint')) ?></p>
  <div id="fill-grid"></div>
</div>

<aside class="side-panel" id="comment-panel" hidden aria-labelledby="cp-name" role="dialog" aria-modal="false">
  <header><h2 id="cp-name"></h2><button class="btn btn-ghost btn-sm btn-icon" type="button" id="cp-close" aria-label="<?= e(t('common.close')) ?>"><?= icon('x') ?></button></header>
  <div class="panel-body">
    <section aria-labelledby="cp-sum-t">
      <h3 id="cp-sum-t" class="small"><?= e(t('report.summary')) ?></h3>
      <dl class="kv" id="cp-summary"></dl>
    </section>
    <section>
      <div class="field">
        <label for="cp-text"><?= e(t('report.col_comment')) ?></label>
        <textarea id="cp-text" maxlength="1500" style="min-height:280px" aria-describedby="cp-hint cp-count"></textarea>
        <div class="counter" id="cp-count" aria-live="polite"></div>
        <p class="hint" id="cp-hint"><?= e(t('report.comment_hint')) ?></p>
        <p class="field-error" id="cp-err" hidden></p>
      </div>
    </section>
  </div>
  <footer>
    <div class="btn-row">
      <button class="btn btn-secondary" type="button" id="cp-prev"><?= icon('chevron-left') ?><?= e(t('report.prev_student')) ?></button>
      <button class="btn btn-secondary" type="button" id="cp-next"><?= e(t('report.next_student')) ?><?= icon('chevron-right') ?></button>
    </div>
    <div class="btn-row"><span class="save-state" id="cp-state" aria-live="polite"></span><button class="btn btn-primary" type="button" id="cp-save"><?= e(t('common.save')) ?></button></div>
  </footer>
</aside>

<dialog id="dlg-release" aria-labelledby="dlg-release-t"><form method="dialog">
  <div class="dialog-body"><h2 id="dlg-release-t"><?= e(t('report.release')) ?></h2><p id="dlg-release-text"></p></div>
  <div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-primary" value="ok" id="dlg-release-ok"><?= e(t('report.release')) ?></button></div>
</form></dialog>
<template id="summary-labels" data-attendance="<?= e(t('report.col_attendance')) ?>" data-tests="<?= e(t('report.sum_tests')) ?>" data-avg="<?= e(t('report.sum_avg')) ?>" data-trend="<?= e(t('report.sum_trend')) ?>" data-strong="<?= e(t('report.sum_strong')) ?>" data-weak="<?= e(t('report.sum_weak')) ?>"></template>
<?php endif ?>

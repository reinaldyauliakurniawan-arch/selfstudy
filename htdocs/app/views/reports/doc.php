<?php /** @var array $r report_document() */ ?>
<article class="doc">
  <header class="doc-head">
    <div>
      <h1><?= e(t('report.title')) ?></h1>
      <dl class="kv">
        <dt><?= e(t('report.student')) ?></dt><dd><?= e($r['student_name']) ?></dd>
        <dt><?= e(t('report.program')) ?></dt><dd><?= e($r['program_name']) ?></dd>
        <dt><?= e(t('report.class')) ?></dt><dd><?= e($r['class_name']) ?></dd>
        <dt><?= e(t('report.period')) ?></dt><dd><?= e(fmt_period($r['period_start'], $r['period_end'])) ?></dd>
        <dt><?= e(t(count($r['tutors']) > 1 ? 'report.tutors' : 'report.tutor')) ?></dt><dd><?= e(implode(', ', $r['tutors'])) ?></dd>
        <?php if ($r['issue_certificate'] && $r['certificate_number']): ?><dt><?= e(t('report.cert_no')) ?></dt><dd class="num"><?= e($r['certificate_number']) ?></dd><?php endif ?>
      </dl>
    </div>
    <?= logo_html('logo') ?>
  </header>

  <section aria-labelledby="cog-<?= (int) $r['id'] ?>">
    <h2 id="cog-<?= (int) $r['id'] ?>"><?= e(t('report.cognitive')) ?></h2>
    <table class="table">
      <colgroup><col class="c-param"><col class="c-score"><col class="c-level"><col></colgroup>
      <thead><tr><th><?= e(t('report.parameter')) ?></th><th class="num"><?= e(t('report.score')) ?></th><th><?= e(t('report.level')) ?></th><th><?= e(t('report.meaning')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($r['scores'] as $s): ?>
        <tr><td><?= e($s['param_name']) ?></td><td class="num"><?= (int) $s['score'] ?></td><td><?= e($s['band_label']) ?></td><td><?= e($s['band_meaning']) ?></td></tr>
      <?php endforeach ?>
      <?php if ($r['overall'] !== null): ?>
        <tr class="overall"><td><?= e(t('report.overall')) ?></td><td class="num"><?= (int) $r['overall'] ?></td><td><?= e($r['overall_band']['label']) ?></td><td><?= e($r['overall_band']['meaning']) ?></td></tr>
      <?php endif ?>
      </tbody>
    </table>
  </section>

  <section aria-labelledby="aff-<?= (int) $r['id'] ?>">
    <h2 id="aff-<?= (int) $r['id'] ?>"><?= e(t('report.affective')) ?></h2>
    <p class="comment"><?= e($r['affective_comment']) ?></p>
    <?php if ($r['comment_by_name']): ?><p class="muted small" style="margin-top:8px">— <?= e($r['comment_by_name']) ?></p><?php endif ?>
  </section>

  <section aria-labelledby="att-<?= (int) $r['id'] ?>">
    <h2 id="att-<?= (int) $r['id'] ?>"><?= e(t('report.attendance')) ?></h2>
    <?php $pct = $r['total_sessions'] ? (int) round($r['attended_sessions'] / $r['total_sessions'] * 100) : 0; ?>
    <p class="num"><?= e(t('report.sessions', ['n' => (int) $r['attended_sessions'], 'total' => (int) $r['total_sessions'], 'pct' => $pct])) ?></p>
    <div class="bar" role="img" aria-label="<?= e($pct . '%') ?>"><span style="width:<?= $pct ?>%"></span></div>
  </section>

  <?php if ($r['edited_after_release_at']): ?><p class="caption" style="margin-top:16px"><?= e(t('report.last_updated', ['date' => fmt_date_long($r['edited_after_release_at'])])) ?></p><?php endif ?>
</article>

<?php
$letters = ['A', 'B', 'C', 'D', 'E'];
$isToefl = $a['mode'] === 'toefl' && $a['kind'] === 'full';
$isStaff = role() !== 'student';
$total = (int) $a['correct_count'] + (int) $a['wrong_count'] + (int) $a['unanswered_count'];
?>
<p class="breadcrumb">
  <?php if ($isStaff): ?><a href="<?= e(url('progress/student', ['id' => $student['id']])) ?>"><?= e($student['name']) ?></a>
  <?php else: ?><a href="<?= e(url('exam/index')) ?>"><?= e(t('nav.tests')) ?></a><?php endif ?>
</p>
<div class="page-head">
  <div>
    <h1><?= e($a['title']) ?></h1>
    <p class="meta"><?php if ($isStaff): ?><span><?= e($student['name']) ?></span><?php endif ?><span class="num"><?= e(fmt_datetime($a['submitted_at'])) ?></span><?php if ($a['kind'] === 'retry'): ?><span class="badge badge-lime"><?= e(t('exam.retry_label')) ?></span><?php endif ?></p>
  </div>
</div>

<section class="card score-hero" aria-labelledby="score-title">
  <div>
    <h2 id="score-title" class="visually-hidden"><?= e(t('result.score')) ?></h2>
    <?php if ($a['kind'] === 'retry'): ?>
      <p class="score-big num"><?= (int) $a['correct_count'] ?> <small>/ <?= $total ?></small></p>
      <p class="muted"><?= e(t('result.retry_now_correct')) ?></p>
    <?php elseif ($isToefl): ?>
      <p class="score-big num"><?= (int) $a['score_toefl'] ?></p>
      <p><strong><?= e(t('result.toefl_label')) ?></strong></p>
      <p class="caption"><?= e(t('result.toefl_note')) ?></p>
    <?php else: ?>
      <p class="score-big num"><?= (int) $a['score_normal'] ?> <small>/ 100</small></p>
    <?php endif ?>
  </div>
  <div>
    <?php if ($isToefl): ?>
    <div class="grid grid-3" style="margin-bottom:16px">
      <?php foreach ($sectionScores as $ss): $sec = $sections[$ss['section_id']] ?? null; ?>
      <div class="stat"><span class="label"><?= e($sec['title'] ?? '') ?></span><span class="value"><?= (int) $ss['scaled'] ?></span><span class="caption num"><?= e(t('result.raw', ['raw' => $ss['raw'], 'n' => $ss['n']])) ?></span></div>
      <?php endforeach ?>
    </div>
    <?php elseif (count($sectionScores) > 1): ?>
    <div class="grid grid-3" style="margin-bottom:16px">
      <?php foreach ($sectionScores as $ss): $sec = $sections[$ss['section_id']] ?? null; ?>
      <div class="stat"><span class="label"><?= e($sec['title'] ?? '') ?></span><span class="value"><?= (int) $ss['score'] ?></span></div>
      <?php endforeach ?>
    </div>
    <?php endif ?>
    <dl class="kv">
      <dt><?= e(t('result.correct')) ?></dt><dd class="num"><?= (int) $a['correct_count'] ?></dd>
      <dt><?= e(t('result.wrong')) ?></dt><dd class="num"><?= (int) $a['wrong_count'] ?></dd>
      <dt><?= e(t('result.unanswered')) ?></dt><dd class="num"><?= (int) $a['unanswered_count'] ?></dd>
      <dt><?= e(t('result.duration')) ?></dt><dd class="num"><?= e(fmt_duration($a['duration_seconds'] === null ? null : (int) $a['duration_seconds'])) ?></dd>
    </dl>
  </div>
</section>

<?php if ($canRetry): ?>
<form method="post" action="<?= e(url('exam/retry')) ?>" class="section btn-row"><?= csrf_field() ?><input type="hidden" name="attempt_id" value="<?= (int) $a['id'] ?>">
  <button class="btn btn-primary" type="submit"><?= e(t('result.retry')) ?></button>
  <span class="hint"><?= e(t('result.retry_hint', ['n' => (int) $a['wrong_count'] + (int) $a['unanswered_count']])) ?></span>
</form>
<?php endif ?>

<?php if ($skills): ?>
<section class="section" aria-labelledby="sk-title">
  <h2 id="sk-title"><?= e(t('result.skills')) ?></h2>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th><?= e(t('q.skill_tag')) ?></th><th class="num"><?= e(t('result.correct_total')) ?></th><th class="num"><?= e(t('result.percent')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($skills as $s): ?>
        <tr><td><?= e($s['name']) ?></td><td class="num"><?= (int) $s['correct'] ?> / <?= (int) $s['total'] ?></td><td class="num"><?= (int) round($s['correct'] / max(1, $s['total']) * 100) ?>%</td></tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif ?>

<?php if ($showReview): ?>
<section class="section" aria-labelledby="rv-title" id="review">
  <div class="section-head">
    <h2 id="rv-title"><?= e(t('result.explanation')) ?></h2>
    <div class="btn-row" role="group" aria-label="<?= e(t('common.filter')) ?>" id="rv-filter">
      <?php foreach (['all' => 'common.all', 'bad' => 'result.wrong', 'ok' => 'result.correct', 'skip' => 'result.unanswered'] as $k => $lab): ?>
      <button class="btn btn-sm <?= $k === 'all' ? 'btn-primary' : 'btn-secondary' ?>" type="button" data-filter="<?= $k ?>" aria-pressed="<?= $k === 'all' ? 'true' : 'false' ?>"><?= e(t($lab)) ?></button>
      <?php endforeach ?>
    </div>
  </div>
  <?php $shownPassage = []; foreach ($items as $i => $it):
    $answered = $it['type'] === 'mc' ? $it['selected_option'] !== null : trim((string) $it['answer_text']) !== '';
    $state = !$answered ? 'skip' : ($it['is_correct'] ? 'ok' : 'bad');
    $snap = json_decode((string) $it['correct_snapshot'], true) ?: [];
    $opts = $snap['options'] ?? []; ?>
  <article class="review-item is-<?= $state ?>" data-state="<?= $state ?>" aria-labelledby="rv-q-<?= $i ?>">
    <div class="btn-row" style="justify-content:space-between">
      <h3 id="rv-q-<?= $i ?>" class="small" style="margin:0"><?= e(t('exam.question_n', ['n' => $i + 1, 'total' => count($items)])) ?></h3>
      <?= verdict_html($it['is_correct'] === null ? null : (int) $it['is_correct'], $answered) ?>
    </div>
    <?php if ($it['passage_id'] && isset($passages[$it['passage_id']])): $ps = $passages[$it['passage_id']]; ?>
      <details class="disclosure">
        <summary><?= icon('chevron-down') ?><?= e(t($ps['type'] === 'listening' ? 'passage.show_transcript' : 'passage.show')) ?><?= $ps['title'] ? ': ' . e($ps['title']) : '' ?></summary>
        <?php if ($ps['type'] === 'reading'): ?><div class="passage-text"><?= render_passage_lines((string) $ps['body_text']) ?></div>
        <?php else: require_once APP_DIR . '/lib/drive.php'; ?>
          <?= drive_player((string) $ps['drive_file_id'], $ps['title'] ?: t('passage.type_listening')) ?>
          <?php if ($ps['transcript']): ?><div class="rich" style="margin-top:12px"><?= render_text($ps['transcript']) ?></div><?php endif ?>
        <?php endif ?>
      </details>
    <?php endif ?>
    <div class="rich" style="margin-top:8px"><?= render_text($it['prompt']) ?></div>
    <dl class="answer-grid">
      <dt><?= e(t('result.your_answer')) ?></dt>
      <dd><?php if (!$answered): ?>—<?php elseif ($it['type'] === 'mc'): ?><?= e(($letters[(int) $it['selected_option']] ?? '?') . '. ' . ($opts[(int) $it['selected_option']] ?? '')) ?><?php else: ?><?= e($it['answer_text']) ?><?php endif ?></dd>
      <dt><?= e(t('result.correct_answer')) ?></dt>
      <dd><?php if ($it['type'] === 'mc'): $co = (int) ($snap['correct_option'] ?? 0); ?><?= e(($letters[$co] ?? '?') . '. ' . ($opts[$co] ?? '')) ?><?php else: ?><?= e(implode(' / ', $snap['accepted'] ?? [])) ?><?php endif ?></dd>
    </dl>
    <div class="explain rich"><?= render_text($it['explanation']) ?></div>
  </article>
  <?php endforeach ?>
</section>
<script>
(function () {
  const box = document.getElementById('rv-filter');
  box.addEventListener('click', (e) => {
    const b = e.target.closest('[data-filter]'); if (!b) return;
    box.querySelectorAll('[data-filter]').forEach((x) => { const on = x === b; x.setAttribute('aria-pressed', String(on)); x.classList.toggle('btn-primary', on); x.classList.toggle('btn-secondary', !on); });
    document.querySelectorAll('.review-item').forEach((it) => { it.hidden = b.dataset.filter !== 'all' && it.dataset.state !== b.dataset.filter; });
  });
})();
</script>
<?php elseif (!$isStaff): ?>
  <div class="alert alert-info section"><?= icon('info') ?><span><?= e(t('result.review_hidden')) ?></span></div>
<?php endif ?>

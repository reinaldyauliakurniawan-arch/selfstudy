<?php
$letters = ['A', 'B', 'C', 'D', 'E'];
$total = count($questions);
$isLastSection = !$isToefl || (int) $current['position'] >= $sectionCount;
$sectionLabel = $isToefl ? t('exam.section_of', ['n' => $current['position'], 'total' => $sectionCount, 'title' => $current['title']]) : ($a['kind'] === 'retry' ? t('exam.retry_label') : '');
$previewOf ??= 0;
if ($previewOf) {
    $sectionLabel = t('tests.preview_label');
}
// Section pill: first question index of each section on this page; sections not on this page (locked TOEFL ones) show as plain labels.
$firstIdx = [];
foreach ($questions as $i => $q) {
    $firstIdx[(int) $q['section_id']] ??= $i;
}
$answeredCount = 0;
foreach ($questions as $q) {
    $answeredCount += ($q['type'] === 'mc' ? $q['selected_option'] !== null : trim((string) $q['answer_text']) !== '') ? 1 : 0;
}
?>
<div id="exam" data-preview="<?= $previewOf ? 1 : 0 ?>" data-attempt="<?= (int) $a['id'] ?>" data-remaining="<?= $remaining === null ? '' : (int) $remaining ?>" data-toefl="<?= $isToefl ? 1 : 0 ?>"
  data-position="<?= $isToefl ? (int) $current['position'] : 0 ?>" data-last="<?= $isLastSection ? 1 : 0 ?>"
  data-lang="<?= e(json_encode(t_many(['common.saving', 'common.saved', 'common.save_failed', 'exam.time_left_10', 'exam.time_left_5', 'exam.time_left_1', 'exam.time_up', 'exam.flag', 'exam.unflag', 'exam.reading', 'exam.questions_tab', 'exam.offline', 'exam.answered_progress', 'exam.hide', 'exam.show']))) ?>">
<header class="exam-bar">
  <div class="exam-bar-inner">
    <div class="exam-brand">
      <span class="brand-dot" aria-hidden="true"></span>
      <div class="exam-title">
        <strong><?= e($a['title']) ?></strong>
        <?php if ($sectionLabel): ?><span><?= e($sectionLabel) ?></span><?php endif ?>
      </div>
      <span class="exam-sep" aria-hidden="true"></span>
      <?php if ($previewOf): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('tests/edit', ['id' => $previewOf])) ?>"><?= icon('x') ?><span><?= e(t('tests.preview_close')) ?></span></a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('exam/index')) ?>"><?= icon('logout') ?><span class="hide-sm"><?= e(t('exam.exit')) ?></span></a>
      <?php endif ?>
    </div>
    <?php if (count($sectionTitles) > 1): ?>
    <nav class="seg" aria-label="<?= e(t('exam.sections')) ?>">
      <?php foreach ($sectionTitles as $sid => $title): ?>
        <?php if (isset($firstIdx[$sid])): ?>
          <button type="button" data-go-section="<?= (int) $sid ?>" data-go="<?= $firstIdx[$sid] ?>"><?= e($title) ?></button>
        <?php else: ?>
          <span class="seg-off"><?= e($title) ?></span>
        <?php endif ?>
      <?php endforeach ?>
    </nav>
    <?php endif ?>
    <div class="exam-tools">
      <span class="save-state" id="save-state" aria-live="polite"></span>
      <?php if ($remaining !== null): ?>
        <span class="pill timer" id="timer" role="timer" aria-label="<?= e(t('exam.time_left')) ?>"><?= icon('clock') ?><span id="timer-text" class="num">--:--</span></span>
        <span class="visually-hidden" id="timer-live" aria-live="polite"></span>
      <?php endif ?>
      <span class="pill num" aria-hidden="true"><?= icon('grid') ?><span id="q-counter">1 / <?= $total ?></span></span>
      <button type="button" class="chip-btn bar-toggle" id="bar-toggle" aria-expanded="true" aria-label="<?= e(t('exam.bar_hide')) ?>" data-label-hide="<?= e(t('exam.bar_hide')) ?>" data-label-show="<?= e(t('exam.bar_show')) ?>"><?= icon('chevron-down') ?></button>
      <?php if ($previewOf): ?>
      <?php elseif ($isToefl && !$isLastSection): ?>
        <button class="btn btn-primary btn-sm" type="button" id="btn-finish"><?= e(t('exam.finish_section')) ?></button>
      <?php else: ?>
        <button class="btn btn-primary btn-sm" type="button" id="btn-submit"><?= e(t('exam.submit')) ?></button>
      <?php endif ?>
    </div>
  </div>
  <div class="time-banner" id="time-banner" hidden role="alert"><?= icon('alert') ?><span><?= e(t('exam.one_minute')) ?></span></div>
</header>

<div class="exam-layout">
  <aside class="exam-side" aria-labelledby="qnav-title">
    <div class="exam-side-head">
      <h2 id="qnav-title"><?= e(t('exam.navigator')) ?></h2>
      <button type="button" class="chip-btn" id="qnav-toggle" aria-expanded="true" aria-controls="qnav-body"><?= e(t('exam.hide')) ?></button>
    </div>
    <div id="qnav-body">
      <div class="qnav" id="qnav">
        <?php foreach ($questions as $i => $q):
          $answered = $q['type'] === 'mc' ? $q['selected_option'] !== null : trim((string) $q['answer_text']) !== ''; ?>
        <button type="button" data-go="<?= $i ?>" class="<?= $answered ? 'answered' : '' ?>" aria-label="<?= e(t('exam.go_question', ['n' => $i + 1])) ?>"><?= $i + 1 ?></button>
        <?php endforeach ?>
      </div>
      <ul class="qnav-legend">
        <li><span class="sw answered"></span><?= e(t('exam.legend_answered')) ?></li>
        <li><span class="sw now"></span><?= e(t('exam.legend_current')) ?></li>
        <li><span class="sw flagged"></span><?= e(t('exam.legend_flagged')) ?></li>
      </ul>
    </div>
  </aside>

  <div class="exam-content">
    <?php $listening = array_values(array_filter($passages, fn($p) => $p['type'] === 'listening')); if ($listening): require_once APP_DIR . '/lib/drive.php'; ?>
    <div class="audio-stack" id="island" hidden>
      <?php foreach ($listening as $li => $p): ?>
      <article class="xcard audio-card" data-island="<?= (int) $p['id'] ?>" hidden>
        <header class="audio-head">
          <div>
            <p class="eyebrow"><?= e(t('passage.type_listening')) ?></p>
            <h2><?= e($p['title'] ?: t('passage.type_listening')) ?></h2>
          </div>
          <div class="audio-tools">
            <span class="pill"><?= icon('audio') ?><span><?= e(t('exam.track_of', ['n' => $li + 1, 'total' => count($listening)])) ?></span></span>
            <button type="button" class="chip-btn" data-audio-toggle aria-expanded="true" aria-controls="audio-box-<?= (int) $p['id'] ?>"><?= e(t('exam.hide')) ?></button>
          </div>
        </header>
        <div class="audio-box" id="audio-box-<?= (int) $p['id'] ?>"><?= drive_player((string) $p['drive_file_id'], $p['title'] ?: t('passage.type_listening')) ?></div>
      </article>
      <?php endforeach ?>
    </div>
    <?php endif ?>
    <div class="tabs pane-tabs" role="tablist" id="pane-tabs" hidden>
      <button type="button" role="tab" id="tab-passage" aria-controls="pane-passage" aria-selected="false"><?= e(t('exam.reading')) ?></button>
      <button type="button" role="tab" id="tab-questions" aria-controls="pane-questions" aria-selected="true"><?= e(t('exam.questions_tab')) ?></button>
    </div>
    <div class="split" id="split">
      <div class="pane pane-passage" id="pane-passage" role="tabpanel" aria-labelledby="tab-passage" hidden>
        <?php foreach ($passages as $p): if ($p['type'] !== 'reading') continue; ?>
        <section class="xcard" data-passage="<?= (int) $p['id'] ?>" hidden aria-label="<?= e($p['title'] ?: t('passage.type_reading')) ?>">
          <p class="eyebrow"><?= e(t('passage.type_reading')) ?></p>
          <?php if ($p['title']): ?><h2><?= e($p['title']) ?></h2><?php endif ?>
          <div class="passage-text"><?= render_passage_lines((string) $p['body_text']) ?></div>
        </section>
        <?php endforeach ?>
      </div>
      <div class="pane exam-main" id="pane-questions" role="tabpanel" aria-labelledby="tab-questions">
        <?php foreach ($questions as $i => $q): $n = $i + 1; $opts = json_decode((string) $q['options'], true) ?: []; ?>
        <section class="qcard xcard" data-q="<?= (int) $q['question_id'] ?>" data-idx="<?= $i ?>" data-section="<?= (int) $q['section_id'] ?>" data-type="<?= e($q['type']) ?>" data-passage="<?= (int) $q['passage_id'] ?>" data-flag="<?= (int) $q['is_flagged'] ?>" hidden aria-labelledby="qn-<?= $n ?>">
          <?php if (!$isToefl && count($sectionTitles) > 1): ?><p class="eyebrow"><?= e($sectionTitles[$q['section_id']] ?? '') ?></p><?php endif ?>
          <div class="qcard-head">
            <h2 class="qnum" id="qn-<?= $n ?>"><?= e(t('exam.question_n', ['n' => $n, 'total' => $total])) ?></h2>
            <button class="chip-btn flag-btn" type="button" data-flag-btn aria-pressed="<?= $q['is_flagged'] ? 'true' : 'false' ?>"><?= icon('flag') ?><span><?= e(t('exam.flag')) ?></span></button>
          </div>
          <?php if ($q['type'] === 'mc'): ?>
            <fieldset>
              <legend class="prompt rich"><?= render_text($q['prompt']) ?></legend>
              <div class="opts">
                <?php foreach ($opts as $oi => $o): ?>
                <label class="opt"><input type="radio" name="q<?= (int) $q['question_id'] ?>" value="<?= $oi ?>"<?= $q['selected_option'] !== null && (int) $q['selected_option'] === $oi ? ' checked' : '' ?>><span class="letter"><?= $letters[$oi] ?></span><span><?= e($o) ?></span></label>
                <?php endforeach ?>
              </div>
            </fieldset>
          <?php else: ?>
            <div class="prompt rich" id="qp-<?= $n ?>"><?= render_text($q['prompt']) ?></div>
            <div class="field" style="max-width:420px">
              <label for="qa-<?= $n ?>"><?= e(t('exam.your_answer')) ?></label>
              <input type="text" id="qa-<?= $n ?>" name="q<?= (int) $q['question_id'] ?>" maxlength="200" value="<?= e($q['answer_text']) ?>" autocomplete="off" spellcheck="false" aria-describedby="qp-<?= $n ?>">
            </div>
          <?php endif ?>
        </section>
        <?php endforeach ?>
        <p class="hint keys-hint"><?= e(t('exam.keys_hint')) ?></p>
      </div>
    </div>
  </div>
</div>

<footer class="exam-footer">
  <div class="exam-footer-inner">
    <button class="btn btn-secondary" type="button" id="btn-prev"><?= icon('chevron-left') ?><?= e(t('common.prev')) ?></button>
    <div class="exam-progress">
      <div class="bar" aria-hidden="true"><span id="progress-fill" style="width:<?= $total ? round($answeredCount / $total * 100) : 0 ?>%"></span></div>
      <span class="caption num" id="progress-text"><?= e(t('exam.answered_progress', ['n' => $answeredCount, 'total' => $total])) ?></span>
    </div>
    <button class="btn btn-primary" type="button" id="btn-next"><?= e(t('common.next')) ?><?= icon('chevron-right') ?></button>
  </div>
</footer>

<dialog id="dlg-submit" aria-labelledby="dlg-submit-t"><form method="dialog">
  <div class="dialog-body"><h2 id="dlg-submit-t"><?= e(t($isToefl && !$isLastSection ? 'exam.finish_title' : 'exam.submit_title')) ?></h2><p id="dlg-submit-text" data-tpl="<?= e(t('exam.submit_summary')) ?>"></p><p class="muted"><?= e(t($isToefl && !$isLastSection ? 'exam.finish_note' : 'exam.submit_note')) ?></p></div>
  <div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('exam.keep_working')) ?></button><button class="btn btn-primary" value="ok"><?= e(t($isToefl && !$isLastSection ? 'exam.finish_section' : 'exam.submit')) ?></button></div>
</form></dialog>
<dialog id="dlg-closed" aria-labelledby="dlg-closed-t"><form method="dialog">
  <div class="dialog-body"><h2 id="dlg-closed-t"><?= e(t('exam.closed_title')) ?></h2><p id="dlg-closed-text"></p></div>
  <div class="dialog-actions"><button class="btn btn-primary" value="ok"><?= e(t('exam.see_result')) ?></button></div>
</form></dialog>
</div>

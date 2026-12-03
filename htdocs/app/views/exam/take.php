<?php
$letters = ['A', 'B', 'C', 'D', 'E'];
$total = count($questions);
$isLastSection = !$isToefl || (int) $current['position'] >= $sectionCount;
$sectionLabel = $isToefl ? t('exam.section_of', ['n' => $current['position'], 'total' => $sectionCount, 'title' => $current['title']]) : ($a['kind'] === 'retry' ? t('exam.retry_label') : '');
$previewOf ??= 0;
if ($previewOf) {
    $sectionLabel = t('tests.preview_label');
}
?>
<div id="exam" data-preview="<?= $previewOf ? 1 : 0 ?>" data-attempt="<?= (int) $a['id'] ?>" data-remaining="<?= $remaining === null ? '' : (int) $remaining ?>" data-toefl="<?= $isToefl ? 1 : 0 ?>"
  data-position="<?= $isToefl ? (int) $current['position'] : 0 ?>" data-last="<?= $isLastSection ? 1 : 0 ?>"
  data-lang="<?= e(json_encode(t_many(['common.saving', 'common.saved', 'common.save_failed', 'exam.time_left_10', 'exam.time_left_5', 'exam.time_left_1', 'exam.time_up', 'exam.flag', 'exam.unflag', 'exam.reading', 'exam.questions_tab', 'exam.offline']))) ?>">
<header class="exam-bar">
  <div class="exam-bar-inner">
    <div class="exam-title">
      <strong><?= e($a['title']) ?></strong>
      <?php if ($sectionLabel): ?><span><?= e($sectionLabel) ?></span><?php endif ?>
    </div>
    <?php if ($remaining !== null): ?>
      <span class="timer" id="timer" role="timer" aria-label="<?= e(t('exam.time_left')) ?>"><?= icon('clock') ?><span id="timer-text" class="num">--:--</span></span>
      <span class="visually-hidden" id="timer-live" aria-live="polite"></span>
    <?php endif ?>
    <span class="save-state" id="save-state" aria-live="polite"></span>
    <?php if ($previewOf): ?>
      <a class="btn btn-primary" href="<?= e(url('tests/edit', ['id' => $previewOf])) ?>"><?= e(t('tests.preview_close')) ?></a>
    <?php elseif ($isToefl && !$isLastSection): ?>
      <button class="btn btn-primary" type="button" id="btn-finish"><?= e(t('exam.finish_section')) ?></button>
    <?php else: ?>
      <button class="btn btn-primary" type="button" id="btn-submit"><?= e(t('exam.submit')) ?></button>
    <?php endif ?>
  </div>
  <div class="time-banner" id="time-banner" hidden role="alert"><?= icon('alert') ?><span><?= e(t('exam.one_minute')) ?></span></div>
</header>

<div class="exam-layout">
  <div>
    <div class="tabs pane-tabs" role="tablist" id="pane-tabs" hidden>
      <button type="button" role="tab" id="tab-passage" aria-controls="pane-passage" aria-selected="false"><?= e(t('exam.reading')) ?></button>
      <button type="button" role="tab" id="tab-questions" aria-controls="pane-questions" aria-selected="true"><?= e(t('exam.questions_tab')) ?></button>
    </div>
    <div class="split" id="split">
      <div class="pane pane-passage" id="pane-passage" role="tabpanel" aria-labelledby="tab-passage" hidden>
        <?php foreach ($passages as $p): ?>
        <section data-passage="<?= (int) $p['id'] ?>" hidden aria-label="<?= e($p['title'] ?: t('passage.type_' . $p['type'])) ?>">
          <?php if ($p['title']): ?><h2><?= e($p['title']) ?></h2><?php endif ?>
          <?php if ($p['type'] === 'reading'): ?>
            <div class="passage-text"><?= render_passage_lines((string) $p['body_text']) ?></div>
          <?php else: require_once APP_DIR . '/lib/drive.php'; ?>
            <?= drive_player((string) $p['drive_file_id'], $p['title'] ?: t('passage.type_listening')) ?>
          <?php endif ?>
        </section>
        <?php endforeach ?>
      </div>
      <div class="pane exam-main" id="pane-questions" role="tabpanel" aria-labelledby="tab-questions">
        <?php $prevSection = null; foreach ($questions as $i => $q): $n = $i + 1; $opts = json_decode((string) $q['options'], true) ?: []; ?>
        <section class="qcard" data-q="<?= (int) $q['question_id'] ?>" data-idx="<?= $i ?>" data-type="<?= e($q['type']) ?>" data-passage="<?= (int) $q['passage_id'] ?>" data-flag="<?= (int) $q['is_flagged'] ?>" hidden aria-labelledby="qn-<?= $n ?>">
          <?php if (!$isToefl && count($sectionTitles) > 1): ?><p class="caption"><?= e($sectionTitles[$q['section_id']] ?? '') ?></p><?php endif ?>
          <h2 class="qnum" id="qn-<?= $n ?>"><?= e(t('exam.question_n', ['n' => $n, 'total' => $total])) ?></h2>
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
          <div class="exam-foot">
            <button class="btn btn-ghost" type="button" data-flag-btn aria-pressed="<?= $q['is_flagged'] ? 'true' : 'false' ?>"><?= icon('flag') ?><span><?= e(t('exam.flag')) ?></span></button>
            <div class="btn-row">
              <button class="btn btn-secondary" type="button" data-prev<?= $i === 0 ? ' disabled' : '' ?>><?= icon('chevron-left') ?><?= e(t('common.prev')) ?></button>
              <button class="btn btn-secondary" type="button" data-next<?= $i === $total - 1 ? ' disabled' : '' ?>><?= e(t('common.next')) ?><?= icon('chevron-right') ?></button>
            </div>
          </div>
        </section>
        <?php endforeach ?>
        <p class="hint keys-hint" style="margin-top:24px"><?= e(t('exam.keys_hint')) ?></p>
      </div>
    </div>
  </div>
  <aside class="exam-side" aria-labelledby="qnav-title">
    <h2 class="small" id="qnav-title" style="font-size:14px"><?= e(t('exam.navigator')) ?></h2>
    <div class="qnav" id="qnav">
      <?php foreach ($questions as $i => $q):
        $answered = $q['type'] === 'mc' ? $q['selected_option'] !== null : trim((string) $q['answer_text']) !== ''; ?>
      <button type="button" data-go="<?= $i ?>" class="<?= $answered ? 'answered' : '' ?>" aria-label="<?= e(t('exam.go_question', ['n' => $i + 1])) ?>"><?= $i + 1 ?></button>
      <?php endforeach ?>
    </div>
    <ul class="qnav-legend">
      <li><span class="sw"></span><?= e(t('exam.legend_unanswered')) ?></li>
      <li><span class="sw answered"></span><?= e(t('exam.legend_answered')) ?></li>
      <li><?= icon('flag') ?> <?= e(t('exam.legend_flagged')) ?></li>
    </ul>
  </aside>
</div>

<dialog id="dlg-submit" aria-labelledby="dlg-submit-t"><form method="dialog">
  <div class="dialog-body"><h2 id="dlg-submit-t"><?= e(t($isToefl && !$isLastSection ? 'exam.finish_title' : 'exam.submit_title')) ?></h2><p id="dlg-submit-text" data-tpl="<?= e(t('exam.submit_summary')) ?>"></p><p class="muted"><?= e(t($isToefl && !$isLastSection ? 'exam.finish_note' : 'exam.submit_note')) ?></p></div>
  <div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('exam.keep_working')) ?></button><button class="btn btn-primary" value="ok"><?= e(t($isToefl && !$isLastSection ? 'exam.finish_section' : 'exam.submit')) ?></button></div>
</form></dialog>
<dialog id="dlg-closed" aria-labelledby="dlg-closed-t"><form method="dialog">
  <div class="dialog-body"><h2 id="dlg-closed-t"><?= e(t('exam.closed_title')) ?></h2><p id="dlg-closed-text"></p></div>
  <div class="dialog-actions"><button class="btn btn-primary" value="ok"><?= e(t('exam.see_result')) ?></button></div>
</form></dialog>
</div>

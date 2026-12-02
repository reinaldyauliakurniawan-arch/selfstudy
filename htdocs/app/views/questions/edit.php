<?php
$id = (int) $q['id'];
$err = fn($k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="q-' . $k . '-err"' : '';
$msg = fn($k) => isset($errors[$k]) ? '<p class="field-error" id="q-' . $k . '-err">' . icon('alert') . e($errors[$k]) . '</p>' : '';
$dis = $canEdit ? '' : ' disabled';
$letters = ['A', 'B', 'C', 'D', 'E'];
?>
<p class="breadcrumb"><a href="<?= e(url('questions/index')) ?>"><?= e(t('nav.question_bank')) ?></a></p>
<div class="page-head">
  <div><h1><?= e($id ? t('q.edit_title', ['id' => $id]) : t('q.new')) ?></h1><?php if (!$canEdit): ?><p><?= e(t('q.readonly')) ?></p><?php endif ?></div>
</div>

<?php if ($q['used'] > 0): ?>
  <div class="alert alert-warning"><?= icon('alert') ?><span><?= e(t('q.used_warning', ['n' => $q['used']])) ?></span></div>
<?php endif ?>
<?php if ($errors): ?>
  <div class="alert alert-error" role="alert"><?= icon('alert') ?><span><?= e(t('error.422')) ?></span></div>
<?php endif ?>

<div class="editor">
<form method="post" action="<?= e(url('questions/save')) ?>" id="q-form" class="card" novalidate data-preview-form>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <fieldset<?= $dis ?>>
    <fieldset>
      <legend><?= e(t('q.type')) ?></legend>
      <div class="btn-row">
        <?php foreach (['mc', 'fill'] as $tp): ?>
        <label class="check"><input type="radio" name="type" value="<?= $tp ?>"<?= $q['type'] === $tp ? ' checked' : '' ?><?= $q['in_attempts'] && $q['type'] !== $tp ? ' disabled' : '' ?>> <?= e(t('q.type_' . $tp)) ?></label>
        <?php endforeach ?>
      </div>
      <?php if ($q['in_attempts']): ?><p class="hint"><?= e(t('q.type_locked_hint')) ?></p><?php endif ?>
      <?= $msg('type') ?>
    </fieldset>

    <div class="field">
      <label for="q-passage"><?= e(t('q.passage')) ?> <span class="muted">(<?= e(t('common.optional')) ?>)</span></label>
      <select id="q-passage" name="passage_id"<?= $err('passage_id') ?>>
        <option value=""><?= e(t('q.passage_none')) ?></option>
        <?php foreach ($passages as $ps): ?><option value="<?= (int) $ps['id'] ?>"<?= (int) $q['passage_id'] === (int) $ps['id'] ? ' selected' : '' ?>><?= e(t('passage.type_' . $ps['type']) . ': ' . $ps['label']) ?></option><?php endforeach ?>
      </select>
      <?= $msg('passage_id') ?>
    </div>

    <div class="field">
      <label for="q-prompt"><?= e(t('q.prompt')) ?></label>
      <textarea id="q-prompt" name="prompt" maxlength="5000" data-preview="prompt" aria-describedby="q-format-hint<?= isset($errors['prompt']) ? ' q-prompt-err' : '' ?>"<?= isset($errors['prompt']) ? ' aria-invalid="true"' : '' ?>><?= e($q['prompt']) ?></textarea>
      <p class="hint" id="q-format-hint"><?= e(t('q.format_hint')) ?></p>
      <?= $msg('prompt') ?>
    </div>

    <fieldset data-for-type="mc">
      <legend><?= e(t('q.options')) ?></legend>
      <p class="hint"><?= e(t('q.options_hint')) ?></p>
      <div id="opt-list">
        <?php foreach ($q['options'] as $i => $o): ?>
        <div class="option-row">
          <input type="radio" name="correct" value="<?= $i ?>" id="q-correct-<?= $i ?>"<?= $q['correct_option'] !== null && (int) $q['correct_option'] === $i ? ' checked' : '' ?> aria-label="<?= e(t('q.mark_correct', ['letter' => $letters[$i]])) ?>">
          <span class="letter" aria-hidden="true"><?= $letters[$i] ?></span>
          <input type="text" name="options[]" value="<?= e($o) ?>" maxlength="500" aria-label="<?= e(t('q.option_label', ['letter' => $letters[$i]])) ?>" data-preview="option">
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-remove-opt aria-label="<?= e(t('q.remove_option', ['letter' => $letters[$i]])) ?>"><?= icon('x') ?></button>
        </div>
        <?php endforeach ?>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" id="add-opt"><?= icon('plus') ?><?= e(t('q.add_option')) ?></button>
      <?= $msg('options') ?><?= $msg('correct') ?>
    </fieldset>

    <fieldset data-for-type="fill">
      <legend><?= e(t('q.accepted')) ?></legend>
      <p class="hint"><?= e(t('q.accepted_hint')) ?></p>
      <div id="acc-list">
        <?php foreach ($q['accepted_answers'] as $i => $a): ?>
        <div class="option-row" style="grid-template-columns:1fr auto">
          <input type="text" name="accepted[]" value="<?= e($a) ?>" maxlength="200" aria-label="<?= e(t('q.accepted_n', ['n' => $i + 1])) ?>">
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-remove-acc aria-label="<?= e(t('common.remove')) ?>"><?= icon('x') ?></button>
        </div>
        <?php endforeach ?>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" id="add-acc"><?= icon('plus') ?><?= e(t('q.add_accepted')) ?></button>
      <?= $msg('accepted') ?>
    </fieldset>

    <div class="field">
      <label for="q-expl"><?= e(t('q.explanation')) ?></label>
      <textarea id="q-expl" name="explanation" maxlength="3000" data-count="3000" data-min="10" data-preview="explanation"<?= $err('explanation') ?>><?= e($q['explanation']) ?></textarea>
      <?= $msg('explanation') ?>
    </div>

    <div class="form-grid cols-2">
      <div class="field">
        <label for="q-tags-input"><?= e(t('q.skill_tags')) ?></label>
        <div class="tag-input" data-tags data-create="1" data-max="3"><input type="hidden" name="tags" value="<?= e(implode(',', $q['tags'])) ?>"><input type="text" id="q-tags-input" autocomplete="off" placeholder="<?= e(t('q.tags_ph')) ?>" aria-describedby="q-tags-hint<?= isset($errors['tags']) ? ' q-tags-err' : '' ?>"></div>
        <p class="hint" id="q-tags-hint"><?= e(t('q.tags_hint')) ?></p>
        <?= $msg('tags') ?>
      </div>
      <div class="field">
        <label for="q-points"><?= e(t('q.points')) ?></label>
        <input type="number" id="q-points" name="points" min="1" max="5" value="<?= (int) $q['points'] ?>" aria-describedby="q-points-hint"<?= $err('points') ?>>
        <p class="hint" id="q-points-hint"><?= e(t('q.points_hint')) ?></p>
        <?= $msg('points') ?>
      </div>
    </div>
  </fieldset>

  <?php if ($canEdit): ?>
  <div class="btn-row" style="margin-top:8px">
    <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button>
    <button class="btn btn-secondary" type="submit" name="save_new" value="1"><?= e(t('q.save_new')) ?></button>
  </div>
  <?php endif ?>
</form>

<aside class="preview" aria-labelledby="pv-title">
  <span class="label" id="pv-title"><?= e(t('q.preview')) ?></span>
  <div class="qcard">
    <div class="prompt rich" id="pv-prompt"><?= render_text($q['prompt']) ?></div>
    <div class="opts" id="pv-options" data-for-type="mc"></div>
    <div data-for-type="fill"><div class="field"><span class="label"><?= e(t('exam.your_answer')) ?></span><input type="text" disabled aria-label="<?= e(t('exam.your_answer')) ?>"></div></div>
    <h3 style="margin-top:24px"><?= e(t('result.explanation')) ?></h3>
    <div class="explain rich" id="pv-explanation"><?= render_text($q['explanation']) ?></div>
  </div>
</aside>
</div>

<?php if ($id && $canEdit): ?>
<form method="post" action="<?= e(url('questions/remove')) ?>" data-confirm="del-q" class="section"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?><?= e(t($q['in_attempts'] ? 'q.archive' : 'q.delete')) ?></button>
</form>
<dialog id="del-q" aria-labelledby="del-q-t"><form method="dialog"><div class="dialog-body"><h2 id="del-q-t"><?= e(t($q['in_attempts'] ? 'q.archive' : 'q.delete')) ?></h2><p><?= e(t($q['in_attempts'] ? 'q.archive_confirm' : 'q.delete_confirm')) ?></p></div><div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-danger" value="ok"><?= e(t($q['in_attempts'] ? 'q.archive' : 'common.delete')) ?></button></div></form></dialog>
<?php endif ?>
<template id="tpl-lang" data-option="<?= e(t('q.option_label', ['letter' => '{L}'])) ?>" data-correct="<?= e(t('q.mark_correct', ['letter' => '{L}'])) ?>" data-remove="<?= e(t('q.remove_option', ['letter' => '{L}'])) ?>" data-accepted="<?= e(t('q.accepted_n', ['n' => '{N}'])) ?>"></template>

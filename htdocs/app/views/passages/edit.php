<?php
$id = (int) $p['id'];
$err = fn($k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="p-' . $k . '-err"' : '';
$msg = fn($k) => isset($errors[$k]) ? '<p class="field-error" id="p-' . $k . '-err">' . icon('alert') . e($errors[$k]) . '</p>' : '';
?>
<p class="breadcrumb"><a href="<?= e(url('questions/index')) ?>"><?= e(t('nav.question_bank')) ?></a></p>
<div class="page-head"><div><h1><?= e($id ? ($p['title'] ?: t('passage.edit_title')) : t('passage.new')) ?></h1><?php if (!$canEdit): ?><p><?= e(t('q.readonly')) ?></p><?php endif ?></div></div>

<div class="editor">
<form method="post" action="<?= e(url('passages/save')) ?>" class="card" novalidate data-preview-form>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <fieldset<?= $canEdit ? '' : ' disabled' ?>>
    <fieldset>
      <legend><?= e(t('passage.type')) ?></legend>
      <div class="btn-row">
        <?php foreach (['reading', 'listening'] as $tp): ?>
        <label class="check"><input type="radio" name="type" value="<?= $tp ?>"<?= $p['type'] === $tp ? ' checked' : '' ?>> <?= e(t('passage.type_' . $tp)) ?></label>
        <?php endforeach ?>
      </div>
    </fieldset>
    <div class="field"><label for="p-title"><?= e(t('passage.title')) ?> <span class="muted">(<?= e(t('common.optional')) ?>)</span></label><input type="text" id="p-title" name="title" maxlength="200" value="<?= e($p['title']) ?>"<?= $err('title') ?>><?= $msg('title') ?></div>

    <div class="field" data-for-type="reading">
      <label for="p-body"><?= e(t('passage.body')) ?></label>
      <textarea id="p-body" name="body_text" maxlength="10000" data-count="10000" data-preview="body" data-lines="1" style="min-height:280px"<?= $err('body_text') ?>><?= e($p['body_text']) ?></textarea>
      <p class="hint"><?= e(t('passage.body_hint')) ?></p>
      <?= $msg('body_text') ?>
    </div>

    <div data-for-type="listening">
      <div class="field">
        <label for="p-drive"><?= e(t('passage.drive')) ?></label>
        <input type="url" id="p-drive" name="drive_url" value="<?= e($p['drive_url']) ?>" data-drive data-title="<?= e(t('passage.audio_title', ['title' => $p['title'] ?: t('passage.type_listening')])) ?>" placeholder="https://drive.google.com/file/d/…/view?usp=sharing" aria-describedby="p-drive-hint drive-err<?= isset($errors['drive_url']) ? ' p-drive_url-err' : '' ?>">
        <p class="hint" id="p-drive-hint"><?= e(t('passage.drive_hint')) ?></p>
        <p class="field-error" id="drive-err" hidden><?= icon('alert') ?><?= e(t('passage.err_drive')) ?></p>
        <?= $msg('drive_url') ?>
      </div>
      <div class="field">
        <label for="p-transcript"><?= e(t('passage.transcript')) ?> <span class="muted">(<?= e(t('common.optional')) ?>)</span></label>
        <textarea id="p-transcript" name="transcript" maxlength="10000" aria-describedby="p-tr-hint"><?= e($p['transcript']) ?></textarea>
        <p class="hint" id="p-tr-hint"><?= e(t('passage.transcript_hint')) ?></p>
        <?= $msg('transcript') ?>
      </div>
    </div>
  </fieldset>
  <?php if ($canEdit): ?><button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button><?php endif ?>
</form>

<aside class="preview" aria-labelledby="pv-title">
  <span class="label" id="pv-title"><?= e(t('q.preview')) ?></span>
  <div data-for-type="reading"><div class="passage-text" id="pv-body"><?= render_passage_lines((string) $p['body_text']) ?></div></div>
  <div data-for-type="listening"><div id="pv-drive"></div></div>
</aside>
</div>

<?php if ($id): ?>
<section class="section" aria-labelledby="pq-title">
  <div class="section-head">
    <h2 id="pq-title"><?= e(t('passage.questions', ['n' => count($questions)])) ?></h2>
    <a class="btn btn-primary btn-sm" href="<?= e(url('questions/edit', ['passage_id' => $id])) ?>"><?= icon('plus') ?><?= e(t('passage.add_question')) ?></a>
  </div>
  <?php if (!$questions): ?>
    <?= empty_state(t('passage.no_questions')) ?>
  <?php else: ?>
  <ol class="sq-list">
    <?php foreach ($questions as $i => $qq): ?>
    <li><span class="pos"><?= $i + 1 ?></span><span class="txt"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', $qq['prompt']), 0, 120, '…')) ?><?= $qq['is_archived'] ? ' · ' . e(t('q.archived_badge')) : '' ?></span><a class="btn btn-ghost btn-sm" href="<?= e(url('questions/edit', ['id' => $qq['id']])) ?>"><?= e(t('common.open')) ?></a></li>
    <?php endforeach ?>
  </ol>
  <?php endif ?>
  <?php if ($canEdit): ?>
  <form method="post" action="<?= e(url('passages/delete')) ?>" class="section" data-confirm="del-p"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <button class="btn btn-ghost btn-sm" type="submit"<?= $questions ? ' disabled aria-describedby="del-p-why"' : '' ?>><?= icon('trash') ?><?= e(t('passage.delete')) ?></button>
    <?php if ($questions): ?><p class="hint" id="del-p-why"><?= e(t('passage.err_in_use', ['n' => count($questions)])) ?></p><?php endif ?>
  </form>
  <dialog id="del-p" aria-labelledby="del-p-t"><form method="dialog"><div class="dialog-body"><h2 id="del-p-t"><?= e(t('passage.delete')) ?></h2><p><?= e(t('passage.delete_confirm')) ?></p></div><div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-danger" value="ok"><?= e(t('common.delete')) ?></button></div></form></dialog>
  <?php endif ?>
</section>
<?php endif ?>
<template id="tpl-lang"></template>

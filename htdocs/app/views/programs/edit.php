<?php
$id = (int) $program['id'];
$err = fn($k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="p-' . $k . '-err"' : '';
$errMsg = fn($k) => isset($errors[$k]) ? '<p class="field-error" id="p-' . $k . '-err">' . e($errors[$k]) . '</p>' : '';
?>
<p class="breadcrumb"><a href="<?= e(url('programs/index')) ?>"><?= e(t('nav.programs')) ?></a></p>
<div class="page-head"><div><h1><?= e($id ? $program['name'] : t('programs.new')) ?></h1></div></div>

<section class="card" aria-labelledby="pd-title">
  <h2 id="pd-title"><?= e(t('programs.details')) ?></h2>
  <form method="post" action="<?= e(url('programs/save')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid cols-2">
      <div class="field"><label for="p-name"><?= e(t('programs.name')) ?></label><input type="text" id="p-name" name="name" maxlength="100" value="<?= e($program['name']) ?>" required<?= $err('name') ?>><?= $errMsg('name') ?></div>
      <div class="field"><label for="p-code"><?= e(t('programs.code')) ?></label><input type="text" id="p-code" name="code" maxlength="6" value="<?= e($program['code']) ?>" required style="text-transform:uppercase" aria-describedby="p-code-hint<?= isset($errors['code']) ? ' p-code-err' : '' ?>"<?= isset($errors['code']) ? ' aria-invalid="true"' : '' ?>><p class="hint" id="p-code-hint"><?= e(t('programs.code_hint')) ?></p><?= $errMsg('code') ?></div>
      <div class="field span-all"><label for="p-text"><?= e(t('programs.cert_text')) ?></label><input type="text" id="p-text" name="certificate_text" maxlength="300" value="<?= e($program['certificate_text']) ?>" placeholder="has successfully completed the General English Program" required<?= $err('certificate_text') ?>><?= $errMsg('certificate_text') ?></div>
    </div>
    <label class="check"><input type="checkbox" name="is_active" value="1"<?= $program['is_active'] ? ' checked' : '' ?>> <?= e(t('common.active')) ?></label>
    <div class="btn-row" style="margin-top:16px">
      <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button>
    </div>
  </form>
  <?php if ($id): ?>
  <form method="post" action="<?= e(url('programs/delete')) ?>" data-confirm="del-program" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?><?= e(t('programs.delete')) ?></button></form>
  <dialog id="del-program" aria-labelledby="del-program-t"><form method="dialog"><div class="dialog-body"><h2 id="del-program-t"><?= e(t('programs.delete')) ?></h2><p><?= e(t('programs.delete_confirm', ['name' => $program['name']])) ?></p></div><div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-danger" value="ok"><?= e(t('common.delete')) ?></button></div></form></dialog>
  <?php endif ?>
</section>

<?php if ($id): ?>
<section class="card section" aria-labelledby="pp-title">
  <h2 id="pp-title"><?= e(t('params.title')) ?></h2>
  <p class="muted"><?= e(t('params.intro')) ?></p>
  <form method="post" action="<?= e(url('programs/params')) ?>" id="params-form">
    <?= csrf_field() ?>
    <input type="hidden" name="program_id" value="<?= $id ?>">
    <ol class="sq-list" id="param-rows" style="list-style:none">
      <?php
      $rows = $params;
      // Blank "add" rows: 3 for a new program so the usual set fits in one save, then 1.
      for ($k = max(1, 3 - count($params)); $k > 0; $k--) $rows[] = ['id' => 0, 'name' => '', 'description' => '', 'is_active' => 1, 'tags' => [], 'used' => 0];
      foreach ($rows as $i => $pm): $n = $i; ?>
      <li class="param-row" style="grid-template-columns:1fr auto;align-items:start">
        <div class="form-grid cols-3">
          <input type="hidden" name="params[<?= $n ?>][id]" value="<?= (int) $pm['id'] ?>">
          <div class="field"><label for="pm-<?= $n ?>-name"><?= e($pm['id'] ? t('params.name') : t('params.add')) ?></label><input type="text" id="pm-<?= $n ?>-name" name="params[<?= $n ?>][name]" maxlength="60" value="<?= e($pm['name']) ?>" placeholder="Grammar"></div>
          <div class="field"><label for="pm-<?= $n ?>-desc"><?= e(t('params.description')) ?> <span class="muted">(<?= e(t('common.optional')) ?>)</span></label><input type="text" id="pm-<?= $n ?>-desc" name="params[<?= $n ?>][description]" maxlength="300" value="<?= e($pm['description'] ?? '') ?>"></div>
          <div class="field"><label for="pm-<?= $n ?>-tags-input"><?= e(t('params.tags')) ?> <span class="muted">(<?= e(t('common.optional')) ?>)</span></label>
            <div class="tag-input" data-tags data-create="0" data-max="20"><input type="hidden" name="params[<?= $n ?>][tags]" value="<?= e(implode(',', $pm['tags'])) ?>"><input type="text" id="pm-<?= $n ?>-tags-input" autocomplete="off" placeholder="<?= e(t('params.tags_ph')) ?>"></div>
          </div>
          <div class="span-all btn-row">
            <label class="check"><input type="checkbox" name="params[<?= $n ?>][is_active]" value="1"<?= $pm['is_active'] ? ' checked' : '' ?>> <?= e(t('common.active')) ?></label>
            <?php if ($pm['id'] && !$pm['used']): ?><label class="check"><input type="checkbox" name="params[<?= $n ?>][delete]" value="1"> <?= e(t('params.delete')) ?></label><?php endif ?>
            <?php if ($pm['used']): ?><span class="hint"><?= e(t('params.used_hint')) ?></span><?php endif ?>
          </div>
        </div>
        <div class="btn-row" style="flex-direction:column">
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-move="-1" aria-label="<?= e(t('common.move_up')) ?>"><?= icon('up') ?></button>
          <button class="btn btn-ghost btn-sm btn-icon" type="button" data-move="1" aria-label="<?= e(t('common.move_down')) ?>"><?= icon('down') ?></button>
        </div>
      </li>
      <?php endforeach ?>
    </ol>
    <p class="hint" style="margin-top:12px"><?= e(t('params.limits')) ?></p>
    <div class="btn-row" style="margin-top:16px"><button class="btn btn-primary" type="submit"><?= e(t('params.save')) ?></button></div>
  </form>
</section>
<script>
document.getElementById('param-rows').addEventListener('click', (e) => {
  const b = e.target.closest('[data-move]'); if (!b) return;
  const li = b.closest('li'); const sib = +b.dataset.move < 0 ? li.previousElementSibling : li.nextElementSibling;
  if (!sib) return;
  +b.dataset.move < 0 ? li.parentNode.insertBefore(li, sib) : li.parentNode.insertBefore(sib, li);
  b.focus();
});
</script>
<?php endif ?>

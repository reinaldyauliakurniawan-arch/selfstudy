<?= partial('settings/nav', ['settingsTab' => $settingsTab]) ?>
<p class="muted"><?= e(t('tags.intro')) ?></p>
<?php if (!$tags): ?><?= empty_state(t('tags.empty'), t('q.new'), url('questions/edit')) ?><?php else: ?>
<div class="table-wrap"><table class="table">
  <thead><tr><th><?= e(t('tags.name')) ?></th><th class="num"><?= e(t('tests.questions')) ?></th><th><?= e(t('tags.rename')) ?></th><th><?= e(t('tags.merge')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($tags as $tg): $tid = (int) $tg['id']; ?>
    <tr>
      <td><?= e($tg['name']) ?></td>
      <td class="num"><?= (int) $tg['n'] ?></td>
      <td><form method="post" action="<?= e(url('settings/tags')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="op" value="rename"><input type="hidden" name="id" value="<?= $tid ?>">
        <div class="field"><label class="visually-hidden" for="rn-<?= $tid ?>"><?= e(t('tags.new_name', ['name' => $tg['name']])) ?></label><input type="text" id="rn-<?= $tid ?>" name="name" maxlength="60" value="<?= e($tg['name']) ?>" style="min-width:160px"></div>
        <button class="btn btn-secondary btn-sm" type="submit"><?= e(t('tags.rename')) ?></button></form></td>
      <td><?php if (count($tags) > 1): ?><form method="post" action="<?= e(url('settings/tags')) ?>" class="inline-form" data-confirm="mg-<?= $tid ?>"><?= csrf_field() ?><input type="hidden" name="op" value="merge"><input type="hidden" name="id" value="<?= $tid ?>">
        <div class="field"><label class="visually-hidden" for="mt-<?= $tid ?>"><?= e(t('tags.merge_into', ['name' => $tg['name']])) ?></label><select id="mt-<?= $tid ?>" name="target" style="min-width:160px"><?php foreach ($tags as $o): if ((int) $o['id'] === $tid) { continue; } ?><option value="<?= (int) $o['id'] ?>"><?= e($o['name']) ?></option><?php endforeach ?></select></div>
        <button class="btn btn-secondary btn-sm" type="submit"><?= e(t('tags.merge')) ?></button></form>
        <dialog id="mg-<?= $tid ?>" aria-labelledby="mgt-<?= $tid ?>"><form method="dialog"><div class="dialog-body"><h2 id="mgt-<?= $tid ?>"><?= e(t('tags.merge')) ?></h2><p><?= e(t('tags.merge_confirm', ['name' => $tg['name']])) ?></p></div><div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-primary" value="ok"><?= e(t('tags.merge')) ?></button></div></form></dialog>
      <?php endif ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>

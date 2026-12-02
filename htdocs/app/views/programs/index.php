<div class="page-head">
  <div><h1><?= e(t('nav.programs')) ?></h1><p><?= e(t('programs.intro')) ?></p></div>
  <div class="actions"><a class="btn btn-primary" href="<?= e(url('programs/edit')) ?>"><?= icon('plus') ?><?= e(t('programs.new')) ?></a></div>
</div>
<?php if (!$rows): ?>
  <?= empty_state(t('programs.empty'), t('programs.new'), url('programs/edit')) ?>
<?php else: ?>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('programs.name')) ?></th><th><?= e(t('programs.code')) ?></th><th class="num"><?= e(t('programs.params')) ?></th><th class="num"><?= e(t('nav.classes')) ?></th><th><?= e(t('common.status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['is_active'] ? '' : 'row-muted' ?>">
        <td><a href="<?= e(url('programs/edit', ['id' => $r['id']])) ?>"><?= e($r['name']) ?></a></td>
        <td><span class="badge"><?= e($r['code']) ?></span></td>
        <td class="num"><?= (int) $r['param_count'] ?></td>
        <td class="num"><?= (int) $r['class_count'] ?></td>
        <td><?= $r['is_active'] ? '<span class="badge badge-green">' . e(t('common.active')) . '</span>' : '<span class="badge badge-muted">' . e(t('common.inactive')) . '</span>' ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php endif ?>

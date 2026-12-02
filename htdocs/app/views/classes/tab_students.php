<?php if (!$students): ?>
  <?= empty_state(t('classes.no_students'), is_admin() ? t('enroll.go_sheets') : null, is_admin() ? url('classes/index', ['tab' => 'sheets']) : null) ?>
<?php else: ?>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('users.name')) ?></th><th><?= e(t('login.username')) ?></th><th><?= e(t('users.last_login')) ?></th><th><span class="visually-hidden"><?= e(t('common.actions')) ?></span></th></tr></thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr class="<?= $s['is_active'] ? '' : 'row-muted' ?>">
        <td><?= e($s['name']) ?><?= $s['is_active'] ? '' : ' <span class="badge badge-muted">' . e(t('common.inactive')) . '</span>' ?></td>
        <td><?= e($s['username']) ?></td>
        <td class="num"><?= e(fmt_datetime($s['last_login_at'])) ?></td>
        <td><a href="<?= e(url('progress/student', ['id' => $s['id'], 'class' => $class['id']])) ?>"><?= e(t('nav.progress')) ?></a></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<?php endif ?>

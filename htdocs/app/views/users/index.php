<?php
$errors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['form_old'] ?? ['name' => '', 'username' => '', 'role' => 'student'];
unset($_SESSION['form_errors'], $_SESSION['form_old']);
$openAdd = isset($_GET['add']) && $errors;
?>
<div class="page-head">
  <div><h1><?= e(t('nav.users')) ?></h1><p><?= e(t('users.intro')) ?></p></div>
  <div class="actions"><button class="btn btn-primary" type="button" data-open="add-user"><?= icon('plus') ?><?= e(t('users.add')) ?></button></div>
</div>

<?php if ($creds): ?><?= partial('partials/creds', ['creds' => $creds]) ?><?php endif ?>

<form class="filters" method="get">
  <input type="hidden" name="r" value="users/index">
  <div class="field grow"><label for="f-q"><?= e(t('common.search')) ?></label><input type="search" id="f-q" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('users.search_ph')) ?>"></div>
  <div class="field"><label for="f-role"><?= e(t('users.role')) ?></label>
    <select id="f-role" name="role">
      <option value=""><?= e(t('common.all')) ?></option>
      <?php foreach (['student', 'tutor', 'admin'] as $r): ?><option value="<?= $r ?>"<?= $role === $r ? ' selected' : '' ?>><?= e(t('role.' . $r)) ?></option><?php endforeach ?>
    </select>
  </div>
  <button class="btn btn-secondary" type="submit"><?= e(t('common.filter')) ?></button>
</form>

<?php if ($tempCount): ?>
<div class="card temp-bar">
  <p><?= e(t('users.temp_count', ['n' => $tempCount])) ?></p>
  <form method="post" action="<?= e(url('users/reset_temp')) ?>" data-confirm="confirm-reset-temp"><?= csrf_field() ?><input type="hidden" name="role" value="<?= e($role) ?>"><input type="hidden" name="q" value="<?= e($search) ?>"><button class="btn btn-secondary btn-sm" type="submit"><?= e(t('users.reset_temp')) ?></button></form>
  <dialog id="confirm-reset-temp" aria-labelledby="crt-temp"><form method="dialog">
    <div class="dialog-body"><h2 id="crt-temp"><?= e(t('users.reset_temp_title')) ?></h2><p><?= e(t('users.reset_temp_confirm', ['n' => $tempCount])) ?></p></div>
    <div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-primary" value="ok"><?= e(t('users.reset_temp')) ?></button></div>
  </form></dialog>
</div>
<?php endif ?>

<?php if (!$rows): ?>
  <?= empty_state(t('users.empty')) ?>
<?php else: ?>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th><?= e(t('users.name')) ?></th><th><?= e(t('login.username')) ?></th><th><?= e(t('users.role')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('users.last_login')) ?></th><th><span class="visually-hidden"><?= e(t('common.actions')) ?></span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['is_active'] ? '' : 'row-muted' ?>">
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['username']) ?></td>
        <td><?= e(t('role.' . $r['role'])) ?></td>
        <td>
          <?php if (!$r['is_active']): ?><span class="badge badge-muted"><?= e(t('common.inactive')) ?></span>
          <?php elseif ($r['must_change_password']): ?><span class="badge badge-lime"><?= e(t('users.temp_pw')) ?></span>
          <?php else: ?><span class="badge badge-green"><?= e(t('common.active')) ?></span><?php endif ?>
        </td>
        <td class="num"><?= e(fmt_datetime($r['last_login_at'])) ?></td>
        <td>
          <?php if ((int) $r['id'] !== uid()): ?>
          <div class="btn-row" style="justify-content:flex-end">
            <form method="post" action="<?= e(url('users/reset')) ?>" data-confirm="confirm-reset-<?= (int) $r['id'] ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-secondary btn-sm" type="submit"><?= e(t('users.reset')) ?></button></form>
            <form method="post" action="<?= e(url('users/toggle', array_filter(['role' => $role]))) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= e(t($r['is_active'] ? 'users.deactivate' : 'users.activate')) ?></button></form>
          </div>
          <dialog id="confirm-reset-<?= (int) $r['id'] ?>" aria-labelledby="crt-<?= (int) $r['id'] ?>"><form method="dialog">
            <div class="dialog-body"><h2 id="crt-<?= (int) $r['id'] ?>"><?= e(t('users.reset_title')) ?></h2><p><?= e(t('users.reset_confirm', ['name' => $r['name']])) ?></p></div>
            <div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-primary" value="ok"><?= e(t('users.reset')) ?></button></div>
          </form></dialog>
          <?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
</div>
<?= pager_html($p) ?>
<?php endif ?>

<dialog id="add-user" aria-labelledby="add-user-title"<?= $openAdd ? ' data-autoopen' : '' ?>>
  <form method="post" action="<?= e(url('users/create')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="dialog-body">
      <h2 id="add-user-title"><?= e(t('users.add')) ?></h2>
      <div class="field"><label for="u-name"><?= e(t('users.name')) ?></label><input type="text" id="u-name" name="name" maxlength="100" value="<?= e($old['name']) ?>" required<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="u-name-err"' : '' ?>><?php if (isset($errors['name'])): ?><p class="field-error" id="u-name-err"><?= e($errors['name']) ?></p><?php endif ?></div>
      <div class="field"><label for="u-username"><?= e(t('login.username')) ?></label><input type="text" id="u-username" name="username" maxlength="30" autocapitalize="none" spellcheck="false" value="<?= e($old['username']) ?>" required aria-describedby="u-username-hint<?= isset($errors['username']) ? ' u-username-err' : '' ?>"<?= isset($errors['username']) ? ' aria-invalid="true"' : '' ?>><p class="hint" id="u-username-hint"><?= e(t('users.username_hint')) ?></p><?php if (isset($errors['username'])): ?><p class="field-error" id="u-username-err"><?= e($errors['username']) ?></p><?php endif ?></div>
      <div class="field"><label for="u-role"><?= e(t('users.role')) ?></label>
        <select id="u-role" name="role"><?php foreach (['student', 'tutor', 'admin'] as $r): ?><option value="<?= $r ?>"<?= $old['role'] === $r ? ' selected' : '' ?>><?= e(t('role.' . $r)) ?></option><?php endforeach ?></select>
      </div>
      <p class="hint"><?= e(t('users.add_hint')) ?></p>
    </div>
    <div class="dialog-actions"><button class="btn btn-secondary" type="button" data-close><?= e(t('common.cancel')) ?></button><button class="btn btn-primary" type="submit"><?= e(t('users.create')) ?></button></div>
  </form>
</dialog>

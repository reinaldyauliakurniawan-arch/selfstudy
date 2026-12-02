<?php $mainClass = 'auth-wrap'; ?>
<div class="auth-card">
  <div class="inner">
    <?= logo_html('logo') ?>
    <h1><?= e(t('login.title')) ?></h1>
    <?php if ($error): ?>
      <div class="alert alert-error" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span></div>
    <?php endif ?>
    <form method="post" action="<?= e(url('auth/login')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="username"><?= e(t('login.username')) ?></label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
      </div>
      <div class="field">
        <label for="password"><?= e(t('login.password')) ?></label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary" type="submit"><?= e(t('login.submit')) ?></button>
    </form>
  </div>
</div>

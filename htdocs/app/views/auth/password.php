<?php if ($forced) { $mainClass = 'auth-wrap'; } ?>
<div class="<?= $forced ? 'auth-card' : 'card' ?>" style="<?= $forced ? '' : 'max-width:480px' ?>">
  <div class="<?= $forced ? 'inner' : '' ?>">
    <?php if ($forced): ?><?= logo_html('logo') ?><?php endif ?>
    <h1><?= e(t('pw.title')) ?></h1>
    <p class="muted"><?= e(t($forced ? 'pw.forced_intro' : 'pw.intro')) ?></p>
    <form method="post" action="<?= e(url('auth/password')) ?>" novalidate>
      <?= csrf_field() ?>
      <?php foreach (($forced ? [] : ['current' => 'current-password']) + ['new' => 'new-password', 'confirm' => 'new-password'] as $f => $ac): ?>
      <div class="field">
        <label for="pw-<?= $f ?>"><?= e(t('pw.' . $f)) ?></label>
        <input type="password" id="pw-<?= $f ?>" name="<?= $f ?>" autocomplete="<?= $ac ?>" required<?= isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="pw-' . $f . '-err"' : '' ?>>
        <?php if ($f === 'new'): ?><p class="hint"><?= e(t('pw.hint')) ?></p><?php endif ?>
        <?php if (isset($errors[$f])): ?><p class="field-error" id="pw-<?= $f ?>-err"><?= e($errors[$f]) ?></p><?php endif ?>
      </div>
      <?php endforeach ?>
      <button class="btn btn-primary" type="submit"><?= e(t('pw.submit')) ?></button>
    </form>
    <?php if ($forced): ?>
    <form method="post" action="<?= e(url('auth/logout')) ?>" class="section" style="margin-top:16px;text-align:center"><?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm"><?= e(t('nav.logout')) ?></button></form>
    <?php endif ?>
  </div>
</div>

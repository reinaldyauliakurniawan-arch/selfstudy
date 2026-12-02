<?= partial('settings/nav', ['settingsTab' => $settingsTab]) ?>
<section class="card" aria-labelledby="logo-title" style="max-width:640px">
  <h2 id="logo-title"><?= e(t('settings.logo')) ?></h2>
  <p class="muted"><?= e(t('settings.logo_intro')) ?></p>
  <div class="preview" style="margin-bottom:16px;text-align:center"><span class="label"><?= e(t('settings.logo_current')) ?></span><?= logo_html('logo') ?></div>
  <form method="post" action="<?= e(url('settings/general')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="field"><label for="logo"><?= e(t('settings.logo_file')) ?></label><input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/svg+xml,.svg" required aria-describedby="logo-hint"><p class="hint" id="logo-hint"><?= e(t('settings.logo_hint')) ?></p></div>
    <div class="btn-row"><button class="btn btn-primary" type="submit"><?= e(t('settings.logo_upload')) ?></button></div>
  </form>
  <form method="post" action="<?= e(url('settings/general')) ?>" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="reset" value="1"><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('settings.logo_default')) ?></button></form>
</section>

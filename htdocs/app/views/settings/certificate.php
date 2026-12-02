<?= partial('settings/nav', ['settingsTab' => $settingsTab]) ?>
<p class="muted"><?= e(t('cert.intro')) ?></p>
<div class="cert-editor" id="cert-editor" data-fields="<?= e(json_encode($design['fields'])) ?>" data-defaults="<?= e(json_encode($defaults)) ?>"
  data-fixed="<?= e(json_encode(CERT_FIXED_TEXT)) ?>" data-lang="<?= e(json_encode(t_many(['cert.saved', 'cert.unsaved']))) ?>">
  <div>
    <div class="cert-scale" id="cert-scale"><?= cert_html(cert_sample_data(), $design, true) ?></div>
    <p class="hint" style="margin-top:12px"><?= e(t('cert.keys_hint')) ?></p>
    <form method="post" action="<?= e(url('settings/certificate')) ?>" enctype="multipart/form-data" class="card section">
      <?= csrf_field() ?>
      <h2><?= e(t('cert.background')) ?></h2>
      <div class="field"><label for="bg"><?= e(t('cert.bg_file')) ?></label><input type="file" id="bg" name="background" accept="image/png,image/jpeg" required aria-describedby="bg-hint"><p class="hint" id="bg-hint"><?= e(t('cert.bg_hint')) ?></p></div>
      <div class="btn-row"><button class="btn btn-secondary" type="submit"><?= e(t('cert.bg_upload')) ?></button></div>
    </form>
    <form method="post" action="<?= e(url('settings/certificate')) ?>" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="reset_bg" value="1"><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('cert.bg_default')) ?></button></form>
  </div>
  <aside class="card" aria-labelledby="fp-title">
    <h2 id="fp-title"><?= e(t('cert.field')) ?></h2>
    <div class="field"><label for="cf-field"><?= e(t('cert.choose_field')) ?></label>
      <select id="cf-field"><?php foreach ($design['fields'] as $key => $f): ?><option value="<?= e($key) ?>"><?= e(t('cert.field.' . $key)) ?></option><?php endforeach ?></select>
    </div>
    <label class="check"><input type="checkbox" id="cf-visible"> <?= e(t('cert.visible')) ?></label>
    <div class="field" id="cf-text-wrap"><label for="cf-text"><?= e(t('cert.text')) ?></label><input type="text" id="cf-text" maxlength="120"></div>
    <div class="form-grid cols-2">
      <div class="field"><label for="cf-x"><?= e(t('cert.x')) ?></label><input type="number" id="cf-x" step="0.1" min="0" max="100"></div>
      <div class="field"><label for="cf-y"><?= e(t('cert.y')) ?></label><input type="number" id="cf-y" step="0.1" min="0" max="100"></div>
      <div class="field"><label for="cf-size"><?= e(t('cert.size')) ?></label><input type="number" id="cf-size" min="8" max="120"></div>
      <div class="field"><label for="cf-weight"><?= e(t('cert.weight')) ?></label><select id="cf-weight"><option value="400">400</option><option value="600">600</option><option value="700">700</option><option value="800">800</option></select></div>
      <div class="field"><label for="cf-color"><?= e(t('cert.color')) ?></label><select id="cf-color"><?php foreach (CERT_COLORS as $c): ?><option value="<?= e($c) ?>"><?= e(t('cert.color.' . $c)) ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="cf-align"><?= e(t('cert.align')) ?></label><select id="cf-align"><option value="left"><?= e(t('cert.align_left')) ?></option><option value="center"><?= e(t('cert.align_center')) ?></option><option value="right"><?= e(t('cert.align_right')) ?></option></select></div>
      <div class="field span-all"><label for="cf-mw"><?= e(t('cert.max_width')) ?></label><input type="number" id="cf-mw" step="0.5" min="5" max="100"></div>
    </div>
    <div class="btn-row">
      <button class="btn btn-primary" type="button" id="cf-save"><?= e(t('common.save')) ?></button>
      <button class="btn btn-ghost" type="button" id="cf-reset"><?= e(t('cert.reset')) ?></button>
    </div>
    <p class="hint" id="cf-status" role="status" style="margin-top:8px"></p>
  </aside>
</div>

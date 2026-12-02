<div class="page-head"><div><h1><?= e(t('nav.settings')) ?></h1></div></div>
<nav class="tabs" aria-label="<?= e(t('nav.settings')) ?>">
  <?php foreach (['general' => 'settings.general', 'bands' => 'settings.bands', 'certificate' => 'settings.certificate', 'toefl' => 'settings.toefl', 'tags' => 'settings.tags'] as $k => $lab): ?>
  <a href="<?= e(url('settings/' . $k)) ?>"<?= $settingsTab === $k ? ' aria-current="page"' : '' ?>><?= e(t($lab)) ?></a>
  <?php endforeach ?>
</nav>

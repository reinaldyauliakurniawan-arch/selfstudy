<?= partial('settings/nav', ['settingsTab' => $settingsTab]) ?>
<section class="card" aria-labelledby="bands-title">
  <h2 id="bands-title"><?= e(t('settings.bands')) ?></h2>
  <p class="muted"><?= e(t('bands.intro')) ?></p>
  <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= icon('alert') ?><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach ?></ul></div><?php endif ?>
  <form method="post" action="<?= e(url('settings/bands')) ?>">
    <?= csrf_field() ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= e(t('bands.min')) ?></th><th><?= e(t('bands.max')) ?></th><th><?= e(t('bands.label')) ?></th><th><?= e(t('bands.meaning')) ?></th></tr></thead>
      <tbody>
      <?php $rows = $bands; $rows[] = ['min_score' => '', 'max_score' => '', 'label' => '', 'meaning' => '']; $rows[] = $rows[count($rows) - 1];
      foreach ($rows as $i => $b): ?>
        <tr>
          <td style="width:100px"><input type="number" min="0" max="100" name="bands[<?= $i ?>][min]" value="<?= e($b['min_score']) ?>" aria-label="<?= e(t('bands.min') . ' ' . ($i + 1)) ?>"></td>
          <td style="width:100px"><input type="number" min="0" max="100" name="bands[<?= $i ?>][max]" value="<?= e($b['max_score']) ?>" aria-label="<?= e(t('bands.max') . ' ' . ($i + 1)) ?>"></td>
          <td style="width:200px"><input type="text" maxlength="40" name="bands[<?= $i ?>][label]" value="<?= e($b['label']) ?>" aria-label="<?= e(t('bands.label') . ' ' . ($i + 1)) ?>"></td>
          <td><textarea maxlength="300" name="bands[<?= $i ?>][meaning]" style="min-height:44px" rows="2" aria-label="<?= e(t('bands.meaning') . ' ' . ($i + 1)) ?>"><?= e($b['meaning']) ?></textarea></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <p class="hint" style="margin-top:8px"><?= e(t('bands.hint')) ?></p>
    <button class="btn btn-primary" type="submit" style="margin-top:12px"><?= e(t('common.save')) ?></button>
  </form>
</section>

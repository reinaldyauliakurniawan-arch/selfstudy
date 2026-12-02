<section class="card card-accent" aria-labelledby="creds-title" style="margin-bottom:24px">
  <div class="section-head">
    <h2 id="creds-title"><?= e(t('users.creds_title')) ?></h2>
    <button class="btn btn-secondary btn-sm" type="button" data-csv-table="creds-table" data-csv-name="temporary-passwords.csv"><?= e(t('common.download_csv')) ?></button>
  </div>
  <p class="muted"><?= e(t('users.creds_note')) ?></p>
  <div class="table-wrap">
    <table class="table" id="creds-table">
      <thead><tr><th><?= e(t('users.name')) ?></th><th><?= e(t('login.username')) ?></th><th><?= e(t('users.temp_password')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($creds as $c): ?>
        <tr><td><?= e($c['name']) ?></td><td><?= e($c['username']) ?></td><td><span class="pw-box"><?= e($c['password']) ?></span></td></tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
</section>

<div class="card" style="max-width:560px;margin:48px auto;text-align:center">
  <p class="muted num"><?= e(t('error.code', ['code' => $status])) ?></p>
  <h1><?= e(t('error.heading')) ?></h1>
  <p><?= e($message) ?></p>
  <div class="btn-row" style="justify-content:center">
    <a class="btn btn-secondary" href="javascript:history.back()"><?= e(t('common.back')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('home/index')) ?>"><?= e(t('nav.home')) ?></a>
  </div>
  <?php if ($debug): ?><pre style="text-align:left;white-space:pre-wrap;font-size:12px;margin-top:24px"><?= e($debug) ?></pre><?php endif ?>
</div>

<div class="page-head">
  <div><h1><?= e(t('nav.tests')) ?></h1><p><?= e(t('tests.intro')) ?></p></div>
  <div class="actions">
    <a class="btn btn-secondary" href="<?= e(url('tests/edit', ['mode' => 'toefl'])) ?>"><?= icon('plus') ?><?= e(t('tests.new_toefl')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('tests/edit')) ?>"><?= icon('plus') ?><?= e(t('tests.new')) ?></a>
  </div>
</div>
<nav class="tabs" aria-label="<?= e(t('common.filter')) ?>">
  <?php foreach (['' => 'common.all', 'draft' => 'tests.status_draft', 'published' => 'tests.status_published'] as $k => $label): ?>
  <a href="<?= e(url('tests/index', array_filter(['status' => $k]))) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?></a>
  <?php endforeach ?>
</nav>
<?php if (!$rows): ?>
  <?= empty_state(t('tests.empty'), t('tests.new'), url('tests/edit')) ?>
<?php else: ?>
<div class="grid grid-3">
  <?php foreach ($rows as $r): $mine = is_admin() || (int) $r['created_by'] === uid(); ?>
  <article class="card test-card">
    <div class="test-card-head">
      <h2><?php if ($mine): ?><a href="<?= e(url('tests/edit', ['id' => $r['id']])) ?>"><?= e($r['title']) ?></a><?php else: ?><?= e($r['title']) ?><?php endif ?></h2>
      <?= $r['status'] === 'published' ? '<span class="badge badge-green">' . e(t('tests.status_published')) . '</span>' : '<span class="badge badge-muted">' . e(t('tests.status_draft')) . '</span>' ?>
    </div>
    <p class="meta"><span><?= e(t('tests.mode_' . $r['mode'])) ?></span><span class="num"><?= (int) $r['qcount'] ?> <?= e(mb_strtolower(t('tests.questions'))) ?></span><span class="num"><?= (int) $r['done'] ?> <?= e(mb_strtolower(t('tests.done'))) ?></span></p>
    <p class="meta"><span><?= e($r['creator']) ?></span></p>
    <div class="btn-row">
      <?php if ($mine): ?><a class="btn btn-secondary btn-sm" href="<?= e(url('tests/edit', ['id' => $r['id']])) ?>"><?= e(t('common.edit')) ?></a><?php endif ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('tests/preview', ['id' => $r['id']])) ?>"><?= e(t('tests.preview')) ?></a>
      <?php if ($r['can_view']): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('tests/results', ['id' => $r['id']])) ?>"><?= e(t('tests.results')) ?></a>
      <?php endif ?>
    </div>
  </article>
  <?php endforeach ?>
</div>
<?= pager_html($p) ?>
<?php endif ?>

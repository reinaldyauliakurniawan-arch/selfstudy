<div class="page-head">
  <div><h1><?= e(t('nav.question_bank')) ?></h1><p><?= e(t('q.intro')) ?></p></div>
  <div class="actions">
    <a class="btn btn-secondary" href="<?= e(url('passages/edit')) ?>"><?= icon('plus') ?><?= e(t('passage.new')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('questions/edit')) ?>"><?= icon('plus') ?><?= e(t('q.new')) ?></a>
  </div>
</div>

<form class="filters" method="get">
  <input type="hidden" name="r" value="questions/index">
  <div class="field grow"><label for="f-q"><?= e(t('common.search')) ?></label><input type="search" id="f-q" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('q.search_ph')) ?>"></div>
  <div class="field"><label for="f-type"><?= e(t('q.type')) ?></label><select id="f-type" name="type"><option value=""><?= e(t('common.all')) ?></option><option value="mc"<?= $f['type'] === 'mc' ? ' selected' : '' ?>><?= e(t('q.type_mc')) ?></option><option value="fill"<?= $f['type'] === 'fill' ? ' selected' : '' ?>><?= e(t('q.type_fill')) ?></option></select></div>
  <div class="field"><label for="f-tag"><?= e(t('q.skill_tag')) ?></label><select id="f-tag" name="tag"><option value=""><?= e(t('common.all')) ?></option><?php foreach ($tagOptions as $tg): ?><option value="<?= (int) $tg['id'] ?>"<?= (int) $f['tag'] === (int) $tg['id'] ? ' selected' : '' ?>><?= e($tg['name']) ?></option><?php endforeach ?></select></div>
  <div class="field"><label for="f-creator"><?= e(t('common.created_by')) ?></label><select id="f-creator" name="creator"><option value=""><?= e(t('common.all')) ?></option><?php foreach ($creators as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $f['creator'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></div>
  <div class="field"><label for="f-passage"><?= e(t('q.passage')) ?></label><select id="f-passage" name="passage">
    <option value=""><?= e(t('common.all')) ?></option>
    <option value="none"<?= $f['passage'] === 'none' ? ' selected' : '' ?>><?= e(t('q.passage_none')) ?></option>
    <option value="any"<?= $f['passage'] === 'any' ? ' selected' : '' ?>><?= e(t('q.passage_any')) ?></option>
    <?php foreach ($passages as $ps): ?><option value="<?= (int) $ps['id'] ?>"<?= $f['passage'] === (string) $ps['id'] ? ' selected' : '' ?>><?= e(t('passage.type_' . $ps['type']) . ': ' . $ps['label']) ?></option><?php endforeach ?>
  </select></div>
  <button class="btn btn-secondary" type="submit"><?= e(t('common.filter')) ?></button>
</form>

<?php if (!$rows): ?>
  <?= empty_state($p['total'] === 0 && $f === ['q' => '', 'type' => '', 'tag' => 0, 'creator' => 0, 'passage' => ''] ? t('q.empty') : t('q.empty_filter'), t('q.new'), url('questions/edit')) ?>
<?php else: ?>
<p class="muted small"><?= e(t('q.count', ['n' => $p['total']])) ?></p>
<div class="stack">
  <?php foreach ($rows as $r): ?>
  <article class="card q-item">
    <div class="chips">
      <span class="badge"><?= e(t('q.type_' . $r['type'])) ?></span>
      <?php foreach ($tags[(int) $r['id']] ?? [] as $tg): ?><span class="badge badge-lime"><?= e($tg) ?></span><?php endforeach ?>
      <?php if ($r['passage_id']): ?><a class="badge badge-green" href="<?= e(url('passages/edit', ['id' => $r['passage_id']])) ?>"><?= icon($r['passage_type'] === 'listening' ? 'audio' : 'book') ?><?= e($r['passage_title'] ?: t('passage.type_' . $r['passage_type']) . ' #' . $r['passage_id']) ?></a><?php endif ?>
    </div>
    <div class="rich"><?= render_text($r['prompt']) ?></div>
    <div class="btn-row" style="justify-content:space-between">
      <p class="meta"><span>#<?= (int) $r['id'] ?></span><span><?= e($r['creator']) ?></span><?php if ($r['used']): ?><span><?= e(t('q.used_n', ['n' => $r['used']])) ?></span><?php endif ?></p>
      <a class="btn btn-secondary btn-sm" href="<?= e(url('questions/edit', ['id' => $r['id']])) ?>"><?= e(t((is_admin() || (int) $r['created_by'] === uid()) ? 'common.edit' : 'common.view')) ?></a>
    </div>
  </article>
  <?php endforeach ?>
</div>
<?= pager_html($p) ?>
<?php endif ?>

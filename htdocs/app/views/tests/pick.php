<p class="breadcrumb"><a href="<?= e(url('tests/edit', ['id' => $test['id']])) ?>"><?= e($test['title']) ?></a></p>
<div class="page-head"><div><h1><?= e(t('tests.pick_title')) ?></h1><p><?= e(t('tests.pick_intro', ['section' => $section['title']])) ?></p></div></div>

<form class="filters" method="get">
  <input type="hidden" name="r" value="tests/pick"><input type="hidden" name="section" value="<?= (int) $section['id'] ?>">
  <div class="field grow"><label for="f-q"><?= e(t('common.search')) ?></label><input type="search" id="f-q" name="q" value="<?= e($f['q']) ?>"></div>
  <div class="field"><label for="f-type"><?= e(t('q.type')) ?></label><select id="f-type" name="type"><option value=""><?= e(t('common.all')) ?></option><option value="mc"<?= $f['type'] === 'mc' ? ' selected' : '' ?>><?= e(t('q.type_mc')) ?></option><option value="fill"<?= $f['type'] === 'fill' ? ' selected' : '' ?>><?= e(t('q.type_fill')) ?></option></select></div>
  <div class="field"><label for="f-tag"><?= e(t('q.skill_tag')) ?></label><select id="f-tag" name="tag"><option value=""><?= e(t('common.all')) ?></option><?php foreach ($tagOptions as $tg): ?><option value="<?= (int) $tg['id'] ?>"<?= (int) $f['tag'] === (int) $tg['id'] ? ' selected' : '' ?>><?= e($tg['name']) ?></option><?php endforeach ?></select></div>
  <div class="field"><label for="f-creator"><?= e(t('common.created_by')) ?></label><select id="f-creator" name="creator"><option value=""><?= e(t('common.all')) ?></option><?php foreach ($creators as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $f['creator'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></div>
  <button class="btn btn-secondary" type="submit"><?= e(t('common.filter')) ?></button>
</form>

<?php if (!$rows): ?>
  <?= empty_state(t('q.empty_filter'), t('q.new'), url('questions/edit')) ?>
<?php else: ?>
<form method="post" action="<?= e(url('tests/add_questions')) ?>">
  <?= csrf_field() ?><input type="hidden" name="section_id" value="<?= (int) $section['id'] ?>">
  <p class="hint"><?= e(t('tests.pick_passage_hint')) ?></p>
  <ul class="picker-list">
    <?php foreach ($rows as $r): ?>
    <li><label>
      <input type="checkbox" name="questions[]" value="<?= (int) $r['id'] ?>"<?= $r['in_section'] ? ' checked disabled' : '' ?>>
      <span class="q-item">
        <span class="chips">
          <span class="badge"><?= e(t('q.type_' . $r['type'])) ?></span>
          <?php foreach ($tags[(int) $r['id']] ?? [] as $tg): ?><span class="badge badge-lime"><?= e($tg) ?></span><?php endforeach ?>
          <?php if ($r['passage_id']): ?><span class="badge badge-green"><?= e(($r['passage_title'] ?: t('passage.type_' . $r['passage_type'])) . ' · ' . t('common.questions_n', ['n' => $r['passage_count']])) ?></span><?php endif ?>
          <?php if ($r['in_section']): ?><span class="badge badge-muted"><?= e(t('tests.already_added')) ?></span><?php endif ?>
        </span>
        <span class="rich"><?= render_text($r['prompt']) ?></span>
      </span>
    </label></li>
    <?php endforeach ?>
  </ul>
  <?= pager_html($p) ?>
  <div class="btn-row sticky-bar section">
    <button class="btn btn-primary" type="submit"><?= e(t('tests.add_selected')) ?></button>
    <a class="btn btn-secondary" href="<?= e(url('tests/edit', ['id' => $test['id']])) ?>"><?= e(t('common.cancel')) ?></a>
  </div>
</form>
<?php endif ?>

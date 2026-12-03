<?php
$id = (int) $test['id'];
$isToefl = $test['mode'] === 'toefl';
$err = fn($k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="t-' . $k . '-err"' : '';
$msg = fn($k) => isset($errors[$k]) ? '<p class="field-error" id="t-' . $k . '-err">' . icon('alert') . e($errors[$k]) . '</p>' : '';
?>
<p class="breadcrumb"><a href="<?= e(url('tests/index')) ?>"><?= e(t('nav.tests')) ?></a></p>
<div class="page-head">
  <div>
    <h1><?= e($id ? $test['title'] : t('tests.new')) ?></h1>
    <?php if ($id): ?><p><?= $test['status'] === 'published' ? '<span class="badge badge-green">' . e(t('tests.status_published')) . '</span>' : '<span class="badge badge-muted">' . e(t('tests.status_draft')) . '</span>' ?> <span class="badge"><?= e(t('tests.mode_' . $test['mode'])) ?></span></p><?php endif ?>
  </div>
  <?php if ($id): ?>
  <div class="actions">
    <a class="btn btn-ghost" href="<?= e(url('tests/preview', ['id' => $id])) ?>"><?= e(t('tests.preview')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('tests/results', ['id' => $id])) ?>"><?= e(t('tests.results')) ?></a>
    <form method="post" action="<?= e(url('tests/status')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <?php if ($test['status'] === 'published'): ?>
        <input type="hidden" name="status" value="draft"><button class="btn btn-secondary" type="submit"><?= e(t('tests.unpublish')) ?></button>
      <?php else: ?>
        <input type="hidden" name="status" value="published"><button class="btn btn-primary" type="submit"><?= e(t('tests.publish')) ?></button>
      <?php endif ?>
    </form>
  </div>
  <?php endif ?>
</div>

<?php if ($id && $problems && $test['status'] === 'draft'): ?>
<div class="alert alert-warning"><?= icon('alert') ?><div><strong><?= e(t('tests.before_publish')) ?></strong><ul><?php foreach ($problems as $pr): ?><li><?= e($pr) ?></li><?php endforeach ?></ul></div></div>
<?php endif ?>

<section class="card" aria-labelledby="ts-title">
  <h2 id="ts-title"><?= e(t('tests.settings')) ?></h2>
  <form method="post" action="<?= e(url('tests/save')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="form-grid cols-2">
      <div class="field span-all"><label for="t-title"><?= e(t('tests.title')) ?></label><input type="text" id="t-title" name="title" maxlength="120" value="<?= e($test['title']) ?>" required<?= $err('title') ?>><?= $msg('title') ?></div>
      <div class="field span-all"><label for="t-desc"><?= e(t('tests.description')) ?> <span class="muted">(<?= e(t('common.optional')) ?>)</span></label><textarea id="t-desc" name="description" maxlength="500" data-count="500" style="min-height:80px"<?= $err('description') ?>><?= e($test['description']) ?></textarea><?= $msg('description') ?></div>
      <fieldset>
        <legend><?= e(t('tests.mode')) ?></legend>
        <?php foreach (['normal', 'toefl'] as $m): ?>
        <label class="check"><input type="radio" name="mode" value="<?= $m ?>"<?= $test['mode'] === $m ? ' checked' : '' ?><?= $hasAttempts && $test['mode'] !== $m ? ' disabled' : '' ?>> <?= e(t('tests.mode_' . $m)) ?></label>
        <?php endforeach ?>
        <?php if ($hasAttempts): ?><p class="hint"><?= e(t('tests.mode_locked')) ?></p><?php endif ?>
        <?= $msg('mode') ?>
      </fieldset>
      <fieldset>
        <legend><?= e(t('tests.timer')) ?></legend>
        <?php foreach (['off', 'student_choice', 'always_on'] as $tp): ?>
        <label class="check"><input type="radio" name="timer_policy" value="<?= $tp ?>"<?= $test['timer_policy'] === $tp ? ' checked' : '' ?>> <?= e(t('tests.timer_' . $tp)) ?></label>
        <?php endforeach ?>
        <?= $msg('timer_policy') ?>
      </fieldset>
      <?php if (!$isToefl): ?>
      <div class="field"><label for="t-limit"><?= e(t('tests.time_limit')) ?></label><input type="number" id="t-limit" name="time_limit_minutes" min="1" max="300" value="<?= e($test['time_limit_minutes']) ?>" aria-describedby="t-limit-hint"<?= $err('time_limit_minutes') ?>><p class="hint" id="t-limit-hint"><?= e(t('tests.time_limit_hint')) ?></p><?= $msg('time_limit_minutes') ?></div>
      <?php endif ?>
      <div class="field"><label for="t-max"><?= e(t('tests.max_attempts')) ?></label><input type="number" id="t-max" name="max_attempts" min="1" max="20" value="<?= e($test['max_attempts']) ?>" aria-describedby="t-max-hint"<?= $err('max_attempts') ?>><p class="hint" id="t-max-hint"><?= e(t('tests.max_hint')) ?></p><?= $msg('max_attempts') ?></div>
      <div class="span-all"><label class="check"><input type="checkbox" name="show_review" value="1"<?= $test['show_review'] ? ' checked' : '' ?>> <?= e(t('tests.show_review')) ?></label><p class="hint"><?= e(t('tests.show_review_hint')) ?></p></div>
      <fieldset class="span-all">
        <legend><?= e(t('tests.visibility')) ?></legend>
        <?php if (is_admin()): ?>
        <label class="check"><input type="checkbox" name="visibility" value="all"<?= $test['visibility'] === 'all' ? ' checked' : '' ?>> <?= e(t('tests.visible_all')) ?></label>
        <?php endif ?>
        <?php if (!$classes): ?><p class="hint"><?= e(t('tests.no_classes')) ?></p><?php endif ?>
        <div class="grid grid-3" style="gap:0 16px">
          <?php foreach ($classes as $c): ?>
          <label class="check"><input type="checkbox" name="classes[]" value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $selected, true) ? ' checked' : '' ?>> <?= e($c['name']) ?></label>
          <?php endforeach ?>
        </div>
      </fieldset>
    </div>
    <button class="btn btn-primary" type="submit"><?= e($id ? t('common.save') : t('tests.create')) ?></button>
  </form>
</section>

<?php if ($id): ?>
<section class="section" aria-labelledby="sec-title">
  <div class="section-head">
    <h2 id="sec-title"><?= e(t('tests.sections')) ?></h2>
    <?php if (!$isToefl && count($sections) < 10): ?>
    <form method="post" action="<?= e(url('tests/section')) ?>"><?= csrf_field() ?><input type="hidden" name="test_id" value="<?= $id ?>"><input type="hidden" name="op" value="add"><button class="btn btn-secondary btn-sm" type="submit"><?= icon('plus') ?><?= e(t('tests.add_section')) ?></button></form>
    <?php endif ?>
  </div>
  <?php if ($hasAttempts): ?><p class="hint"><?= e(t('tests.changes_new_only')) ?></p><?php endif ?>

  <?php foreach ($sections as $si => $s): $n = count($s['questions']); ?>
  <div class="section-block" id="section-<?= (int) $s['id'] ?>">
    <header>
      <form method="post" action="<?= e(url('tests/section')) ?>" class="inline-form">
        <?= csrf_field() ?><input type="hidden" name="test_id" value="<?= $id ?>"><input type="hidden" name="section_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="op" value="update">
        <?php if ($isToefl): ?>
          <h3 style="margin:0 16px 10px 0"><?= e(($si + 1) . '. ' . $s['title']) ?></h3>
          <div class="field"><label for="sl-<?= (int) $s['id'] ?>"><?= e(t('tests.section_minutes')) ?></label><input type="number" id="sl-<?= (int) $s['id'] ?>" name="time_limit_minutes" min="1" max="120" value="<?= e($s['time_limit_minutes']) ?>" style="width:110px"></div>
        <?php else: ?>
          <div class="field"><label for="st-<?= (int) $s['id'] ?>"><?= e(t('tests.section_title')) ?></label><input type="text" id="st-<?= (int) $s['id'] ?>" name="title" maxlength="120" value="<?= e($s['title']) ?>"></div>
          <div class="field"><label for="sy-<?= (int) $s['id'] ?>"><?= e(t('tests.section_type')) ?></label><select id="sy-<?= (int) $s['id'] ?>" name="section_type"><?php foreach (['general', 'listening', 'structure', 'reading'] as $ty): ?><option value="<?= $ty ?>"<?= $s['section_type'] === $ty ? ' selected' : '' ?>><?= e(t('tests.stype_' . $ty)) ?></option><?php endforeach ?></select></div>
        <?php endif ?>
        <button class="btn btn-secondary btn-sm" type="submit" style="margin-bottom:4px"><?= e(t('common.save')) ?></button>
      </form>
      <div class="btn-row">
        <?php if (!$isToefl): ?>
          <?php foreach ([[-1, 'up', 'common.move_up', $si > 0], [1, 'down', 'common.move_down', $si < count($sections) - 1]] as [$dir, $ic, $lab, $show]): if (!$show) continue; ?>
          <form method="post" action="<?= e(url('tests/section')) ?>"><?= csrf_field() ?><input type="hidden" name="test_id" value="<?= $id ?>"><input type="hidden" name="section_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="op" value="move"><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="<?= e(t($lab) . ': ' . $s['title']) ?>"><?= icon($ic) ?></button></form>
          <?php endforeach ?>
          <?php if (count($sections) > 1): ?>
          <form method="post" action="<?= e(url('tests/section')) ?>" data-confirm="del-sec-<?= (int) $s['id'] ?>"><?= csrf_field() ?><input type="hidden" name="test_id" value="<?= $id ?>"><input type="hidden" name="section_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="op" value="remove"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?><?= e(t('tests.remove_section')) ?></button></form>
          <dialog id="del-sec-<?= (int) $s['id'] ?>" aria-labelledby="dst-<?= (int) $s['id'] ?>"><form method="dialog"><div class="dialog-body"><h2 id="dst-<?= (int) $s['id'] ?>"><?= e(t('tests.remove_section')) ?></h2><p><?= e(t('tests.remove_section_confirm', ['title' => $s['title']])) ?></p></div><div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-danger" value="ok"><?= e(t('common.remove')) ?></button></div></form></dialog>
          <?php endif ?>
        <?php endif ?>
        <a class="btn btn-primary btn-sm" href="<?= e(url('tests/pick', ['section' => $s['id']])) ?>"><?= icon('plus') ?><?= e(t('tests.add_questions')) ?></a>
      </div>
    </header>
    <p class="meta"><span class="num"><?= e(t('common.questions_n', ['n' => $n])) ?></span>
      <?php if ($isToefl): ?><span class="num"><?= e(t('tests.standard_n', ['n' => TOEFL_STANDARD[$s['section_type']]])) ?></span><?php endif ?>
    </p>
    <?php if ($isToefl && $n > 0 && $n !== TOEFL_STANDARD[$s['section_type']]): ?>
      <div class="alert alert-warning" style="margin:12px 0 0"><?= icon('alert') ?><span><?= e(t('tests.nonstandard')) ?></span></div>
    <?php endif ?>
    <?php if (!$s['questions']): ?>
      <p class="muted" style="margin:12px 0 0"><?= e(t('tests.section_empty')) ?></p>
    <?php else: ?>
    <ol class="sq-list" style="margin-top:12px">
      <?php $prevPassage = null; foreach ($s['questions'] as $qi => $q):
        $first = !$q['passage_id'] || $q['passage_id'] !== $prevPassage; $prevPassage = $q['passage_id']; ?>
      <?php if ($q['passage_id'] && $first): ?><li style="grid-template-columns:1fr;background:var(--green-50)" class="in-passage"><a class="small" style="font-weight:500" href="<?= e(url('passages/edit', ['id' => $q['passage_id']])) ?>"><?= icon($q['passage_type'] === 'listening' ? 'audio' : 'book') ?> <?= e($q['passage_title'] ?: t('passage.type_' . $q['passage_type']) . ' #' . $q['passage_id']) ?></a></li><?php endif ?>
      <li class="<?= $q['passage_id'] ? 'in-passage' : '' ?>" id="q-<?= (int) $q['id'] ?>">
        <span class="pos"><?= $qi + 1 ?></span>
        <span class="txt"><?= e(mb_strimwidth(preg_replace(['~\[/?u(?::[A-E])?\]~', '/\s+/'], ['', ' '], $q['prompt']), 0, 140, '…')) ?><?= $q['is_archived'] ? ' <span class="badge badge-danger">' . e(t('q.archived_badge')) . '</span>' : '' ?></span>
        <span class="btn-row">
          <?php if ($first): foreach ([['up', 'up', 'common.move_up'], ['down', 'down', 'common.move_down']] as [$op, $ic, $lab]): ?>
          <form method="post" action="<?= e(url('tests/question')) ?>"><?= csrf_field() ?><input type="hidden" name="section_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="question_id" value="<?= (int) $q['id'] ?>"><input type="hidden" name="op" value="<?= $op ?>"><button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="<?= e(t($lab) . ' ' . ($qi + 1)) ?>"><?= icon($ic) ?></button></form>
          <?php endforeach; endif ?>
          <form method="post" action="<?= e(url('tests/question')) ?>"><?= csrf_field() ?><input type="hidden" name="section_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="question_id" value="<?= (int) $q['id'] ?>"><input type="hidden" name="op" value="remove"><button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="<?= e(t('common.remove') . ' ' . ($qi + 1)) ?>"><?= icon('x') ?></button></form>
        </span>
      </li>
      <?php endforeach ?>
    </ol>
    <?php endif ?>
  </div>
  <?php endforeach ?>
</section>

<?php if (!$hasAttempts): ?>
<form method="post" action="<?= e(url('tests/delete')) ?>" data-confirm="del-test" class="section"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?><?= e(t('tests.delete')) ?></button></form>
<dialog id="del-test" aria-labelledby="del-test-t"><form method="dialog"><div class="dialog-body"><h2 id="del-test-t"><?= e(t('tests.delete')) ?></h2><p><?= e(t('tests.delete_confirm')) ?></p></div><div class="dialog-actions"><button class="btn btn-secondary" value="cancel"><?= e(t('common.cancel')) ?></button><button class="btn btn-danger" value="ok"><?= e(t('common.delete')) ?></button></div></form></dialog>
<?php else: ?>
<p class="hint section"><?= e(t('tests.delete_locked')) ?></p>
<?php endif ?>
<?php endif ?>

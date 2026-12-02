<?php if (!$progressRows): ?>
  <?= empty_state(t('classes.no_students')) ?>
<?php else: ?>
<section aria-labelledby="cp-title">
  <h2 id="cp-title" class="visually-hidden"><?= e(t('nav.progress')) ?></h2>
  <div class="table-wrap">
    <table class="table" data-sortable>
      <thead><tr>
        <?php foreach ([['users.name', 'text'], ['progress.done', 'num'], ['progress.avg_normal', 'num'], ['progress.last_toefl', 'num'], ['progress.weakest', 'text'], ['progress.last_activity', 'text']] as $i => [$lab, $type]): ?>
        <th<?= $type === 'num' ? ' class="num"' : '' ?>><button class="sort" type="button" data-col="<?= $i ?>" data-type="<?= $type ?>"><?= e(t($lab)) ?><?= icon('chevron-down') ?></button></th>
        <?php endforeach ?>
      </tr></thead>
      <tbody>
      <?php foreach ($progressRows as $r): ?>
        <tr>
          <td><a href="<?= e(url('progress/student', ['id' => $r['id'], 'class' => $class['id']])) ?>"><?= e($r['name']) ?></a></td>
          <td class="num"><?= $r['done'] ?></td>
          <td class="num" data-sort="<?= $r['avg_normal'] ?? '' ?>"><?= $r['avg_normal'] ?? '—' ?></td>
          <td class="num" data-sort="<?= $r['last_toefl'] ?? '' ?>"><?= $r['last_toefl'] ?? '—' ?></td>
          <td><?= e($r['weak'] ?? '—') ?></td>
          <td class="num" data-sort="<?= e($r['last'] ?? '') ?>"><?= e(fmt_date($r['last'])) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
</section>
<section class="card section" aria-labelledby="cs-title">
  <h2 id="cs-title"><?= e(t('progress.class_skills')) ?></h2>
  <p class="muted small"><?= e(t('progress.class_skills_note')) ?></p>
  <?php if (!$classSkills): ?><p class="muted"><?= e(t('progress.no_skills')) ?></p><?php else: ?><?= partial('progress/skill_bars', ['skills' => $classSkills]) ?><?php endif ?>
</section>
<?php endif ?>

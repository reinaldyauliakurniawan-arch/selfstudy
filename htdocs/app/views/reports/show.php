<style>@page { size: A4 portrait; margin: 15mm; }</style>
<p class="breadcrumb no-print"><a href="<?= e(role() === 'student' ? url('reports/index') : url('classes/show', ['id' => $r['class_id'], 'tab' => 'report'])) ?>"><?= e(role() === 'student' ? t('nav.reports') : $r['class_name']) ?></a></p>
<div class="btn-row no-print" style="justify-content:flex-end;max-width:900px;margin:0 auto 16px">
  <?php if ($r['issue_certificate'] && $r['certificate_number']): ?><a class="btn btn-secondary" href="<?= e(url('reports/certificate', ['id' => $r['id']])) ?>"><?= e(t('report.view_certificate')) ?></a><?php endif ?>
  <button class="btn btn-primary" type="button" data-print="<?= e(t('common.pdf_hint')) ?>"><?= icon('print') ?><?= e(t('common.download_pdf')) ?></button>
</div>
<?= partial('reports/doc', ['r' => $r]) ?>

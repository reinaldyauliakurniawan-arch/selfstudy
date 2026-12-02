<style>@page { size: A4 <?= $kind === 'certificates' ? 'landscape; margin: 0' : 'portrait; margin: 15mm' ?>; }</style>
<p class="breadcrumb no-print"><a href="<?= e(url('classes/show', ['id' => $class['id'], 'tab' => 'report'])) ?>"><?= e($class['name']) ?></a></p>
<div class="btn-row no-print" style="justify-content:space-between;margin-bottom:16px">
  <h1 style="margin:0"><?= e(t($kind === 'certificates' ? 'report.print_certs' : 'report.print_reports')) ?></h1>
  <?php if ($docs): ?><button class="btn btn-primary" type="button" data-print="<?= e(t('common.pdf_hint')) ?>"><?= icon('print') ?><?= e(t('common.download_pdf')) ?></button><?php endif ?>
</div>
<?php if (!$docs): ?>
  <?= empty_state(t($kind === 'certificates' ? 'report.no_certs' : 'report.no_released')) ?>
<?php endif ?>
<?php foreach ($docs as $r): ?>
  <div class="print-page">
    <?php if ($kind === 'certificates'): ?>
      <div class="cert-page"><div class="cert-scale"><?= cert_html(report_cert_data($r)) ?></div></div>
    <?php else: ?>
      <?= partial('reports/doc', ['r' => $r]) ?>
    <?php endif ?>
  </div>
<?php endforeach ?>

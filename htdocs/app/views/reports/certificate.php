<style>@page { size: A4 landscape; margin: 0; }</style>
<p class="breadcrumb no-print"><a href="<?= e(url('reports/show', ['id' => $r['id']])) ?>"><?= e(t('report.title')) ?></a></p>
<div class="btn-row no-print" style="justify-content:space-between;margin-bottom:16px">
  <h1 style="margin:0"><?= e(t('report.certificate')) ?></h1>
  <button class="btn btn-primary" type="button" data-print="<?= e(t('common.pdf_hint')) ?>"><?= icon('print') ?><?= e(t('common.download_pdf')) ?></button>
</div>
<div class="cert-page"><div class="cert-scale"><?= cert_html(report_cert_data($r)) ?></div></div>

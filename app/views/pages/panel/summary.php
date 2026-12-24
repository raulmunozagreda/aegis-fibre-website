<h1><?= e(t('summary.title')) ?></h1>

<div class="summary" data-source="<?= e(url('panel_summary_data')) ?>"
     data-loading="<?= e(t('summary.loading')) ?>" data-error="<?= e(t('summary.error')) ?>" data-empty="<?= e(t('summary.empty')) ?>">
<?php foreach ($charts as $chart): ?>
  <section class="summary__block">
    <h2><?= e($chart['title']) ?></h2>
    <div data-chart="<?= e($chart['id']) ?>"></div>
    <table class="summary__table">
      <caption class="visually-hidden"><?= e($chart['title']) ?></caption>
<?php foreach ($chart['rows'] as $row): ?>
      <tr><th scope="row"><?= e($row['label']) ?></th><td><?= e((string) $row['value']) ?></td></tr>
<?php endforeach ?>
    </table>
  </section>
<?php endforeach ?>
</div>
<script type="module" src="<?= e(asset('js/summary.js')) ?>"></script>

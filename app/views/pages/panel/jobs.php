<h1><?= e(t('panel.jobs')) ?></h1>
<p><a class="button" href="<?= e(url('panel_job_new')) ?>"><?= e(t('panel.job_new')) ?></a></p>

<form class="search" method="get" action="<?= e(url('panel_jobs')) ?>">
<?php
$all = ['' => t('panel.filter.all')];
$statuses = $phases = $services = $all;
foreach (JOB_STATUSES as $name) {
    $statuses[$name] = t("panel.job_status.$name");
}
foreach (PHASES as $name) {
    $phases[$name] = t("panel.phase.$name");
}
foreach (WORK_TYPES as $name) {
    $services[$name] = workName($name);
}
$orders = [];
foreach (JobFilters::ORDERS as $name) {
    $orders[$name] = t("panel.order.$name");
}
foreach ([
    'q' => [t('panel.search'), 'search', []],
    'status' => [t('panel.status'), 'select', $statuses],
    'phase' => [t('panel.current_phase'), 'select', $phases],
    'service' => [t('form.service'), 'select', $services],
    'order' => [t('panel.order'), 'select', $orders],
] as $field => [$label, $type, $options]) {
    $value = $filters[$field];
    $error = null;
    require dirname(__DIR__, 2) . '/partials/field.php';
}
?>
  <button class="button" type="submit"><?= e(t('panel.apply')) ?></button>
  <a href="<?= e(url('panel_jobs')) ?>"><?= e(t('panel.clear')) ?></a>
</form>

<p><?= e(t('panel.found') . ': ' . $total) ?></p>
<?php if ($jobs === []): ?>
<p><?= e(t('panel.jobs_empty')) ?></p>
<?php else: ?>
<?php require dirname(__DIR__, 2) . '/partials/job-list.php'; ?>
<?php endif ?>

<?php if ($pages > 1): ?>
<nav class="pages" aria-label="<?= e(t('panel.pages')) ?>">
<?php if ($number > 1): ?>
  <a href="<?= e(pageUrl('panel_jobs', JobFilters::toQuery($filters, $number - 1))) ?>"><?= e(t('panel.previous')) ?></a>
<?php endif ?>
  <span><?= e(t('panel.page') . " $number / $pages") ?></span>
<?php if ($number < $pages): ?>
  <a href="<?= e(pageUrl('panel_jobs', JobFilters::toQuery($filters, $number + 1))) ?>"><?= e(t('panel.next')) ?></a>
<?php endif ?>
</nav>
<?php endif ?>

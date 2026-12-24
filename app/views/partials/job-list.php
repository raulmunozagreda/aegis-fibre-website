<?php
// A list of jobs. Receives $jobs. $company is only in the rows of the full list.
?>
<ul class="inbox">
<?php foreach ($jobs as $job): ?>
  <li class="inbox__row">
    <a class="inbox__company" href="<?= e(pageUrl('panel_job', ['id' => $job['id']])) ?>"><?= e($job['title']) ?></a>
    <span><?= e($job['company'] ?? $job['area']) ?></span>
    <span><?= e(workName($job['service'])) ?><?php if ($job['phase'] !== null): ?> <?= e('· ' . t("panel.phase.{$job['phase']}")) ?><?php endif ?></span>
    <span><?= e(day($job['starts_on'])) ?></span>
    <span class="inbox__status"><span class="badge"><?= e(t("panel.job_status.{$job['status']}")) ?></span></span>
  </li>
<?php endforeach ?>
</ul>

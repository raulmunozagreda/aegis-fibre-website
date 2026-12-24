<p><a href="<?= e($id === null ? url('panel_jobs') : pageUrl('panel_job', ['id' => $id])) ?>">← <?= e(t('panel.cancel')) ?></a></p>
<h1><?= e($title) ?></h1>

<?php if ($clients === []): ?>
<p><?= e(t('panel.need_client')) ?></p>
<p><a class="button" href="<?= e(url('panel_client_new')) ?>"><?= e(t('panel.client_new')) ?></a></p>
<?php else: ?>
<form class="panel-form" method="post" action="<?= e(url($id === null ? 'panel_job_create' : 'panel_job_update')) ?>" novalidate>
  <?= csrfField() ?>

<?php if ($id !== null): ?>
  <input type="hidden" name="id" value="<?= e($id) ?>">
<?php endif ?>
<?php require dirname(__DIR__, 2) . '/partials/job-fields.php'; ?>
  <button class="button" type="submit"><?= e(t('panel.save_job')) ?></button>
</form>
<?php endif ?>

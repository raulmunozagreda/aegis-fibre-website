<p><a href="<?= e(url('panel_jobs')) ?>">← <?= e(t('panel.jobs_back')) ?></a></p>
<h1><?= e($job['title']) ?></h1>

<dl class="details">
  <div><dt><?= e(t('panel.client')) ?></dt><dd><a href="<?= e(pageUrl('panel_client', ['id' => $job['client_id']])) ?>"><?= e($job['company']) ?></a></dd></div>
  <div><dt><?= e(t('form.service')) ?></dt><dd><?= e(workName($job['service'])) ?></dd></div>
  <div><dt><?= e(t('panel.area')) ?></dt><dd><?= e($job['area'] ?? '—') ?></dd></div>
  <div><dt><?= e(t('panel.status')) ?></dt><dd><?= e(t("panel.job_status.{$job['status']}")) ?></dd></div>
  <div><dt><?= e(t('panel.starts_on')) ?></dt><dd><?= e(day($job['starts_on'])) ?></dd></div>
  <div><dt><?= e(t('panel.ends_on')) ?></dt><dd><?= e(day($job['ends_on'])) ?></dd></div>
  <div class="details__wide"><dt><?= e(t('panel.phases')) ?></dt><dd>
<?php if ($phases === []): ?>
    <?= e('—') ?>

<?php else: ?>
    <ul class="phases">
<?php foreach ($phases as $name): ?>
      <li class="badge<?php if ($name === $job['phase']): ?> badge--new<?php endif ?>"><?= e(t("panel.phase.$name")) ?><?php if ($name === $job['phase']): ?> <?= e('(' . t('panel.current') . ')') ?><?php endif ?></li>
<?php endforeach ?>
    </ul>
<?php endif ?>
  </dd></div>
<?php if ($job['message_id'] !== null): ?>
  <div class="details__wide"><dt><?= e(t('panel.message')) ?></dt><dd><a href="<?= e(pageUrl('panel_message', ['id' => $job['message_id']])) ?>"><?= e(t('panel.see_message')) ?></a></dd></div>
<?php endif ?>
</dl>
<p><a class="button button--quiet" href="<?= e(pageUrl('panel_job_edit', ['id' => $job['id']])) ?>"><?= e(t('panel.job_edit')) ?></a></p>

<h2><?= e(t('panel.notes')) ?></h2>
<form class="panel-form" method="post" action="<?= e(url('panel_note_add')) ?>" novalidate>
  <?= csrfField() ?>

  <input type="hidden" name="id" value="<?= e($job['id']) ?>">
  <div class="field<?php if ($noteError !== null): ?> is-wrong<?php endif ?>">
    <label for="note"><?= e(t('panel.note_new')) ?></label>
    <textarea id="note" name="note" rows="3" aria-describedby="note-error" aria-invalid="<?= e($noteError !== null ? 'true' : 'false') ?>"><?= e($note) ?></textarea>
    <p class="field__error" id="note-error"><?= e($noteError === null ? '' : t("error.$noteError")) ?></p>
  </div>
  <button class="button" type="submit"><?= e(t('panel.note_add')) ?></button>
</form>

<?php if ($notes !== []): ?>
<ul class="notes">
<?php foreach ($notes as $item): ?>
  <li>
    <p class="details__text"><?= e($item['body']) ?></p>
    <p class="notes__foot"><span><?= e(londonTime($item['created_at'])) ?></span> <a href="<?= e(pageUrl('panel_note_delete', ['id' => $item['id']])) ?>" aria-label="<?= e(t('panel.note_delete') . ' · ' . londonTime($item['created_at'])) ?>"><?= e(t('panel.note_delete')) ?></a></p>
  </li>
<?php endforeach ?>
</ul>
<?php endif ?>

<p class="panel-danger"><a href="<?= e(pageUrl('panel_job_delete', ['id' => $job['id']])) ?>"><?= e(t('panel.job_delete')) ?></a></p>

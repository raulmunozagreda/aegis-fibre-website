<p><a href="<?= e(url('panel')) ?>">← <?= e(t('panel.back')) ?></a></p>
<h1><?= e($message['company']) ?></h1>

<?php if ($message['is_old']): ?>
<p class="notice"><?= e(t('panel.old_text')) ?></p>
<?php endif ?>

<dl class="details">
  <div><dt><?= e(t('panel.person')) ?></dt><dd><?= e($message['name']) ?></dd></div>
  <div><dt><?= e(t('form.phone')) ?></dt><dd><a href="<?= e(phoneHref($message['phone'])) ?>"><?= e($message['phone']) ?></a></dd></div>
  <div><dt><?= e(t('form.email')) ?></dt><dd><a href="<?= e(emailHref($message['email'])) ?>"><?= e($message['email']) ?></a></dd></div>
  <div><dt><?= e(t('panel.reply_in')) ?></dt><dd><?= e(t("panel.language.{$message['language']}")) ?></dd></div>
  <div><dt><?= e(t('panel.work')) ?></dt><dd><?= e(workName($message['service'])) ?></dd></div>
  <div><dt><?= e(t('panel.received')) ?></dt><dd><?= e(londonTime($message['created_at'])) ?></dd></div>
  <div class="details__wide"><dt><?= e(t('panel.message')) ?></dt><dd class="details__text"><?= e($message['message'] ?? t('panel.no_message')) ?></dd></div>
</dl>

<?php if ($jobId === null): ?>
<p><a class="button button--quiet" href="<?= e(pageUrl('panel_convert', ['id' => $message['id']])) ?>"><?= e(t('panel.convert')) ?></a></p>
<?php else: ?>
<p><a href="<?= e(pageUrl('panel_job', ['id' => $jobId])) ?>"><?= e(t('panel.see_job')) ?></a></p>
<?php endif ?>

<form class="status-form" method="post" action="<?= e(url('panel_status')) ?>">
  <?= csrfField() ?>

  <input type="hidden" name="id" value="<?= e($message['id']) ?>">
  <label for="status"><?= e(t('panel.status')) ?></label>
  <select id="status" name="status">
<?php foreach (STATUSES as $name): ?>
    <option value="<?= e($name) ?>"<?php if ($name === $message['status']): ?> selected<?php endif ?>><?= e(t("panel.status.$name")) ?></option>
<?php endforeach ?>
  </select>
  <button class="button" type="submit"><?= e(t('panel.save')) ?></button>
</form>

<p class="panel-danger"><a href="<?= e(pageUrl('panel_delete', ['id' => $message['id']])) ?>"><?= e(t('panel.delete')) ?></a></p>

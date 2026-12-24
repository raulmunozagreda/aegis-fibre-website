<p><a href="<?= e(url('panel_clients')) ?>">← <?= e(t('panel.clients_back')) ?></a></p>
<h1><?= e($client['company']) ?></h1>

<dl class="details">
  <div><dt><?= e(t('panel.person')) ?></dt><dd><?= e($client['contact_name'] ?? '—') ?></dd></div>
  <div><dt><?= e(t('form.phone')) ?></dt><dd><?php if ($client['phone'] !== null): ?><a href="<?= e(phoneHref($client['phone'])) ?>"><?= e($client['phone']) ?></a><?php else: ?><?= e('—') ?><?php endif ?></dd></div>
  <div><dt><?= e(t('form.email')) ?></dt><dd><?php if ($client['email'] !== null): ?><a href="<?= e(emailHref($client['email'])) ?>"><?= e($client['email']) ?></a><?php else: ?><?= e('—') ?><?php endif ?></dd></div>
</dl>
<p><a class="button button--quiet" href="<?= e(pageUrl('panel_client_edit', ['id' => $client['id']])) ?>"><?= e(t('panel.client_edit')) ?></a></p>

<h2><?= e(t('panel.jobs')) ?></h2>
<p><a class="button" href="<?= e(pageUrl('panel_job_new', ['client' => $client['id']])) ?>"><?= e(t('panel.job_new')) ?></a></p>
<?php if ($jobs === []): ?>
<p><?= e(t('panel.client_no_jobs')) ?></p>
<?php else: ?>
<?php require dirname(__DIR__, 2) . '/partials/job-list.php'; ?>
<?php endif ?>

<p class="panel-danger"><a href="<?= e(pageUrl('panel_client_delete', ['id' => $client['id']])) ?>"><?= e(t('panel.client_delete')) ?></a></p>

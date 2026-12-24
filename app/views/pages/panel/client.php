<p><a href="<?= e(url('panel_clients')) ?>">← <?= e(t('panel.clients_back')) ?></a></p>
<h1><?= e($client['company']) ?></h1>

<dl class="details">
  <div><dt><?= e(t('panel.person')) ?></dt><dd><?= e($client['contact_name'] ?? '—') ?></dd></div>
  <div><dt><?= e(t('form.phone')) ?></dt><dd><?php if ($client['phone'] !== null): ?><a href="<?= e(phoneHref($client['phone'])) ?>"><?= e($client['phone']) ?></a><?php else: ?><?= e('—') ?><?php endif ?></dd></div>
  <div><dt><?= e(t('form.email')) ?></dt><dd><?php if ($client['email'] !== null): ?><a href="<?= e(emailHref($client['email'])) ?>"><?= e($client['email']) ?></a><?php else: ?><?= e('—') ?><?php endif ?></dd></div>
</dl>
<p><a class="button button--quiet" href="<?= e(pageUrl('panel_client_edit', ['id' => $client['id']])) ?>"><?= e(t('panel.client_edit')) ?></a></p>

<p class="panel-danger"><a href="<?= e(pageUrl('panel_client_delete', ['id' => $client['id']])) ?>"><?= e(t('panel.client_delete')) ?></a></p>

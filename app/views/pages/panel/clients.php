<h1><?= e(t('panel.clients')) ?></h1>
<p><a class="button" href="<?= e(url('panel_client_new')) ?>"><?= e(t('panel.client_new')) ?></a></p>

<?php if ($clients === []): ?>
<p><?= e(t('panel.clients_empty')) ?></p>
<?php else: ?>
<ul class="inbox">
<?php foreach ($clients as $client): ?>
  <li class="inbox__row inbox__row--client">
    <a class="inbox__company" href="<?= e(pageUrl('panel_client', ['id' => $client['id']])) ?>"><?= e($client['company']) ?></a>
    <span><?= e($client['contact_name']) ?></span>
    <span><?= e(t('panel.jobs') . ': ' . $client['jobs']) ?></span>
  </li>
<?php endforeach ?>
</ul>
<?php endif ?>

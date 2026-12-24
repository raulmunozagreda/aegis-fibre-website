<p><a href="<?= e(pageUrl('panel_message', ['id' => $message['id']])) ?>">← <?= e(t('panel.cancel')) ?></a></p>
<h1><?= e($title) ?></h1>

<form class="panel-form" method="post" action="<?= e(url('panel_converted')) ?>" novalidate>
  <?= csrfField() ?>

  <input type="hidden" name="id" value="<?= e($message['id']) ?>">

  <fieldset class="ticks">
    <legend><?= e(t('panel.client')) ?></legend>
    <label><input type="radio" name="client_mode" value="new"<?php if ($mode === 'new'): ?> checked<?php endif ?>> <?= e(t('panel.client_new')) ?></label>
<?php if ($clients !== []): ?>
    <label><input type="radio" name="client_mode" value="existing"<?php if ($mode === 'existing'): ?> checked<?php endif ?>> <?= e(t('panel.client_existing')) ?></label>
<?php endif ?>
  </fieldset>

<?php if ($clients !== []): ?>
<?php
    [$field, $label, $type, $value, $error] = ['client_id', t('panel.client_existing'), 'select', $job['client_id'], $errors['client_id'] ?? null];
    $options = ['' => t('form.choose')] + $clients;
    require dirname(__DIR__, 2) . '/partials/field.php';
?>
<?php endif ?>

  <h2><?= e(t('panel.client_new')) ?></h2>
<?php
foreach (['company' => [t('form.company'), 'text'], 'contact_name' => [t('panel.person'), 'text'], 'phone' => [t('form.phone'), 'tel'], 'email' => [t('form.email'), 'email']] as $field => [$label, $type]) {
    $value = $client[$field];
    $error = $errors[$field] ?? null;
    require dirname(__DIR__, 2) . '/partials/field.php';
}
?>

  <h2><?= e(t('panel.job')) ?></h2>
<?php
// The client has been chosen above, so the job fields do not ask for it
$values = $job;
unset($clients);
require dirname(__DIR__, 2) . '/partials/job-fields.php';
?>
  <button class="button" type="submit"><?= e(t('panel.convert_save')) ?></button>
</form>

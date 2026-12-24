<p><a href="<?= e($id === null ? url('panel_clients') : pageUrl('panel_client', ['id' => $id])) ?>">← <?= e(t('panel.cancel')) ?></a></p>
<h1><?= e($title) ?></h1>

<form class="panel-form" method="post" action="<?= e(url($id === null ? 'panel_client_create' : 'panel_client_update')) ?>" novalidate>
  <?= csrfField() ?>

<?php if ($id !== null): ?>
  <input type="hidden" name="id" value="<?= e($id) ?>">
<?php endif ?>
<?php
foreach (['company' => [t('form.company'), 'text'], 'contact_name' => [t('panel.person'), 'text'], 'phone' => [t('form.phone'), 'tel'], 'email' => [t('form.email'), 'email']] as $field => [$label, $type]) {
    $value = $values[$field];
    $error = $errors[$field] ?? null;
    require dirname(__DIR__, 2) . '/partials/field.php';
}
?>
  <button class="button" type="submit"><?= e(t('panel.save_client')) ?></button>
</form>

<?php
// The fields of a job. Receives $values and $errors. $clients (number => company) is only given
// when the client is chosen here.
if (isset($clients)) {
    [$field, $label, $type, $value, $error] = ['client_id', t('panel.client'), 'select', $values['client_id'], $errors['client_id'] ?? null];
    $options = ['' => t('form.choose')] + $clients;
    require __DIR__ . '/field.php';
}
$services = ['' => t('form.choose')];
foreach (WORK_TYPES as $name) {
    $services[$name] = workName($name);
}
$statuses = [];
foreach (JOB_STATUSES as $name) {
    $statuses[$name] = t("panel.job_status.$name");
}
foreach ([
    'title' => [t('panel.job_title'), 'text', []],
    'service' => [t('form.service'), 'select', $services],
    'area' => [t('panel.area'), 'text', []],
    'starts_on' => [t('panel.starts_on'), 'date', []],
    'ends_on' => [t('panel.ends_on'), 'date', []],
    'status' => [t('panel.status'), 'select', $statuses],
] as $field => [$label, $type, $options]) {
    $value = $values[$field];
    $error = $errors[$field] ?? null;
    require __DIR__ . '/field.php';
}
?>
<fieldset class="ticks">
  <legend><?= e(t('panel.phases')) ?></legend>
<?php foreach (PHASES as $name): ?>
  <label><input type="checkbox" name="phases[]" value="<?= e($name) ?>"<?php if (in_array($name, $values['phases'], true)): ?> checked<?php endif ?>> <?= e(t("panel.phase.$name")) ?></label>
<?php endforeach ?>
</fieldset>
<?php
$options = ['' => t('panel.phase.none')];
foreach (PHASES as $name) {
    $options[$name] = t("panel.phase.$name");
}
[$field, $label, $type, $value, $error] = ['phase', t('panel.current_phase'), 'select', $values['phase'], $errors['phase'] ?? null];
require __DIR__ . '/field.php';

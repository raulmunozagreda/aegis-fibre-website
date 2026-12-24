<?php
// One field of a panel form. Receives $field, $label, $type ('text', 'date', 'select'...),
// $value, $error (code or null), and $options (value => text) for a select.
?>
<div class="field<?php if ($error !== null): ?> is-wrong<?php endif ?>">
  <label for="<?= e($field) ?>"><?= e($label) ?></label>
<?php if ($type === 'select'): ?>
  <select id="<?= e($field) ?>" name="<?= e($field) ?>" aria-describedby="<?= e($field) ?>-error" aria-invalid="<?= e($error !== null ? 'true' : 'false') ?>">
<?php foreach ($options as $key => $text): ?>
    <option value="<?= e($key) ?>"<?php if ((string) $key === $value): ?> selected<?php endif ?>><?= e($text) ?></option>
<?php endforeach ?>
  </select>
<?php else: ?>
  <input id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>" autocomplete="off" aria-describedby="<?= e($field) ?>-error" aria-invalid="<?= e($error !== null ? 'true' : 'false') ?>">
<?php endif ?>
  <p class="field__error" id="<?= e($field) ?>-error"><?= e($error === null ? '' : t("error.$error")) ?></p>
</div>

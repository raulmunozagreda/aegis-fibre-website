<?php
// Receives $values (what was typed), $errors (field => error) and $notice (text key or null).
$inputs = [
    'company' => ['type' => 'text', 'autocomplete' => 'organization', 'required' => true],
    'name' => ['type' => 'text', 'autocomplete' => 'name', 'required' => true],
    'phone' => ['type' => 'tel', 'autocomplete' => 'tel', 'required' => true],
    'email' => ['type' => 'email', 'autocomplete' => 'email', 'required' => true],
];
$messages = [];
foreach (['company_required', 'company_long', 'name_required', 'name_long', 'phone_required', 'phone_long', 'phone_chars', 'phone_short', 'email_required', 'email_long', 'email_invalid', 'service_required', 'message_long', 'privacy_required'] as $code) {
    $messages[$code] = t("error.$code");
}
?>
<form class="contact-form" id="form" method="post" action="<?= e(url('contact')) ?>#form" data-messages="<?= e(json_encode($messages)) ?>">
  <h3><?= e(t('form.title')) ?></h3>
<?php if ($notice !== null): ?>
  <p class="notice" role="alert"><?= e(t($notice)) ?><?php if (in_array($notice, ['form.not_saved', 'form.too_many'], true)): ?> <a href="<?= e(phoneHref(company('phone'))) ?>"><?= e(company('phone')) ?></a><?php endif ?></p>
<?php endif ?>
  <?= csrfField() ?>

  <div class="trap" aria-hidden="true">
    <label for="website">Website</label>
    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
  </div>

<?php foreach (['company', 'name', 'phone', 'email', 'service', 'message', 'privacy'] as $field): ?>
  <div class="field<?php if (in_array($field, ['service', 'message', 'privacy'], true)): ?> field--wide<?php endif ?><?php if ($field === 'privacy'): ?> field--check<?php endif ?><?php if (isset($errors[$field])): ?> is-wrong<?php endif ?>">
<?php if ($field === 'privacy'): ?>
    <input id="privacy" name="privacy" type="checkbox" value="1" required aria-describedby="privacy-error" aria-invalid="<?= e(isset($errors[$field]) ? 'true' : 'false') ?>"<?php if ($values[$field] === '1'): ?> checked<?php endif ?>>
    <label for="privacy"><?= e(t('form.privacy')) ?> <a href="<?= e(url('privacy')) ?>" target="_blank"><?= e(t('privacy.title')) ?></a></label>
<?php else: ?>
    <label for="<?= e($field) ?>"><?= e(t("form.$field")) ?><?php if ($field === 'message'): ?> <span><?= e(t('form.optional')) ?></span><?php endif ?></label>
<?php if ($field === 'service'): ?>
    <select id="service" name="service" required aria-describedby="service-error" aria-invalid="<?= e(isset($errors[$field]) ? 'true' : 'false') ?>">
      <option value=""><?= e(t('form.choose')) ?></option>
<?php foreach (WORK_TYPES as $name): ?>
      <option value="<?= e($name) ?>"<?php if ($name === $values['service']): ?> selected<?php endif ?>><?= e(t("service.$name.title")) ?></option>
<?php endforeach ?>
    </select>
<?php elseif ($field === 'message'): ?>
    <textarea id="message" name="message" rows="4" aria-describedby="message-error" aria-invalid="<?= e(isset($errors[$field]) ? 'true' : 'false') ?>"><?= e($values['message']) ?></textarea>
<?php else: ?>
    <input id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($inputs[$field]['type']) ?>" autocomplete="<?= e($inputs[$field]['autocomplete']) ?>" value="<?= e($values[$field]) ?>" aria-describedby="<?= e($field) ?>-error" aria-invalid="<?= e(isset($errors[$field]) ? 'true' : 'false') ?>"<?php if ($inputs[$field]['required']): ?> required<?php endif ?>>
<?php endif ?>
<?php endif ?>
    <p class="field__error" id="<?= e($field) ?>-error" aria-live="polite"><?= e(isset($errors[$field]) ? $messages[$errors[$field]] : '') ?></p>
  </div>
<?php endforeach ?>

<?php if (isDemo()): ?>
  <p><small><?= e(t('demo.form_note')) ?></small></p>
<?php endif ?>
  <button class="button button--large" type="submit"><?= e(t('form.send')) ?></button>
</form>

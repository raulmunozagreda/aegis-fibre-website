<h1><?= e($title) ?></h1>
<p><strong><?= e($what) ?></strong></p>
<p><?= e($text) ?></p>

<form class="delete-form" method="post" action="<?= e($action) ?>">
  <?= csrfField() ?>

<?php foreach ($fields as $name => $value): ?>
  <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
<?php endforeach ?>
  <button class="button button--danger" type="submit"><?= e(t('panel.delete_yes')) ?></button>
  <a class="button button--quiet" href="<?= e($cancel) ?>"><?= e(t('panel.cancel')) ?></a>
</form>

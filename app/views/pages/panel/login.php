<form class="login" method="post" action="<?= e(pageUrl('panel_enter', $query)) ?>">
  <h1><?= e(t('panel.log_in')) ?></h1>
  <?= csrfField() ?>

  <label for="password"><?= e(t('panel.password')) ?></label>
  <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
  <button class="button" type="submit"><?= e(t('panel.enter')) ?></button>
</form>

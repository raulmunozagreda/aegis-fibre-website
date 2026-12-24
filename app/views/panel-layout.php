<!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · <?= e(t('panel.panel')) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/shield.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/panel.css')) ?>">
</head>
<body class="panel">
  <a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
  <header class="panel-header">
    <a class="panel-header__logo" href="<?= e(url('panel')) ?>">
      <img src="<?= e(asset('img/shield.svg')) ?>" alt="" width="36" height="36">
      <?= e(t('panel.panel')) ?>

    </a>
    <a href="<?= e(pageUrl($page, $query, otherLang())) ?>" lang="<?= e(otherLang()) ?>" hreflang="<?= e(otherLang()) ?>"><?= e(t('nav.switch')) ?></a>
<?php if ($page !== 'panel_login'): ?>
    <form method="post" action="<?= e(url('panel_logout')) ?>">
      <?= csrfField() ?>

      <button class="link-button" type="submit"><?= e(t('panel.log_out')) ?></button>
    </form>
<?php endif ?>
  </header>
<?php if ($page !== 'panel_login'): ?>
  <nav class="panel-menu" aria-label="<?= e(t('panel.menu')) ?>">
<?php foreach (['panel_summary' => 'summary.title', 'panel' => 'panel.messages', 'panel_jobs' => 'panel.jobs', 'panel_clients' => 'panel.clients'] as $target => $text): ?>
    <a href="<?= e(url($target)) ?>"<?php if (panelSection($page) === $target): ?> aria-current="page"<?php endif ?>><?= e(t($text)) ?></a>
<?php endforeach ?>
  </nav>
<?php endif ?>
  <main id="main" class="panel-main">
<?php if (isDemo()): require __DIR__ . '/partials/demo-bar.php'; endif ?>
<?php if ($notice !== null): ?>
    <p class="notice<?php if (in_array($notice, GOOD_NOTICES, true)): ?> notice--good<?php endif ?>" role="alert"><?= e(t($notice)) ?></p>
<?php endif ?>
<?= $content ?>
  </main>
</body>
</html>

<!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · <?= e(company('name')) ?></title>
  <meta name="description" content="<?= e(t('meta.description')) ?>">
<?php if ($page !== 'not_found'): ?>
  <link rel="alternate" hreflang="en" href="<?= e(company('site_url') . url($page, 'en')) ?>">
  <link rel="alternate" hreflang="es" href="<?= e(company('site_url') . url($page, 'es')) ?>">
<?php endif ?>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/shield.svg')) ?>">
  <link rel="preload" href="/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <!-- Runs before painting: without JS the menu links must stay visible -->
  <script>document.documentElement.classList.add('js')</script>
  <script src="<?= e(asset('js/menu.js')) ?>" defer></script>
<?php if ($page === 'home'): ?>
  <script src="<?= e(asset('js/form.js')) ?>" type="module"></script>
  <script src="<?= e(asset('js/animations.js')) ?>" type="module"></script>
<?php endif ?>
</head>
<body>
  <a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
<?php require __DIR__ . '/partials/header.php' ?>
  <main id="main">
<?php if (isDemo()): $layoutName = 'public'; require __DIR__ . '/partials/demo-bar.php'; endif ?>
<?= $content ?>
  </main>
<?php require __DIR__ . '/partials/footer.php' ?>
</body>
</html>

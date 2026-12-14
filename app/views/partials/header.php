<header class="site-header">
  <div class="site-header__bar">
    <a class="site-header__logo" href="<?= e(url('home')) ?>" aria-label="<?= e(company('name') . ' · ' . t('nav.home')) ?>">
      <picture>
        <source media="(max-width: 359px)" srcset="<?= e(asset('img/shield.svg')) ?>">
        <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="530" height="176">
      </picture>
    </a>

    <nav class="site-nav" id="site-nav" aria-label="<?= e(t('nav.label')) ?>">
      <a href="<?= e(url('home')) ?>#services"><?= e(t('nav.services')) ?></a>
      <a href="<?= e(url('home')) ?>#how-we-work"><?= e(t('nav.how')) ?></a>
      <a href="<?= e(url('home')) ?>#contact"><?= e(t('nav.contact')) ?></a>
      <a href="<?= e(url($page, otherLang())) ?>" lang="<?= e(otherLang()) ?>" hreflang="<?= e(otherLang()) ?>" aria-label="<?= e(t('nav.switch_label')) ?>"><?= e(t('nav.switch')) ?></a>
    </nav>

<?php if (hasCompany('phone')): ?>
    <a class="site-header__phone" href="<?= e(phoneHref(company('phone'))) ?>" aria-label="<?= e(t('nav.call') . ': ' . company('phone')) ?>">
<?php else: ?>
    <span class="site-header__phone">
<?php endif ?>
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M5 3h4l2 5-2.5 1.8a12 12 0 0 0 5.7 5.7L16 13l5 2v4a2 2 0 0 1-2.2 2A17 17 0 0 1 3 5.2 2 2 0 0 1 5 3z"/></svg>
      <span><?= e(company('phone')) ?></span>
<?php if (hasCompany('phone')): ?>
    </a>
<?php else: ?>
    </span>
<?php endif ?>

    <a class="button site-header__quote" href="<?= e(url('home')) ?>#contact">
      <span class="only-narrow"><?= e(t('nav.quote_short')) ?></span>
      <span class="only-wide"><?= e(t('nav.quote')) ?></span>
    </a>

    <button class="site-header__toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?= e(t('nav.menu')) ?>">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>

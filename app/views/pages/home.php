<section class="hero">
  <div class="hero__text">
    <h1><?= e(t('home.heading')) ?> <span><?= e(t('home.heading_accent')) ?></span></h1>
    <p class="lead"><?= e(t('home.lead')) ?></p>
    <a class="button button--large button--light" href="#contact"><?= e(t('nav.contact_us')) ?></a>
  </div>
  <div class="hero__picture">
  <img src="/img/photos/hero-1600.webp"
       srcset="/img/photos/hero-800.webp 800w, /img/photos/hero-1600.webp 1600w"
       sizes="(min-width: 960px) 65vw, 100vw"
       width="1600" height="1400" alt="<?= e(t('home.photo_alt')) ?>" fetchpriority="high">
<?php require dirname(__DIR__) . '/partials/sweep.php' ?>
  </div>
</section>

<section class="section about" id="about">
  <div>
    <p class="eyebrow"><?= e(t('nav.about')) ?></p>
    <h2><?= e(t('about.title')) ?></h2>
<?php foreach (tList('about.text') as $text): ?>
    <p><?= e($text) ?></p>
<?php endforeach ?>
  </div>
  <dl class="facts">
<?php foreach (tList('about.fact') as $i => $fact): ?>
    <div>
      <dt><?= e($fact) ?></dt>
      <dd><?= e(t('about.fact_' . ($i + 1) . '_text')) ?></dd>
    </div>
<?php endforeach ?>
  </dl>
</section>

<section class="services" id="services">
  <p class="eyebrow"><?= e(t('nav.services')) ?></p>
  <h2><?= e(t('home.services')) ?></h2>
<?php foreach (SERVICES as $name): ?>
  <article class="service">
    <div class="service__picture">
      <img src="<?= e(asset("img/photos/$name.webp")) ?>" width="800" height="600" alt="<?= e(t("service.$name.photo_alt")) ?>" loading="lazy">
<?php require dirname(__DIR__) . '/partials/sweep.php' ?>
    </div>
    <div class="service__text">
      <h3><?= e(t("service.$name.title")) ?></h3>
      <ul>
<?php foreach (tList("service.$name.item") as $item): ?>
        <li><?= e($item) ?></li>
<?php endforeach ?>
      </ul>
      <a class="button" href="<?= e(url('home') . "?service=$name#form") ?>" aria-label="<?= e(t('service.button') . ': ' . t("service.$name.title")) ?>"><?= e(t('service.button')) ?></a>
    </div>
  </article>
<?php endforeach ?>
</section>
<section class="section section--navy how" id="how-we-work">
  <p class="eyebrow"><?= e(t('nav.how')) ?></p>
  <h2><?= e(t('home.how')) ?></h2>
  <p class="lead"><?= e(t('how.text')) ?></p>
</section>

<section class="section contact" id="contact">
  <div>
    <p class="eyebrow"><?= e(t('contact.label')) ?></p>
    <h2><?= e(t('home.contact')) ?></h2>
    <p><?= e(t('contact.text')) ?></p>
    <dl>
      <dt><?= e(t('contact.phone')) ?></dt>
      <dd>
<?php if (hasCompany('phone')): ?>
        <a href="<?= e(phoneHref(company('phone'))) ?>"><?= e(company('phone')) ?></a>
<?php else: ?>
        <?= e(company('phone')) ?>

<?php endif ?>
      </dd>
      <dt><?= e(t('contact.email')) ?></dt>
      <dd>
<?php if (hasCompany('email')): ?>
        <a href="mailto:<?= e(company('email')) ?>"><?= e(company('email')) ?></a>
<?php else: ?>
        <?= e(company('email')) ?>

<?php endif ?>
      </dd>
      <dt><?= e(t('contact.area')) ?></dt>
      <dd><?= e(t('contact.area_text')) ?></dd>
    </dl>
  </div>
<?php require dirname(__DIR__) . '/partials/contact-form.php' ?>
</section>

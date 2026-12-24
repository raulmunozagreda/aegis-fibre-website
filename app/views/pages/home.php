<section class="hero">
  <img class="hero__bg" src="/img/photos/hero-1600.webp"
       srcset="/img/photos/hero-800.webp 800w, /img/photos/hero-1600.webp 1600w" sizes="100vw"
       width="1600" height="1400" alt="<?= e(t('home.photo_alt')) ?>" fetchpriority="high">
  <p class="eyebrow"><?= e(t('home.kicker')) ?></p>
  <h1><?= e(t('home.heading')) ?> <?= e(t('home.heading_accent')) ?></h1>
  <p class="lead"><?= e(t('home.lead')) ?></p>
  <a class="button button--large" href="#contact"><?= e(t('nav.contact_us')) ?></a>
</section>

<section class="section about" id="about">
  <div>
    <p class="eyebrow"><?= e(t('nav.about')) ?></p>
    <h2><?= e(t('about.title')) ?></h2>
<?php foreach (tList('about.text') as $text): ?>
    <p><?= e($text) ?></p>
<?php endforeach ?>
    <dl class="facts">
<?php foreach (tList('about.fact') as $i => $fact): ?>
      <div>
        <dt><?= e($fact) ?></dt>
        <dd><?= e(t('about.fact_' . ($i + 1) . '_text')) ?></dd>
      </div>
<?php endforeach ?>
    </dl>
  </div>
  <img class="about__picture" src="<?= e(asset('img/photos/network.webp')) ?>" width="1200" height="750" alt="<?= e(t('about.photo_alt')) ?>" loading="lazy">
</section>

<section class="section section--navy services" id="services">
  <p class="eyebrow"><?= e(t('nav.services')) ?></p>
  <h2><?= e(t('home.services')) ?></h2>
  <div class="cards">
<?php foreach (SERVICES as $name): ?>
    <article class="service">
      <img src="<?= e(asset("img/photos/$name.webp")) ?>" width="1200" height="750" alt="<?= e(t("service.$name.photo_alt")) ?>" loading="lazy">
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
  </div>
</section>

<section class="section how" id="how-we-work">
  <p class="eyebrow"><?= e(t('nav.how')) ?></p>
  <h2><?= e(t('home.how')) ?></h2>
  <p class="lead"><?= e(t('how.text')) ?></p>
  <ol class="route" aria-label="<?= e(t('how.route')) ?>">
<?php foreach (tList('how.step') as $step): ?>
    <li><?= e($step) ?></li>
<?php endforeach ?>
  </ol>
  <p class="route__branch"><strong><?= e('A55') ?></strong> <?= e(t('how.blocked')) ?></p>
</section>

<section class="section cta">
  <h2><?= e(t('cta.title')) ?></h2>
  <a class="button button--large button--light" href="#contact"><?= e(t('cta.button')) ?></a>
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

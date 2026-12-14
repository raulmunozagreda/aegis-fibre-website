<section class="hero">
  <div class="hero__text">
    <h1><?= e(t('home.heading')) ?></h1>
    <p class="lead"><?= e(t('home.lead')) ?></p>
    <a class="button button--large" href="#quote"><?= e(t('nav.quote')) ?></a>
  </div>
  <img class="hero__photo" src="/img/photos/hero-1600.webp"
       srcset="/img/photos/hero-800.webp 800w, /img/photos/hero-1600.webp 1600w"
       sizes="(min-width: 960px) 55vw, 100vw"
       width="1600" height="1400" alt="<?= e(t('home.photo_alt')) ?>" fetchpriority="high">
</section>

<section class="section" id="services">
  <h2><?= e(t('home.services')) ?></h2>
  <div class="services">
<?php foreach (SERVICES as $name): ?>
    <article class="service">
      <img src="/img/photos/<?= e($name) ?>.webp" width="800" height="600" alt="<?= e(t("service.$name.photo_alt")) ?>" loading="lazy">
      <h3><?= e(t("service.$name.title")) ?></h3>
      <p><?= e(t("service.$name.text")) ?></p>
      <ul>
<?php foreach (tList("service.$name.item") as $item): ?>
        <li><?= e($item) ?></li>
<?php endforeach ?>
      </ul>
      <a class="button button--quiet" href="<?= e(url('home') . "?service=$name#quote") ?>"><?= e(t("service.$name.button")) ?></a>
    </article>
<?php endforeach ?>
  </div>
</section>

<section class="section section--navy" id="how-we-work">
  <h2><?= e(t('home.how')) ?></h2>
  <p class="lead"><?= e(t('how.text')) ?></p>
</section>

<section class="section contact" id="contact">
  <div>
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
<?php require dirname(__DIR__) . '/partials/quote-form.php' ?>
</section>

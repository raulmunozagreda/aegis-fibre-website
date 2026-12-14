<article class="section section--first prose">
  <h1><?= e(t('privacy.title')) ?></h1>
  <p><?= e(t('privacy.updated')) ?></p>
<?php foreach (['who', 'what', 'why', 'share', 'keep', 'cookies', 'rights', 'complain'] as $part): ?>
  <h2><?= e(t("privacy.$part.title")) ?></h2>
  <p><?= e(t("privacy.$part.text")) ?></p>
<?php if ($part === 'who'): ?>
  <address>
    <?= e(company('name')) ?><br>
    <?= e(company('registered_office')) ?><br>
    <a href="mailto:<?= e(company('email')) ?>"><?= e(company('email')) ?></a><br>
    <a href="<?= e(phoneHref(company('phone'))) ?>"><?= e(company('phone')) ?></a>
  </address>
<?php endif ?>
<?php if (tList("privacy.$part.item") !== []): ?>
  <ul>
<?php foreach (tList("privacy.$part.item") as $item): ?>
    <li><?= e($item) ?></li>
<?php endforeach ?>
  </ul>
<?php endif ?>
<?php if ($part === 'complain'): ?>
  <p><a href="https://ico.org.uk/make-a-complaint/">ico.org.uk/make-a-complaint</a></p>
<?php endif ?>
<?php endforeach ?>
</article>

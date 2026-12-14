<article class="section section--first prose">
  <h1><?= e(t('legal.title')) ?></h1>
  <p><?= e(t('legal.text')) ?></p>
  <dl>
    <dt><?= e(t('legal.name')) ?></dt>
    <dd><?= e(company('name')) ?></dd>
    <dt><?= e(t('legal.type')) ?></dt>
    <dd><?= e(t('legal.type_value')) ?></dd>
    <dt><?= e(t('legal.number')) ?></dt>
    <dd><?= e(company('registration_number')) ?></dd>
    <dt><?= e(t('legal.place')) ?></dt>
    <dd><?= e(company('registration_place')) ?></dd>
    <dt><?= e(t('legal.office')) ?></dt>
    <dd><?= e(company('registered_office')) ?></dd>
    <dt><?= e(t('legal.vat')) ?></dt>
    <dd><?= e(company('vat_number')) ?></dd>
    <dt><?= e(t('contact.email')) ?></dt>
    <dd><a href="mailto:<?= e(company('email')) ?>"><?= e(company('email')) ?></a></dd>
    <dt><?= e(t('contact.phone')) ?></dt>
    <dd><a href="<?= e(phoneHref(company('phone'))) ?>"><?= e(company('phone')) ?></a></dd>
  </dl>
  <h2><?= e(t('legal.photos')) ?></h2>
  <p><?= e(t('legal.photos_text')) ?></p>
  <ul>
<?php /* The licence of these two asks for the author, the source and the licence in sight */ ?>
    <li><?= e(t('service.ducts.title')) ?>: <a href="https://www.flickr.com/photos/107803477@N08/14440378770">BDUK broadband</a>, btphotosbduk, <a href="https://creativecommons.org/licenses/by/2.0/">CC BY 2.0</a></li>
    <li><?= e(t('service.cabling.title')) ?>: <a href="https://www.flickr.com/photos/59595815@N03/48844065221">Splicing fiber optic cables</a>, MTA C&amp;D – East Side Access, <a href="https://creativecommons.org/licenses/by/2.0/">CC BY 2.0</a></li>
  </ul>
</article>

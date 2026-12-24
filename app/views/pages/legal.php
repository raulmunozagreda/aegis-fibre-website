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
</article>

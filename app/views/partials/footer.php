<footer class="site-footer">
  <p><?= e(company('name')) ?><br><small><?= e(t('footer.photos')) ?></small></p>
  <nav aria-label="<?= e(t('footer.label')) ?>">
    <a href="<?= e(url('privacy')) ?>"><?= e(t('privacy.title')) ?></a>
    <a href="<?= e(url('legal')) ?>"><?= e(t('legal.title')) ?></a>
  </nav>
</footer>

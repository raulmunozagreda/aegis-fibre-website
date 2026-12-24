<p class="demo-bar">
  <?= e(t('demo.notice')) ?>

<?php if ($layoutName !== 'panel'): ?>
  <a href="<?= e(url('panel_login')) ?>"><?= e(t('demo.try')) ?></a>
<?php endif ?>
</p>

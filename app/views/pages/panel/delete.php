<h1><?= e(t('panel.delete_title')) ?></h1>
<p><strong><?= e($message['company']) ?></strong> · <?= e($message['name']) ?> · <?= e(londonTime($message['created_at'])) ?></p>
<p><?= e(t('panel.delete_text')) ?></p>

<form class="delete-form" method="post" action="<?= e(url('panel_remove')) ?>">
  <?= csrfField() ?>

  <input type="hidden" name="id" value="<?= e($message['id']) ?>">
  <button class="button button--danger" type="submit"><?= e(t('panel.delete_yes')) ?></button>
  <a class="button button--quiet" href="<?= e(pageUrl('panel_message', ['id' => $message['id']])) ?>"><?= e(t('panel.cancel')) ?></a>
</form>

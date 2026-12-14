<h1><?= e(t('panel.messages')) ?></h1>

<nav class="filters" aria-label="<?= e(t('panel.filter')) ?>">
  <a href="<?= e(url('panel')) ?>"<?php if ($status === null): ?> aria-current="page"<?php endif ?>><?= e(t('panel.filter.all')) ?> <span><?= e(array_sum($counts)) ?></span></a>
<?php foreach (STATUSES as $name): ?>
  <a href="<?= e(pageUrl('panel', ['status' => $name])) ?>"<?php if ($status === $name): ?> aria-current="page"<?php endif ?>><?= e(t("panel.filter.$name")) ?> <span><?= e($counts[$name]) ?></span></a>
<?php endforeach ?>
</nav>

<?php if ($messages === []): ?>
<p><?= e(t('panel.empty')) ?></p>
<?php else: ?>
<ul class="inbox">
<?php foreach ($messages as $message): ?>
  <li class="inbox__row inbox__row--<?= e($message['status']) ?>">
    <a class="inbox__company" href="<?= e(pageUrl('panel_message', ['id' => $message['id']])) ?>"><?= e($message['company']) ?></a>
    <span class="inbox__name"><?= e($message['name']) ?></span>
    <span class="inbox__work"><?= e(workName($message['service'])) ?></span>
    <span class="inbox__date"><?= e(londonTime($message['created_at'])) ?></span>
    <span class="inbox__status">
      <span class="badge badge--<?= e($message['status']) ?>"><?= e(t("panel.status.{$message['status']}")) ?></span>
<?php if ($message['is_old']): ?>
      <span class="badge badge--old"><?= e(t('panel.old')) ?></span>
<?php endif ?>
    </span>
  </li>
<?php endforeach ?>
</ul>
<?php endif ?>

<?php if ($pages > 1): ?>
<nav class="pages" aria-label="<?= e(t('panel.pages')) ?>">
<?php if ($number > 1): ?>
  <a href="<?= e(pageUrl('panel', ['p' => $number - 1] + $query)) ?>"><?= e(t('panel.newer')) ?></a>
<?php endif ?>
  <span><?= e(t('panel.page') . " $number / $pages") ?></span>
<?php if ($number < $pages): ?>
  <a href="<?= e(pageUrl('panel', ['p' => $number + 1] + $query)) ?>"><?= e(t('panel.older')) ?></a>
<?php endif ?>
</nav>
<?php endif ?>

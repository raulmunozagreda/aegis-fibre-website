<?php // The logo: the shield and the name, as in the company's banner. ?>
<img src="<?= e(asset('img/shield.svg')) ?>" alt="" width="208" height="200">
<span class="brand__name"><?= e(preg_replace('/ Ltd$/', '', company('name'))) ?></span>

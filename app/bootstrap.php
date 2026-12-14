<?php
// Loads the app. Shared by public/index.php and the tests.

declare(strict_types=1);

require __DIR__ . '/core/helpers.php';

// Loads each class the first time it is used, so no file needs a list of requires.
spl_autoload_register(function (string $class): void {
    foreach (['core', 'controllers', 'services', 'models'] as $folder) {
        $file = __DIR__ . "/$folder/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

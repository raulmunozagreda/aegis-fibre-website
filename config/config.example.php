<?php
// Template. Copy it as config.php and write the password there. config.php is not in git.

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'aegis_web',
        'user' => 'aegis_web',

        // Replace only the line in the middle. Written this way, the password can have
        // quotes or any other symbol.
        'password' => <<<'PASSWORD'
PASTE_IT_HERE
PASSWORD,
    ],
];

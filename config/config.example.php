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

    // Notice of each message by email. Leave the password empty and nothing is sent.
    'mail' => [
        'host' => 'smtp.example.com',
        // 587 (STARTTLS): the one to use on InfinityFree, which blocks 465.
        'port' => 587,
        // Empty: the port decides. Only for another port: 'starttls' or 'tls'.
        'security' => '',
        'user' => 'web@example.com',
        'password' => '',
        // Only if the certificate of the server is not one the system already trusts
        'cafile' => '',
        // Seconds for the whole conversation, never above 10
        'timeout' => 10,
    ],
];

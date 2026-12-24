<?php
// The demo mode (spec 006), without a database.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

return [
    'R4: with the demo off, the restore does nothing' => function () {
        same(false, isDemo());
        DemoData::restoreIfDue(); // the database of the tests does not exist: trying it would throw
        same(false, is_file(configFile('demo-restored')));
    },
    'R1: the demo is on only if demo.php returns true' => function () {
        $before = getenv('APP_CONFIG');
        $folder = sys_get_temp_dir() . '/aegis-demo-' . bin2hex(random_bytes(4));
        mkdir($folder);
        putenv("APP_CONFIG=$folder/config.php");
        try {
            file_put_contents("$folder/demo.php", '<?php return false;');
            same(false, isDemo());
            file_put_contents("$folder/demo-restored", (string) time());
            DemoData::restoreIfDue();
            same(false, is_file("$folder/demo-restored"), 'the old stamp goes:');
            same(false, DemoData::isFull('clients'), 'no limit on the real site:');
            file_put_contents("$folder/demo.php", '<?php return true;');
            clearstatcache();
            same(true, isDemo());
        } finally {
            putenv($before === false ? 'APP_CONFIG' : "APP_CONFIG=$before");
            array_map('unlink', glob("$folder/*"));
            rmdir($folder);
        }
    },
    'R3: the made-up data cannot reach anyone' => function () {
        $rows = DemoData::rows(time());
        foreach ([...$rows['contact_requests'], ...$rows['clients']] as $row) {
            same(true, str_ends_with($row['email'], '.example.com'));
            same(true, str_starts_with($row['phone'], '07700 900'));
        }
        same(true, count($rows['contact_requests']) > 20 && count($rows['jobs']) > 20);
    },
];

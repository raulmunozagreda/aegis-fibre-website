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
    'R3: the made-up data cannot reach anyone' => function () {
        $rows = DemoData::rows(time());
        foreach ([...$rows['contact_requests'], ...$rows['clients']] as $row) {
            same(true, str_ends_with($row['email'], '.example.com'));
            same(true, str_starts_with($row['phone'], '07700 900'));
        }
        same(true, count($rows['contact_requests']) > 20 && count($rows['jobs']) > 20);
    },
];

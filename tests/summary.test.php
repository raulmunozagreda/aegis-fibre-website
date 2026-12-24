<?php
// The panel summary (spec 005), without a database.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once __DIR__ . '/panel.test.php';

return [
    'R2: 12 months, the empty ones as zero, also from a 31st' => function () {
        $months = Summary::months(['2026-02' => '3', '2025-03' => 9], new DateTimeImmutable('2026-03-31'));
        same(12, count($months));
        same(['2025-04', '2026-03'], [array_key_first($months), array_key_last($months)]);
        same([3, 0, 15 - 12], [$months['2026-02'], $months['2026-03'], array_sum($months)]);
    },
    'R3: without a session the JSON answers 401 and the page leads to the login' => function () {
        [$status, , $body] = visit('/panel/summary/data');
        same([401, '{"error":"unauthorised"}'], [$status, $body]);
        same(303, visit('/panel/summary')[0]);
    },
];

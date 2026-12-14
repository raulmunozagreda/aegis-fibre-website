<?php
// Runs every tests/*.test.php. Exits with code 1 if any of them fails.
// Each file returns an array: ['test name' => function () { ... }].

declare(strict_types=1);

function same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new Exception(trim($message . ' expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true)));
    }
}

$failures = 0;
$total = 0;

foreach (glob(__DIR__ . '/*.test.php') as $file) {
    echo basename($file), PHP_EOL;
    foreach (require $file as $name => $test) {
        $total++;
        try {
            $test();
            echo "  OK    $name", PHP_EOL;
        } catch (Throwable $e) {
            $failures++;
            echo "  FAIL  $name", PHP_EOL, '        ', $e->getMessage(), PHP_EOL;
        }
    }
}

echo PHP_EOL, "$total tests, $failures failures", PHP_EOL;
exit($failures > 0 || $total === 0 ? 1 : 0);

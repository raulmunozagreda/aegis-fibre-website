<?php
// deploy/package.php, run on a throwaway copy of the project: the script writes dist/ next to
// itself, and the real one must not be touched.

declare(strict_types=1);

const MADE_UP_DETAILS = ['name' => 'Example Ltd', 'phone' => '+44 7700 900123', 'vat_number' => 'GB 000 0000 00', 'site_url' => 'http://localhost:8000'];

// Returns [what the script said, whether it made dist/].
function packageCopy(array $details, string $text = 'Hello', bool $public = true, bool $demo = false): array
{
    $root = sys_get_temp_dir() . '/aegis-package-' . bin2hex(random_bytes(4));
    foreach (['app/lang', 'config', 'deploy', 'public', 'sql'] as $folder) {
        mkdir("$root/$folder", 0777, true);
    }
    foreach (['deploy/package.php', 'deploy/root.htaccess', 'sql/schema.sql'] as $file) {
        copy(dirname(__DIR__) . "/$file", "$root/$file");
    }
    foreach (['en', 'es'] as $lang) {
        file_put_contents("$root/app/lang/$lang.php", '<?php return ' . var_export(['text' => $text], true) . ';');
    }
    file_put_contents("$root/config/config.example.php", '<?php return [];');
    file_put_contents("$root/config/company.php", '<?php return ' . var_export($details, true) . ';');

    $command = [PHP_BINARY, "$root/deploy/package.php", 'https://example.test', ...($public ? ['--public'] : []), ...($demo ? ['--demo'] : [])];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $said = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    proc_close($process);
    $made = is_dir("$root/dist");
    $tables = $made ? file_get_contents("$root/dist/tables.sql") : '';

    $switch = $made ? require "$root/dist/htdocs/config/demo.php" : null;

    $inside = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($inside as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($root);

    return [$said, $made, $tables, $switch];
}

return [
    '004 R9: the tables of the upload name no database, references included' => function () {
        [, , $tables] = packageCopy(MADE_UP_DETAILS);
        same(false, str_contains($tables, 'aegis_web.'), 'no database name:');
        same(substr_count($tables, 'CREATE TABLE'), substr_count($tables, 'ENGINE=InnoDB'), 'all InnoDB:');
        same(true, strpos($tables, 'EXISTS clients') < strpos($tables, 'EXISTS jobs'), 'parents first:');
    },
    '006 R1: every package says if the demo is on, so that an upload can turn it off' => function () {
        same(false, packageCopy(MADE_UP_DETAILS)[3]);
        same(true, packageCopy(MADE_UP_DETAILS, demo: true)[3]);
    },
    '001 R16: with everything filled in, it can be prepared as public' => function () {
        [$said, $made] = packageCopy(MADE_UP_DETAILS);
        same(true, $made && str_contains($said, 'dist/ is ready') && !str_contains($said, 'TEST version'), $said);
    },
    '001 R16: a text marked as pending stops the public version' => function () {
        [$said, $made] = packageCopy(MADE_UP_DETAILS, '[PENDING: facts]');
        same(false, $made, $said);
    },
    '001 R16: a company detail not given yet stops the public version' => function () {
        [$said, $made] = packageCopy(['vat_number' => null] + MADE_UP_DETAILS);
        same(false, $made, $said);
        same(true, str_contains($said, 'vat_number'), 'it says which one:');
    },
    '001 R16: a test version can be made with details still missing' => function () {
        [$said, $made] = packageCopy(['vat_number' => null] + MADE_UP_DETAILS, public: false);
        same(true, $made && str_contains($said, 'TEST version'), $said);
    },
];

<?php
// Watches the security rules that can be checked by reading the code.
// It is a net, not a guarantee: the reviewer agent looks at the rest.

declare(strict_types=1);

// SQL outside app/models/: PDO calls that run queries.
function linesWithSql(string $code): array
{
    return linesMatching('/->\s*(prepare|query|exec)\s*\(/i', $code);
}

// Data printed without escaping. Only e(), csrfField() and $content, which is the
// already rendered view inside the layout, are allowed.
function linesUnescaped(string $code): array
{
    return linesMatching('/<\?=(?!\s*((e|csrfField)\(|\$content\s*\?>))|<\?php\s+(echo|print)\b/i', $code);
}

function linesMatching(string $pattern, string $code): array
{
    $lines = [];
    foreach (explode("\n", $code) as $i => $line) {
        if (preg_match($pattern, $line)) {
            $lines[] = $i + 1;
        }
    }
    return $lines;
}

// Returns the 'path:line' of every breach inside a folder.
function findBreaches(string $folder, callable $rule, array $exclude = []): array
{
    $root = str_replace('\\', '/', dirname(__DIR__));
    if (!is_dir("$root/$folder")) {
        return [];
    }
    $found = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator("$root/$folder", FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $f) {
        $path = substr(str_replace('\\', '/', $f->getPathname()), strlen($root) + 1);
        $excluded = array_filter($exclude, fn ($e) => str_starts_with($path, $e));
        if ($f->getExtension() !== 'php' || $excluded) {
            continue;
        }
        foreach ($rule(file_get_contents($f->getPathname())) as $line) {
            $found[] = "$path:$line";
        }
    }
    return $found;
}

return [
    'the SQL detector finds a query' => function () {
        same([2], linesWithSql("<?php\n\$db->query('SELECT 1');"));
        same([], linesWithSql("<?php\n\$service->save(\$data);"));
    },
    'the escaping detector finds data without e()' => function () {
        same([1, 2], linesUnescaped("<?= \$name ?>\n<?php echo \$name ?>"));
        same([], linesUnescaped("<?= e(\$name) ?>\n<?= csrfField() ?>\n<?= \$content ?>"));
    },
    'SQL lives only in app/models/' => function () {
        same([], array_merge(
            findBreaches('app', 'linesWithSql', ['app/models/']),
            findBreaches('public', 'linesWithSql')
        ));
    },
    'views escape everything they print' => function () {
        same([], findBreaches('app/views', 'linesUnescaped'));
    },
    // Reads the rule only: no Apache runs in the tests
    '001 R14: .htaccess adds its headers to files, and leaves the pages to PHP' => function () {
        $htaccess = file_get_contents(dirname(__DIR__) . '/public/.htaccess');
        $headers = ['X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy'];
        foreach ($headers as $header) {
            same(1, substr_count($htaccess, "Header set $header "), "$header:");
        }
        $block = '/<FilesMatch "([^"]+)">\s*' . implode('', array_map(fn ($header) => "Header set $header [^\\n]*\\s*", $headers)) . '<\/FilesMatch>/';
        same(1, preg_match($block, $htaccess, $found), 'the three together, inside a FilesMatch:');

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/public', FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getFilename() === '.htaccess') {
                continue;
            }
            same($file->getExtension() !== 'php', preg_match("#{$found[1]}#", $file->getFilename()) === 1, $file->getFilename() . ':');
        }
    },
    'config.php, the one with the keys, is out of git' => function () {
        $lines = file(dirname(__DIR__) . '/.gitignore', FILE_IGNORE_NEW_LINES);
        same(true, in_array('config/config.php', array_map('trim', $lines), true));
    },
];

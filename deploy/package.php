<?php
// Prepares dist/ with what has to be uploaded to the host:
//   C:/xampp/php/php.exe deploy/package.php https://the-address-of-the-site
//
// With --demo the panel opens without password and its data is made up and restored every hour.
// Search engines are told not to list the site. Only when it is really published, add --public
//
// dist/htdocs/    goes inside the host's htdocs folder
// dist/tables.sql is imported in the host's phpMyAdmin
//
// The passwords are never included: the user puts config/config.php and config/panel.php on
// the host.

declare(strict_types=1);

$root = dirname(__DIR__);
$dist = "$root/dist";
$url = rtrim($argv[1] ?? '', '/');
$isPublic = in_array('--public', $argv, true);
$isDemo = in_array('--demo', $argv, true);

if (!preg_match('#^https?://[a-z0-9.-]+(:\d+)?$#i', $url)) {
    exit("Usage: php deploy/package.php https://the-address-of-the-site [--public] [--demo]\n");
}
if (file_exists($dist)) {
    exit("dist/ already exists. Delete it first, so no old files are left inside.\n");
}

// A public site must not show [PENDING: ...]. It can be written in a text, or the site prints it
// by itself for a company detail that is still null.
if ($isPublic) {
    $texts = file_get_contents("$root/app/lang/en.php") . file_get_contents("$root/app/lang/es.php");
    if (str_contains($texts, '[PENDING')) {
        exit("There is still a [PENDING] in the texts: it cannot be published.\n");
    }
    $missing = array_keys(require "$root/config/company.php", null, true);
    if ($missing !== []) {
        exit('Missing in config/company.php: ' . implode(', ', $missing) . ". It cannot be published.\n");
    }
}

function copyFolder(string $from, string $to): void
{
    mkdir($to, 0777, true);
    foreach (array_diff(scandir($from), ['.', '..']) as $name) {
        is_dir("$from/$name") ? copyFolder("$from/$name", "$to/$name") : copy("$from/$name", "$to/$name");
    }
}

function replaceOnce(string $text, string $search, string $replace): string
{
    if (substr_count($text, $search) !== 1) {
        exit("Expected exactly one: $search\n");
    }
    return str_replace($search, $replace, $text);
}

copyFolder("$root/public", "$dist/htdocs/public");
copyFolder("$root/app", "$dist/htdocs/app");
mkdir("$dist/htdocs/config");
copy("$root/config/config.example.php", "$dist/htdocs/config/config.example.php");
$company = file_get_contents("$root/config/company.php");
file_put_contents("$dist/htdocs/config/company.php", replaceOnce($company, "'http://localhost:8000'", "'$url'"));

// Made-up data and a panel without password (spec 006)
// Written in both cases, so that an upload replaces what the host had
file_put_contents("$dist/htdocs/config/demo.php", '<?php return ' . var_export($isDemo, true) . ";\n");

// Second lock, in case the rules of the main .htaccess ever stop working
foreach (['app', 'config'] as $folder) {
    file_put_contents("$dist/htdocs/$folder/.htaccess", "Require all denied\n");
}

// Hidden unless asked otherwise, so a test version is never listed by mistake
$htaccess = file_get_contents("$root/deploy/root.htaccess");
if (!$isPublic) {
    $htaccess .= "\n<IfModule mod_headers.c>\n    Header always set X-Robots-Tag \"noindex, nofollow\"\n</IfModule>\n";
}
file_put_contents("$dist/htdocs/.htaccess", $htaccess);

// The host creates the database and its user, so only the tables are needed. The ones
// that are already there stay as they are. The collation
// is one that both MySQL and MariaDB have. The database of the host has another name, so
// references lose it too, and they only work between InnoDB tables.
preg_match_all('/CREATE TABLE.*?\n\);/s', file_get_contents("$root/sql/schema.sql"), $found);
$tables = array_map(fn ($sql) => replaceOnce(
    str_replace('REFERENCES aegis_web.', 'REFERENCES ', replaceOnce($sql, 'CREATE TABLE aegis_web.', 'CREATE TABLE IF NOT EXISTS ')),
    "\n);",
    "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n"
), $found[0]);
file_put_contents("$dist/tables.sql", implode("\n", $tables));

echo "dist/ is ready for $url\n";
echo $isPublic ? '' : "TEST version: search engines are told not to list it.\n";

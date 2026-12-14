<?php
// Sends a made-up request through the real form and looks for it in the real database.
// Needs MySQL and config/config.php, so tests/run.php does not run it. Run it by hand:
//   C:/xampp/php/php.exe tests/submit.php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

const URL = 'http://127.0.0.1:8098';

function check(string $what, bool $ok): void
{
    echo $ok ? '  OK    ' : '  FAIL  ', $what, PHP_EOL;
    if (!$ok) {
        exit(1);
    }
}

try {
    $db = Database::connection();
} catch (Throwable $error) {
    echo 'Cannot connect to the database: ', $error->getMessage(), PHP_EOL;
    exit(1);
}

$null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:8098', '-t', dirname(__DIR__) . '/public'], [1 => $null, 2 => $null], $pipes);
register_shutdown_function(fn () => proc_terminate($server));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8098); $i++) {
    usleep(100_000);
}

// Accents and quotes on purpose: they are what breaks when something is badly set up
$name = "TEST D'Águila " . bin2hex(random_bytes(4));
$form = ['company' => 'Example Fibre Ltd', 'name' => $name, 'phone' => '+44 7700 900123', 'email' => 'test@example.com', 'service' => 'several', 'message' => "Línea 1\nLínea 2 😀", 'privacy' => '1'];

$curl = curl_init(URL . '/es');
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
preg_match('/name="csrf" value="(\w+)"/', curl_exec($curl), $found);
curl_setopt_array($curl, [CURLOPT_URL => URL . '/es/contacto', CURLOPT_POSTFIELDS => http_build_query($form + ['csrf' => $found[1]])]);
curl_exec($curl);

check('the form answers with a redirect', curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 303);
check('it leads to the thank-you page', curl_getinfo($curl, CURLINFO_REDIRECT_URL) === URL . '/es/gracias');

$query = $db->prepare('SELECT * FROM contact_requests WHERE name = ?');
$query->execute([$name]);
$rows = $query->fetchAll();

check('there is exactly one row', count($rows) === 1);
$row = $rows[0];
check('company, phone, email and type of work are the ones sent', [$row['company'], $row['phone'], $row['email'], $row['service']] === [$form['company'], $form['phone'], $form['email'], 'several']);
check('accents, line breaks and emoji are intact', $row['message'] === $form['message']);
check('status is new and language is es', [$row['status'], $row['language']] === ['new', 'es']);
check('both dates are from just now', abs(time() - (int) $db->query("SELECT UNIX_TIMESTAMP(created_at) FROM contact_requests WHERE id = {$row['id']}")->fetchColumn()) < 60 && $row['privacy_accepted_at'] !== null);

try {
    $db->exec('DELETE FROM contact_requests WHERE id = 0');
    check('the site cannot delete requests', false);
} catch (PDOException $error) {
    check('the site cannot delete requests', $error->errorInfo[1] === 1142);
}

echo PHP_EOL, 'To remove the test row, run this in Workbench:', PHP_EOL,
    "  DELETE FROM aegis_web.contact_requests WHERE id = {$row['id']};", PHP_EOL;

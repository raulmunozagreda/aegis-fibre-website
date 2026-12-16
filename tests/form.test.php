<?php
// The contact form: its rules, and the whole trip over HTTP. It starts its own server with a
// database that does not exist, so it needs no MySQL and can never store anything.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

const TEST_URL = 'http://127.0.0.1:8099';
const GOOD_FORM = ['company' => 'Example Fibre Ltd', 'name' => 'Test Person', 'phone' => '07700 900123', 'email' => 'test@example.com', 'service' => 'ducts', 'message' => '', 'privacy' => '1'];

function startTestServer(): void
{
    static $server = null;
    if ($server !== null) {
        return;
    }
    $config = tempnam(sys_get_temp_dir(), 'cfg');
    file_put_contents($config, "<?php return ['db' => ['host' => '127.0.0.1', 'port' => 1, 'name' => 'secret_db', 'user' => 'secret_user', 'password' => 'x']];");
    $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:8099', '-t', dirname(__DIR__) . '/public'],
        [1 => $null, 2 => $null],
        $pipes,
        null,
        ['APP_CONFIG' => $config] + getenv()
    );
    register_shutdown_function(function () use ($server, $config) {
        proc_terminate($server);
        unlink($config);
    });
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', 8099); $i++) {
        usleep(100_000);
    }
}

// Opens the form to get its cookie and token, and sends it. Returns [status, location, html].
function submit(array $form, string $page = '/', string $action = '/contact', bool $withToken = true): array
{
    startTestServer();
    $curl = curl_init();
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
    curl_setopt($curl, CURLOPT_URL, TEST_URL . $page);
    preg_match('/name="csrf" value="(\w+)"/', curl_exec($curl), $found);
    if ($withToken) {
        $form['csrf'] = $found[1];
    }
    curl_setopt_array($curl, [CURLOPT_URL => TEST_URL . $action, CURLOPT_POSTFIELDS => http_build_query($form)]);
    $html = curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), curl_getinfo($curl, CURLINFO_REDIRECT_URL), $html];
}

return [
    'PHP accepts and rejects the shared cases' => function () {
        $cases = json_decode(file_get_contents(__DIR__ . '/form-cases.json'), true, flags: JSON_THROW_ON_ERROR);
        same(ContactValidator::FIELDS, array_keys($cases));
        foreach ($cases as $field => $list) {
            foreach ($list as $case) {
                $value = str_repeat($case['value'], $case['repeat'] ?? 1);
                $clean = ContactValidator::clean([$field => $value])[$field];
                same($case['error'], ContactValidator::errorFor($field, $clean), "$field '{$case['value']}':");
            }
        }
    },
    'odd data does not break the cleaning' => function () {
        $data = ContactValidator::clean(['name' => ['a', 'b'], 'phone' => "\xff\xfe", 'extra' => 'x']);
        same('', $data['name']);
        same(false, isset($data['extra']));
    },
    'a huge field full of spaces is trimmed, not an error' => function () {
        // Trimming runs before any length is checked, so it has to cope with whatever arrives
        foreach ([' ', "\u{a0}"] as $space) {
            $value = 'a' . str_repeat($space, 8_000_000) . 'a';
            $clean = ContactValidator::clean(['message' => " $value "])['message'];
            same(strlen($value), strlen((string) $clean));
            same('message_long', ContactValidator::errorFor('message', $clean));
        }
    },
    'R4: a missing field is not accepted, and its error is next to it' => function () {
        [$status, , $html] = submit(['phone' => ''] + GOOD_FORM);
        same(422, $status);
        same(1, preg_match('/id="phone-error"[^>]*>Enter a phone number/', $html));
        same(1, preg_match('/id="name-error"[^>]*><\/p>/', $html));
    },
    'R4: what was typed is still there after an error' => function () {
        [, , $html] = submit(['phone' => 'abc', 'service' => 'several', 'message' => 'Two floors'] + GOOD_FORM);
        foreach (['value="Test Person"', 'value="abc"', 'value="several" selected', 'value="Example Fibre Ltd"', '>Two floors</textarea>', ' checked>'] as $piece) {
            same(true, str_contains($html, $piece), "$piece:");
        }
    },
    'R4: a made-up service is rejected' => function () {
        same(422, submit(['service' => 'television'] + GOOD_FORM)[0]);
    },
    'R4: if the database fails, the phone is shown and no technical details' => function () {
        [$status, , $html] = submit(GOOD_FORM);
        same(503, $status);
        same(true, str_contains($html, 'We could not receive your message') && str_contains($html, company('phone')));
        same(0, preg_match('/PDO|SQLSTATE|secret_|Exception|Warning|\.php/i', $html));
    },
    'R5: without a valid token it is rejected' => function () {
        same(403, submit(GOOD_FORM, withToken: false)[0]);
        same(403, submit(['csrf' => 'made-up'] + GOOD_FORM, withToken: false)[0]);
    },
    'R5: the trap field stops bots before the database' => function () {
        [$status, $location] = submit(['website' => 'http://spam.example'] + GOOD_FORM);
        same([303, TEST_URL . '/thank-you'], [$status, $location]);
    },
    'R5: <script> comes back as text' => function () {
        [, , $html] = submit(['name' => '"><script>alert(1)</script>', 'phone' => ''] + GOOD_FORM);
        same(false, str_contains($html, '<script>alert(1)'));
        same(true, str_contains($html, '&quot;&gt;&lt;script&gt;alert(1)'));
    },
    'R6: without accepting the privacy policy it is rejected, and the box starts empty' => function () {
        same(422, submit(['privacy' => ''] + GOOD_FORM)[0]);
        same(0, preg_match('/name="privacy"[^>]* checked/', file_get_contents(TEST_URL . '/')));
    },
    'R10: errors come in the language of the page' => function () {
        [$status, , $html] = submit(['name' => ''] + GOOD_FORM, '/es', '/es/contacto');
        same(422, $status);
        same(true, str_contains($html, '>Escribe tu nombre.</p>') && str_contains($html, '<html lang="es">'));
    },
];

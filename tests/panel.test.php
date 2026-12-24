<?php
// The private panel, as far as it can be checked without a database. The rest is in submit.php.
// Uses the server of form.test.php, whose database does not exist.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once __DIR__ . '/form.test.php';

const PANEL_HASH = '$2y$04$abcdefghijklmnopqrstuuMDyOYJVcXmqSmYWxgqMHPdYzHBhm2Wa'; // of no password

// Returns [status, location, html, headers].
function visit(string $path, ?array $post = null, array $send = []): array
{
    startTestServer();
    $headers = '';
    $curl = curl_init(TEST_URL . $path);
    curl_setopt_array($curl, [CURLOPT_HTTPHEADER => $send, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$headers) {
        $headers .= $line;
        return strlen($line);
    }]);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $html = curl_exec($curl);
    return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), curl_getinfo($curl, CURLINFO_REDIRECT_URL), $html, $headers];
}

return [
    'R1: without a session, every panel page leads to the login' => function () {
        $checked = 0;
        foreach (routes() as $name => $route) {
            if (!is_subclass_of(explode('@', $route['action'])[0], OwnerController::class)) {
                continue;
            }
            foreach (['en', 'es'] as $lang) {
                [$status, $location, $html] = visit($route[$lang] . '?id=1', $route['method'] === 'POST' ? ['id' => '1', 'status' => 'closed'] : null);
                // Only the address of a message is remembered through the login
                $back = $name === 'panel_message' ? '?id=1' : '';
                same([303, TEST_URL . url('panel_login', $lang) . $back, ''], [$status, $location, $html], "$name $lang:");
                $checked++;
            }
        }
        same(54, $checked);
    },
    '003 R3: the login leads to a message or to the list, never elsewhere' => function () {
        same('/panel/message?id=7', Auth::destination('7'));
        foreach ([null, '', '0', '-1', '7a', ['7'], 'https://evil.example', '//evil.example', "7\n"] as $odd) {
            same('/panel/summary', Auth::destination($odd), var_export($odd, true));
        }
    },
    '003 R3: the login form keeps the number of the message, and nothing else' => function () {
        [, , $html] = visit('/panel/login?id=7');
        same(true, str_contains($html, 'action="/panel/login?id=7"'));
        same(true, str_contains($html, 'href="/es/panel/entrar?id=7"'), 'also in the other language:');
        [, , $html] = visit('/panel/login?id=//evil.example&next=//evil.example');
        same(false, str_contains($html, 'evil.example'));
    },
    'R1: every page that starts with /panel is private' => function () {
        foreach (routes() as $name => $route) {
            $private = is_subclass_of(explode('@', $route['action'])[0], PrivateController::class);
            same(str_starts_with($name, 'panel'), $private, "$name:");
            same($private, str_starts_with($route['en'], '/panel') && str_starts_with($route['es'], '/es/panel'), "$name:");
        }
    },
    'R1: the session closes after 30 minutes without use, and using it starts again' => function () {
        $_SESSION = [];
        same(false, Auth::isLoggedIn(PANEL_HASH, 1000));
        Auth::open(PANEL_HASH, 1000);
        same(true, Auth::isLoggedIn(PANEL_HASH, 1000 + 1800));
        same(true, Auth::isLoggedIn(PANEL_HASH, 1000 + 3600));
        same(false, Auth::isLoggedIn(PANEL_HASH, 1000 + 3600 + 1801));
        same(false, Auth::isLoggedIn(PANEL_HASH, 1000 + 3600), 'once closed it stays closed:');
        $_SESSION = [];
    },
    'R1: changing the password closes the open sessions' => function () {
        Auth::open(PANEL_HASH, 1000);
        same(false, Auth::isLoggedIn(PANEL_HASH . 'x', 1001));
        Auth::open(PANEL_HASH, 1000);
        same(false, Auth::isLoggedIn(null, 1001));
        $_SESSION = [];
    },
    'R1: IPv6 addresses of the same home count as one' => function () {
        same(Auth::origin('2001:db8:1:2:aaaa::1'), Auth::origin('2001:db8:1:2:bbbb::9'));
        same(false, Auth::origin('2001:db8:1:2::1') === Auth::origin('2001:db8:1:3::1'));
        same('203.0.113.7', Auth::origin('203.0.113.7'));
    },
    'R1: without a password created, nobody gets in' => function () {
        [$status, , $html] = submit(['password' => ''], '/es/panel/entrar', '/es/panel/entrar');
        same(422, $status);
        same(true, str_contains($html, 'Todavía no hay contraseña'));
    },
    'R6: the login needs a token, is not stored and is not listed' => function () {
        same(403, visit('/panel/login', ['password' => 'x'])[0]);
        [$status, , , $headers] = visit('/panel/login');
        same(200, $status);
        same(1, preg_match('/^Cache-Control: no-store\r$/mi', $headers));
        same(1, preg_match('/^X-Robots-Tag: noindex, nofollow\r$/mi', $headers));
    },
    'R6: HTTPS is recognised, also behind another machine' => function () {
        same(true, isHttps(['HTTPS' => 'on']));
        same(true, isHttps(['HTTP_X_FORWARDED_PROTO' => 'https']));
        foreach ([[], ['HTTPS' => ''], ['HTTPS' => 'off'], ['HTTP_X_FORWARDED_PROTO' => 'http']] as $server) {
            same(false, isHttps($server));
        }
    },
    '001 R14: a visit without HTTPS is sent to the host of company.php, with its path' => function () {
        $host = parse_url(company('site_url'), PHP_URL_HOST);
        $request = ['REQUEST_URI' => '/es/privacidad?a=1', 'HTTP_HOST' => 'evil.example'];
        same("https://$host/es/privacidad?a=1", httpsRedirect($request, 'apache2handler'));
        same("https://$host/evil.example", httpsRedirect(['REQUEST_URI' => '//evil.example'], 'apache2handler'));
        same(null, httpsRedirect(['HTTPS' => 'on'] + $request, 'apache2handler'));
        same(null, httpsRedirect($request, 'cli-server'));
    },
    '001 R14: every page has the security headers, and HSTS only over HTTPS' => function () {
        foreach (['/', '/es/contacto', '/panel/login', '/panel', '/nope'] as $path) {
            $headers = visit($path)[3];
            foreach (securityHeaders([]) as $header) {
                same(true, str_contains($headers, "$header\r\n"), "$path $header:");
            }
            same(false, str_contains($headers, 'Strict-Transport-Security'), "$path:");
        }
        same(true, str_contains(visit('/', send: ['X-Forwarded-Proto: https'])[3], 'Strict-Transport-Security: max-age='));
    },
    'R6: no public page links to the panel' => function () {
        foreach (['/', '/es', '/privacy', '/legal', '/thank-you', '/nope'] as $path) {
            same(false, str_contains(visit($path)[2], '/panel'), "$path:");
        }
    },
    'R3: an email cannot add hidden recipients to the link' => function () {
        same('mailto:test.one@example.com', emailHref('test.one@example.com'));
        same('mailto:a%3Fbcc%3Db@example.com', emailHref('a?bcc=b@example.com'));
    },
    'dates are shown in London time, summer and winter' => function () {
        same('14/12/2026 10:00', londonTime('2026-12-14 10:00:00'));
        same('14/07/2026 11:00', londonTime('2026-07-14 10:00:00'));
    },
    'every status and type of work has its texts' => function () {
        foreach (LANGUAGES as $lang) {
            lang($lang);
            array_map(fn ($status) => [t("panel.status.$status"), t("panel.filter.$status")], STATUSES);
            array_map('workName', WORK_TYPES);
            t("panel.language.$lang");
        }
        lang('en');
    },
    'panel.php, the one with the password, is out of git' => function () {
        $lines = file(dirname(__DIR__) . '/.gitignore', FILE_IGNORE_NEW_LINES);
        same(true, in_array('config/panel.php', array_map('trim', $lines), true));
    },
];

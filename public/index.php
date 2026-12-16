<?php
// Entry point: every page request goes through here.

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

// Error details are for the developer. On a real host they only go to the log.
ini_set('display_errors', PHP_SAPI === 'cli-server' ? '1' : '0');

array_map('header', securityHeaders($_SERVER));

// Before the session, so that its cookie never travels without HTTPS. 308 keeps a POST as POST.
$secure = httpsRedirect($_SERVER, PHP_SAPI);
if ($secure !== null) {
    header("Location: $secure", true, 308);
    exit;
}

session_start([
    'cookie_httponly' => true, // JS cannot read the cookie
    'cookie_samesite' => 'Lax',
    'cookie_secure' => isHttps($_SERVER),
    'use_strict_mode' => true,
    // PHP may delete sessions after 24 minutes, and the panel promises 30
    'gc_maxlifetime' => Auth::IDLE_SECONDS,
]);

$router = new Router(routes());
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$match = $router->match($_SERVER['REQUEST_METHOD'], $path);

if ($match === null) {
    lang(Router::languageOf($path));
    (new PageController('not_found'))->notFound();
    exit;
}

lang($match['lang']);
[$controller, $method] = explode('@', $match['action']);
(new $controller($match['name']))->$method();

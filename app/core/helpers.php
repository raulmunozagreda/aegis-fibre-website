<?php
// Small functions used by views and controllers.

declare(strict_types=1);

const LANGUAGES = ['en', 'es'];

// The blocks of the home page, in order. Each one has its photo and its texts.
const SERVICES = ['ducts', 'cabling', 'installs'];

// What the form accepts as type of work: one of them, or a job that mixes several.
const WORK_TYPES = [...SERVICES, 'several'];

// What can happen to a message in the panel, in order.
const STATUSES = ['new', 'contacted', 'closed'];

// Notices of the panel that tell that something went well.
const GOOD_NOTICES = ['panel.status_saved', 'panel.deleted', 'panel.logged_out', 'panel.client_saved', 'panel.client_deleted', 'panel.job_saved', 'panel.job_deleted', 'panel.note_saved', 'panel.note_deleted', 'panel.converted'];

// The entry of the panel menu that a page belongs to.
function panelSection(string $page): string
{
    return match (true) {
        str_starts_with($page, 'panel_client') => 'panel_clients',
        str_starts_with($page, 'panel_job'), str_starts_with($page, 'panel_note') => 'panel_jobs',
        str_starts_with($page, 'panel_summary') => 'panel_summary',
        default => 'panel',
    };
}

// What can happen to a job, and the phases it can go through, in order.
const JOB_STATUSES = ['planned', 'in_progress', 'on_hold', 'done', 'cancelled'];
const PHASES = ['survey', 'trr', 'a55', 'cabling', 'splicing', 'installation'];

// A date without time, as the panel shows it. A dash if there is none.
function day(?string $date): string
{
    return $date === null ? '—' : (new DateTimeImmutable($date))->format('d/m/Y');
}

// Makes a value safe to print in HTML: <script> becomes text.
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Current language. Called with a value, it changes it.
function lang(?string $new = null): string
{
    static $current = 'en';
    if ($new !== null) {
        $current = $new;
    }
    return $current;
}

function otherLang(): string
{
    return lang() === 'en' ? 'es' : 'en';
}

// Text in the current language. A missing key is a bug, so it fails loudly.
function t(string $key): string
{
    return texts()[$key] ?? throw new OutOfBoundsException("Missing text '$key' in " . lang() . '.php');
}

// Numbered texts: tList('service.ducts.item') returns item_1, item_2... as many as there are.
function tList(string $prefix): array
{
    $list = [];
    for ($n = 1; isset(texts()["{$prefix}_$n"]); $n++) {
        $list[] = texts()["{$prefix}_$n"];
    }
    return $list;
}

// Every text in the current language.
function texts(): array
{
    static $texts = [];
    $lang = lang();
    return $texts[$lang] ??= require dirname(__DIR__) . "/lang/$lang.php";
}

function routes(): array
{
    static $routes = null;
    return $routes ??= require dirname(__DIR__) . '/routes.php';
}

// URL of a page. Pages without a route of their own, like the 404, lead to the home page.
function url(string $page, ?string $lang = null): string
{
    $route = routes()[$page] ?? routes()['home'];
    return $route[$lang ?? lang()];
}

// Company detail, or a visible [PENDING: ...] while the user has not provided it.
function company(string $key): string
{
    return companyData()[$key] ?? "[PENDING: $key]";
}

function hasCompany(string $key): bool
{
    return isset(companyData()[$key]);
}

function companyData(): array
{
    static $data = null;
    return $data ??= require dirname(__DIR__, 2) . '/config/company.php';
}

// '+44 (0)20 1234 5678' → 'tel:+442012345678'. The (0) is not dialled after a country prefix
// (+ or 00). Without one, that 0 is part of the number.
function phoneHref(string $phone): string
{
    if (preg_match('/^\s*(\+|00)/', $phone)) {
        $phone = str_replace('(0)', '', $phone);
    }
    return 'tel:' . preg_replace('/[^\d+]/', '', $phone);
}

// Without encoding it, an address like 'a?bcc=b@example.com' would add a hidden recipient.
function emailHref(string $email): string
{
    return 'mailto:' . str_replace('%40', '@', rawurlencode($email));
}

// Date of the database, which is in UTC, as a clock in London shows it.
function londonTime(string $date): string
{
    return (new DateTimeImmutable($date, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Europe/London'))->format('d/m/Y H:i');
}

// What comes in the address is text, or even a list. Anything that is not a whole number is 0.
function wholeNumber(mixed $value): int
{
    return is_string($value) && preg_match('/^[0-9]{1,9}$/D', $value) ? (int) $value : 0;
}

// Address of a page with its parameters: pageUrl('panel_message', ['id' => 3]).
function pageUrl(string $page, array $query, ?string $lang = null): string
{
    return url($page, $lang) . ($query === [] ? '' : '?' . http_build_query($query));
}

// Files with keys. The tests point APP_CONFIG to another config.php, so that neither it nor
// the files next to it are ever the real ones.
function configFile(string $name): string
{
    $config = getenv('APP_CONFIG') ?: dirname(__DIR__, 2) . '/config/config.php';
    return $name === 'config.php' ? $config : dirname($config) . "/$name";
}

// The demo is on only where this file says so (spec 006): made-up data and no password. An upload
// does not delete old files, so turning it off has to be written down, not left out.
function isDemo(): bool
{
    $file = configFile('demo.php');
    return is_file($file) && (require $file) === true;
}

// Some hosts receive the HTTPS visit in another machine, which passes it on with a header.
function isHttps(array $server): bool
{
    return !in_array($server['HTTPS'] ?? '', ['', 'off'], true)
        || ($server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

// Where to send a visit that came without HTTPS, or null if it can be answered.
function httpsRedirect(array $server, string $sapi): ?string
{
    // PHP's own server, the one used while developing, has no HTTPS
    if ($sapi === 'cli-server' || isHttps($server)) {
        return null;
    }
    // The host comes from company.php, never from the request: the visitor writes that one
    $path = '/' . ltrim($server['REQUEST_URI'] ?? '', '/');
    return 'https://' . parse_url(company('site_url'), PHP_URL_HOST) . $path;
}

// Sent from PHP so that they do not depend on how the host has set up Apache.
function securityHeaders(array $server): array
{
    $headers = [
        'X-Frame-Options: DENY', // no other site can put ours in a frame and steal clicks
        "Content-Security-Policy: frame-ancestors 'none'", // the same, for current browsers
        'X-Content-Type-Options: nosniff',
        'Referrer-Policy: strict-origin-when-cross-origin',
    ];
    // HSTS: for a year the browser goes straight to HTTPS. Browsers ignore it over HTTP.
    if (isHttps($server)) {
        $headers[] = 'Strict-Transport-Security: max-age=31536000';
    }
    return $headers;
}

// Type of work in the panel. The form calls the last one 'Several of these', after the others.
function workName(string $service): string
{
    return t($service === 'several' ? 'panel.several' : "service.$service.title");
}

// Path of a CSS, JS or image file. The date makes browsers fetch it again when it changes.
function asset(string $path): string
{
    $file = dirname(__DIR__, 2) . "/public/$path";
    return "/$path?v=" . filemtime($file);
}

// Secret of this visit. Another site can make a visitor's browser send our form, but it
// cannot read this value, so its request is rejected.
function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function csrfIsValid(mixed $sent): bool
{
    // hash_equals takes the same time whether the value is close or not, so it gives no clues
    return is_string($sent) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

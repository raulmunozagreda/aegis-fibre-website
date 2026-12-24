<?php
// Routes, languages and helpers.

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

// Keys that are in one language and not in the other.
function missingTexts(array $a, array $b): array
{
    return array_values(array_merge(
        array_keys(array_diff_key($a, $b)),
        array_keys(array_diff_key($b, $a))
    ));
}

function renderPage(string $method): string
{
    ob_start();
    (new PageController($method))->$method();
    return ob_get_clean();
}

return [
    'each URL leads to its page and language' => function () {
        $router = new Router(routes());
        same(['name' => 'home', 'lang' => 'en', 'action' => 'PageController@home'], $router->match('GET', '/'));
        same('es', $router->match('GET', '/es')['lang']);
        same('es', $router->match('GET', '/es/')['lang'], 'trailing slash:');
        same('privacy', $router->match('GET', '/es/privacidad')['name']);
    },
    'an unknown URL or method matches nothing' => function () {
        $router = new Router(routes());
        same(null, $router->match('GET', '/nope'));
        same(null, $router->match('POST', '/'));
    },
    'the address of the form works with GET and POST' => function () {
        $router = new Router(routes());
        same('contact', $router->match('POST', '/es/contacto')['name']);
        same('contact_back', $router->match('GET', '/es/contacto')['name']);
    },
    'a 404 keeps the language of its URL' => function () {
        same('es', Router::languageOf('/es/nope'));
        same('en', Router::languageOf('/nope'));
    },
    'the missing text detector finds one on each side' => function () {
        same(['a', 'b'], missingTexts(['a' => '1', 'c' => '1'], ['b' => '1', 'c' => '1']));
    },
    'both languages have the same texts, and none is empty' => function () {
        $en = require dirname(__DIR__) . '/app/lang/en.php';
        $es = require dirname(__DIR__) . '/app/lang/es.php';
        same([], missingTexts($en, $es));
        same([], array_keys(array_filter($en + $es, fn ($text) => trim($text) === '')));
        same([], array_keys(array_filter($es, fn ($text) => trim($text) === '')));
    },
    'every text used in the code exists' => function () {
        $texts = require dirname(__DIR__) . '/app/lang/en.php';
        $missing = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/app', FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            preg_match_all("/\\bt\\('([^']+)'\\)/", file_get_contents($file->getPathname()), $found);
            $missing = array_merge($missing, array_diff($found[1], array_keys($texts)));
        }
        same([], array_values($missing));
    },
    'the language switch leads to the same page' => function () {
        same('/es/privacidad', url('privacy', 'es'));
        same('/es', url('not_found', 'es'));
    },
    'every page renders in both languages' => function () {
        foreach (LANGUAGES as $lang) {
            lang($lang);
            foreach (['home', 'thanks', 'privacy', 'legal', 'notFound'] as $method) {
                $html = renderPage($method);
                same(true, str_contains($html, "<html lang=\"$lang\">") && str_contains($html, '</html>'), "$method $lang:");
            }
        }
        lang('en');
    },
    'a service button opens the form with it selected, and a made-up one selects none' => function () {
        $_GET = ['service' => 'cabling'];
        same(1, preg_match('/<option value="cabling" selected>/', renderPage('home')));
        foreach (['nope', ['cabling']] as $bad) {
            $_GET = ['service' => $bad];
            same(0, preg_match('/<option[^>]* selected>/', renderPage('home')));
        }
        $_GET = [];
    },
    'every photo has its credits' => function () {
        $credits = file_get_contents(dirname(__DIR__) . '/docs/brand/photo-credits.txt');
        $photos = array_map('basename', glob(dirname(__DIR__) . '/public/img/photos/*'));
        same([], array_values(array_filter($photos, fn ($photo) => !str_contains($credits, "`$photo`"))));
    },
    'the legal page has what a UK Ltd must show' => function () {
        $html = renderPage('legal');
        foreach (['name', 'registration_number', 'registration_place', 'registered_office', 'vat_number'] as $key) {
            same(true, hasCompany($key) && str_contains($html, e(company($key))), "$key:");
        }
    },
    'tList() returns every numbered text, in order' => function () {
        lang('en');
        same(5, count(tList('service.ducts.item')));
        same(t('service.ducts.item_1'), tList('service.ducts.item')[0]);
        same([], tList('nope'));
    },
    'e() turns HTML into text' => function () {
        same('&lt;script&gt;&quot;&#039;', e('<script>"\''));
    },
    'the phone link keeps only what is dialled' => function () {
        same('tel:+442012345678', phoneHref('+44 (0)20 1234 5678'));
        same('tel:00442012345678', phoneHref('0044 (0)20 1234 5678'), '00 is a prefix too:');
    },
    'without a prefix, the 0 in brackets is dialled' => function () {
        same('tel:02012345678', phoneHref('(0)20 1234 5678'));
        same('tel:02012345678', phoneHref('(0) 20 1234-5678'));
    },
];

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
    'a 404 keeps the language of its URL' => function () {
        same('es', Router::languageOf('/es/nope'));
        same('en', Router::languageOf('/estimate'));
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
    'e() turns HTML into text' => function () {
        same('&lt;script&gt;&quot;&#039;', e('<script>"\''));
    },
    'the phone link keeps only what is dialled' => function () {
        same('tel:+442012345678', phoneHref('+44 (0)20 1234 5678'));
    },
];

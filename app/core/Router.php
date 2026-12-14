<?php

declare(strict_types=1);

final class Router
{
    public function __construct(private array $routes)
    {
    }

    // Returns ['name', 'lang', 'action'], or null if no page has that URL.
    public function match(string $method, string $path): ?array
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $path = rtrim($path, '/') ?: '/';

        foreach ($this->routes as $name => $route) {
            foreach (LANGUAGES as $lang) {
                if ($route['method'] === $method && $route[$lang] === $path) {
                    return ['name' => $name, 'lang' => $lang, 'action' => $route['action']];
                }
            }
        }
        return null;
    }

    // Language of a URL that matches no page, so the 404 is shown in the right one.
    public static function languageOf(string $path): string
    {
        return $path === '/es' || str_starts_with($path, '/es/') ? 'es' : 'en';
    }
}

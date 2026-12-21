<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimaler Router. $recht: null = ohne Anmeldung, 'mitglied' = angemeldet, 'admin' = Administrator.
 * Alle POST-Anfragen prüfen das CSRF-Token.
 */
final class Router
{
    /** @var list<array{0:string,1:string,2:array{0:class-string,1:string},3:?string}> */
    private array $routes = [];

    public function get(string $pattern, array $handler, ?string $recht = 'mitglied'): void
    {
        $this->routes[] = ['GET', $pattern, $handler, $recht];
    }

    public function post(string $pattern, array $handler, ?string $recht = 'mitglied'): void
    {
        $this->routes[] = ['POST', $pattern, $handler, $recht];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = rtrim($path, '/') ?: '/';
        $pfadGefunden = false;
        foreach ($this->routes as [$m, $pattern, $handler, $recht]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[0-9]+)', $pattern) . '$#';
            if (!preg_match($regex, $path, $match)) {
                continue;
            }
            $pfadGefunden = true;
            if ($m !== $method) {
                continue;
            }
            if ($recht !== null) {
                if (!Auth::user()) {
                    if ($method === 'GET') {
                        $_SESSION['nach_login'] = $path;
                    }
                    redirect('/login');
                }
                if ($recht === 'admin' && !Auth::admin()) {
                    throw HttpException::keinZugriff();
                }
            }
            if ($method === 'POST') {
                csrf_pruefen();
            }
            $params = array_map('intval', array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $fn] = $handler;
            (new $class())->$fn(...$params);
            return;
        }
        if ($pfadGefunden) {
            throw new HttpException('Methode nicht erlaubt.', 405);
        }
        throw HttpException::nichtGefunden('Seite');
    }
}

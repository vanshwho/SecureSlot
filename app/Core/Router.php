<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use RuntimeException;

final class Router
{
    /** @var list<array{method:string, pattern:string, regex:string, handler:Closure}> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    public function add(string $method, string $path, callable $handler): void
    {
        $quoted = preg_quote($path, '#');
        $regex = preg_replace_callback(
            '/\\\\\{([a-zA-Z][a-zA-Z0-9_]*)\\\\\}/',
            static fn (array $matches): string => '(?P<' . $matches[1] . '>[^/]+)',
            $quoted
        );

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $path,
            'regex' => '#^' . $regex . '$#',
            'handler' => Closure::fromCallable($handler),
        ];
    }

    public function dispatch(Request $request, View $view): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }

            if (preg_match($route['regex'], $request->path(), $matches) !== 1) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $response = ($route['handler'])($request, $params, $view);

            if (!$response instanceof Response) {
                throw new RuntimeException('Route handlers must return an instance of Response.');
            }

            $response->send();
            return;
        }

        Response::html($view->render('errors/404'), 404)->send();
    }
}

<?php

declare(strict_types=1);

namespace App\Core;

use App\Middlewares\MiddlewareInterface;

final class Router
{
    /**
     * @var array<int, array{
     *   method: string,
     *   pattern: string,
     *   handler: callable,
     *   middlewares: array<int, MiddlewareInterface>
     * }>
     */
    private array $routes = [];

    /**
     * @param array<int, MiddlewareInterface> $middlewares
     */
    public function add(string $method, string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    /**
     * @param array<int, MiddlewareInterface> $middlewares
     */
    public function get(string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->add('GET', $pattern, $handler, $middlewares);
    }

    /**
     * @param array<int, MiddlewareInterface> $middlewares
     */
    public function post(string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->add('POST', $pattern, $handler, $middlewares);
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $regex = $this->compilePattern($route['pattern']);
            if (preg_match($regex, $path, $matches) !== 1) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            $coreHandler = static function (Request $req) use ($route, $params): void {
                ($route['handler'])($req, $params);
            };

            $pipeline = array_reduce(
                array_reverse($route['middlewares']),
                static fn(callable $next, MiddlewareInterface $middleware): callable => static function (Request $req) use ($middleware, $next): void {
                    $middleware->handle($req, $next);
                },
                $coreHandler
            );

            $pipeline($request);
            return;
        }

        if ($request->isAjax()) {
            Response::json(['success' => false, 'message' => 'Endpoint không tồn tại.'], 404);
            return;
        }

        Response::view('errors/404', ['pageTitle' => 'Không tìm thấy trang'], 404);
    }

    private function compilePattern(string $pattern): string
    {
        $escaped = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
        return '#^' . $escaped . '$#';
    }
}

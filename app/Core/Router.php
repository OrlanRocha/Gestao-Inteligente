<?php

namespace App\Core;

use Closure;
use RuntimeException;

class Router
{
    private array $routes = [];

    public function add(string $method, string $path, string|Closure $handler): void
    {
        $pattern = '#^' . preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_-]*)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches)) {
                $params = array_filter(
                    $matches,
                    static fn($key) => !is_int($key),
                    ARRAY_FILTER_USE_KEY
                );

                $handler = $route['handler'];

                if ($handler instanceof Closure) {
                    $handler($params);
                    return;
                }

                if (is_string($handler) && str_contains($handler, '@')) {
                    [$controllerName, $action] = explode('@', $handler, 2);
                    $controllerClass = 'App\\Controllers\\' . $controllerName;

                    if (!class_exists($controllerClass)) {
                        throw new RuntimeException("Controlador {$controllerClass} não encontrado");
                    }

                    $controller = new $controllerClass();
                    if (!method_exists($controller, $action)) {
                        throw new RuntimeException("Método {$action} não encontrado em {$controllerClass}");
                    }

                    $controller->{$action}($params);
                    return;
                }

                throw new RuntimeException('Handler inválido para rota ' . $path);
            }
        }

        http_response_code(404);
        echo 'Página não encontrada';
    }
}

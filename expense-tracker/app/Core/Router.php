<?php
declare(strict_types=1);
namespace App\Core;

/** مسیریاب ساده: الگوهای {id} فقط عدد می‌پذیرند؛ CSRF برای همهٔ POST ها خودکار بررسی می‌شود */
final class Router
{
    /** @var array<int, array{string,string,array,array}> */
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $this->routes[] = [$method, $path, $handler, $middleware];
    }

    public function dispatch(string $method, string $path): void
    {
        $pathMatched = false;
        foreach ($this->routes as [$m, $pattern, $handler, $middleware]) {
            $regex = '#^' . preg_replace('#\{[a-z_]+\}#', '(\d+)', $pattern) . '$#';
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($m !== $method) {
                continue;
            }
            array_shift($matches);

            if ($method === 'POST' && !Csrf::valid()) {
                Controller::abort(419);
            }
            foreach ($middleware as $name) {
                $class = '\\App\\Middleware\\' . ucfirst($name) . 'Middleware';
                (new $class())->handle();
            }
            [$controller, $action] = $handler;
            (new $controller())->$action(...array_map('intval', $matches));
            return;
        }
        Controller::abort($pathMatched ? 405 : 404);
    }
}

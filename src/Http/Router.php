<?php
declare(strict_types=1);

namespace Sijos\Http;

final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /**
     * @param callable(Request, array<string,string>): array{status:int, body:mixed, headers?:array<string,string>}
     */
    public function add(string $method, string $pattern, callable $handler, bool $authRequired = true): void
    {
        $this->routes[] = new Route(strtoupper($method), $pattern, $handler, $authRequired);
    }

    /**
     * @return array{route:Route, params:array<string,string>}|null
     */
    public function match(Request $req): ?array
    {
        foreach ($this->routes as $route) {
            if ($route->method !== $req->method) {
                continue;
            }
            $params = $route->match($req->path);
            if ($params !== null) {
                return ['route' => $route, 'params' => $params];
            }
        }
        return null;
    }
}

final class Route
{
    public readonly string $regex;
    /** @var list<string> */
    public readonly array $paramNames;

    /**
     * @param callable(Request, array<string,string>): array{status:int, body:mixed, headers?:array<string,string>} $handler
     */
    public function __construct(
        public readonly string $method,
        public readonly string $pattern,
        public readonly mixed $handler,
        public readonly bool $authRequired,
    ) {
        [$this->regex, $this->paramNames] = self::compile($pattern);
    }

    /**
     * @return array<string,string>|null
     */
    public function match(string $path): ?array
    {
        if (!preg_match($this->regex, $path, $matches)) {
            return null;
        }
        $params = [];
        foreach ($this->paramNames as $name) {
            if (isset($matches[$name]) && is_string($matches[$name])) {
                $params[$name] = $matches[$name];
            }
        }
        return $params;
    }

    /**
     * @return array{0:string,1:list<string>}
     */
    private static function compile(string $pattern): array
    {
        $paramNames = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', function (array $m) use (&$paramNames): string {
            $paramNames[] = $m[1];
            return '(?P<' . $m[1] . '>[^\./]+)';
        }, $pattern);
        if (!is_string($regex)) {
            throw new \RuntimeException('Failed compiling route pattern');
        }
        $regex = '#^' . $regex . '$#';
        return [$regex, $paramNames];
    }
}


<?php

namespace CommonBackendUtils\commonapi;

class SimpleRouter
{
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }
    
    public function put(string $path, callable|array $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function delete(string $path, callable|array $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    public function add(string $method, string $path, callable|array $handler): void
    {
        // Convert route params {id} to regex
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler
        ];
    }

    private array $globalMiddleware = [];
    private array $routeMiddleware = [];

    public function use(callable $middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);
        
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                // Combine global middleware with this route's handler logic
                // For simplicity, we treat the final handler as the core "next"
                // But middleware usually wraps. 
                // Let's build a pipeline.
                
                $handler = $route['handler'];
                
                $pipeline = array_merge($this->globalMiddleware, $this->routeMiddleware); // Route specific middleware could be added to $route['middleware']
                
                $next = function() use ($handler, $params) {
                    if (is_array($handler) && class_exists($handler[0])) {
                        $controller = new $handler[0]();
                        call_user_func_array([$controller, $handler[1]], $params);
                    } elseif (is_callable($handler)) {
                        call_user_func_array($handler, $params);
                    }
                };
                
                // Reverse iterate to build the onion
                foreach (array_reverse($pipeline) as $middleware) {
                    $next = function() use ($middleware, $next) {
                        // Middleware signature: function($next)
                        return call_user_func($middleware, $next);
                    };
                }
                
                $next();
                return;
            }
        }

        http_response_code(404);
        echo json_encode(['error' => 'Not Found']);
    }
}

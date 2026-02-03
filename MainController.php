<?php

namespace CommonBackendUtils;

class MainController
{
    public function handleRequest(): void
    {
        $router = new \CommonBackendUtils\commonapi\SimpleRouter();
        
        // Example Route Registration
        $router->get('/', function() {
            echo json_encode(['message' => 'Welcome to CommonBackendUtils API']);
        });

        $router->get('/health', function() {
            echo json_encode(['status' => 'ok']);
        });
        
        // Dispatch
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        $router->dispatch($method, $uri);
    }
    
    public function run(): void
    {
        try {
            $this->handleRequest();
        } catch (\Throwable $e) {
            http_response_code(500);
            echo "Internal Server Error: " . $e->getMessage();
            error_log($e);
        }
    }
}

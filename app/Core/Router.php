<?php
namespace App\Core;

class Router
{
    private array $routes;

    public function __construct()
    {
        $this->routes = require CONFIG_PATH . '/routes.php';
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = $this->getUri();

        $routes = $this->routes[$method] ?? [];

        if (isset($routes[$uri])) {
            [$controllerName, $action] = $routes[$uri];
            $this->callController($controllerName, $action);
            return;
        }

        // 404
        http_response_code(404);
        $this->callController('ErrorController', 'notFound');
    }

    private function getUri(): string
    {
        // 1. Tentar pegar a URL passada pelo .htaccess (mais confiável na Hostinger)
        if (isset($_GET['url'])) {
            $uri = '/' . trim($_GET['url'], '/');
            return $uri ?: '/';
        }
    
        // 2. Fallback: Limpar a REQUEST_URI (remover o caminho do script se necessário)
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        
        // Remover a query string (?url=...)
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }
    
        // Remover o nome do script (ex: /index.php) se ele aparecer na URL
        $scriptName = $_SERVER['SCRIPT_NAME'];
        $baseDir = dirname($scriptName);
        
        if (strpos($uri, $scriptName) === 0) {
            $uri = substr($uri, strlen($scriptName));
        } elseif (strpos($uri, $baseDir) === 0) {
            $uri = substr($uri, strlen($baseDir));
        }
    
        // Garantir que comece com / e não termine com / (exceto raiz)
        $uri = '/' . trim($uri, '/');
        return $uri ?: '/';
    }


    private function callController(string $name, string $action): void
    {
        $class = "App\\Controllers\\{$name}";
        if (!class_exists($class)) {
            http_response_code(500);
            die("Controller {$name} não encontrado.");
        }
        $controller = new $class();
        if (!method_exists($controller, $action)) {
            http_response_code(500);
            die("Método {$action} não encontrado em {$name}.");
        }
        $controller->$action();
    }
}

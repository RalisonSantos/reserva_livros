<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $uri, callable $callback): void
    {
        $this->addRoute("GET", $uri, $callback);
    }

    public function post(string $uri, callable $callback): void
    {
        $this->addRoute("POST", $uri, $callback);
    }

    private function addRoute(string $method, string $uri, callable $callback): void
    {
        $this->routes[] = [
            "method" => $method,
            "uri" => $uri,
            "callback" => $callback
        ];
    }

    public function dispatch(): void
    {
        $method = $_SERVER["REQUEST_METHOD"];
        $uri = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

        $basePath = rtrim(
            str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])),
            "/"
        );

        if ($basePath !== "" && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }

        $uri = "/" . trim($uri, "/");


        foreach ($this->routes as $route) {
            if ($route["method"] === $method && $route["uri"] === $uri) {
                call_user_func($route["callback"]);
                return;
            }
        }

        http_response_code(404);
        echo "Erro 404 - Página não encontrada.";
    }
}
?>
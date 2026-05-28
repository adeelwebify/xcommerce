<?php

namespace Xcommerce\Core;

class App {
    public static $routes = [];

    public static function get(string $uri, callable $handler): string {
        self::$routes['GET'][$uri] = $handler;
        return static::class;
    }

    public static function post(string $uri, callable $handler): string {
        self::$routes['POST'][$uri] = $handler;
        return static::class;
    }

    public static function view(string $viewPath, array $data = []): string {
        global $ROOT;
        extract($data);
        ob_start();
        require($ROOT . "resources/views/" . $viewPath . ".php");
        return ob_get_clean();
    }

    public static function run(): void {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];

        if (!isset(self::$routes[$method])) {
            http_response_code(404);
            echo "404 Not Found";
            exit;
        }

        foreach (self::$routes[$method] as $routePattern => $handler) {
            // Extract the placeholder names (e.g. ['username'])
            preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $routePattern, $paramNames);

            // Convert placeholders to regex capture groups
            $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $routePattern);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // Remove the full URL match

                // Combine names with matched values (e.g. ['username' => 'adeel'])
                $namedParams = array_combine($paramNames[1], $matches);

                // Pass the associative array to the handler
                echo call_user_func_array($handler, $namedParams);
                exit;
            }
        }

        http_response_code(404);
        echo "404 Not Found";
    }


}
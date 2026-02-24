<?php
namespace App;

use PerfectApp\Container\Container;
use PerfectApp\Routing\Router;
use PDO;

class Application
{
    private Container $container;
    private Router $router;

    public function __construct()
    {
        $this->container = new Container();
        $this->router = new Router($this->container);

        $this->registerServices();
        $this->registerRoutes();
        $this->registerErrorHandler();
    }

    private function registerServices(): void
    {
        // Register PDO
        $this->container->set(PDO::class, function() {
            return new PDO(
                'mysql:host=localhost;dbname=api_first_notes;charset=utf8mb4',
                'root',
                '',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        });

        // The NoteModel will be auto-resolved by the container.
    }

    private function registerRoutes(): void
    {
        // USE AUTO-REGISTRATION: Tell the router to scan the Controller directory
        $controllerDirectory = __DIR__ . '/Controller';
        $this->router->autoRegisterControllers($controllerDirectory);
    }

    private function registerErrorHandler(): void
    {
        // Set a custom 404 handler
        $this->router->setNotFoundHandler(function (string $requestUri, string $requestMethod) {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Not Found',
                'message' => "The requested resource '$requestUri' was not found.",
                'method' => $requestMethod
            ]);
        });
    }

    public function run(): void
    {
        // Get the current request details
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $requestMethod = $_SERVER['REQUEST_METHOD'];

        // Dispatch the request
        $this->router->dispatch($requestUri, $requestMethod);
    }
}

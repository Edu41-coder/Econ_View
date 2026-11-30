<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__);
require_once $rootPath . DIRECTORY_SEPARATOR . 'bootstrap.php';

$router = new App\Core\Router();
$registerRoutes = require $rootPath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
    . 'Routes' . DIRECTORY_SEPARATOR . 'web.php';
$registerRoutes($router);

$request = new App\Core\Request();

try {
    $router->dispatch($request);
} catch (App\Core\HttpException $exception) {
    http_response_code($exception->statusCode());
    $errorMessage = $exception->getMessage();
    require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views'
        . DIRECTORY_SEPARATOR . 'errors' . DIRECTORY_SEPARATOR . 'message.php';
} catch (Throwable $exception) {
    $debug = (bool) App\Core\Config::get('app.debug', false);
    http_response_code(500);
    $errorMessage = $debug
        ? $exception->getMessage()
        : 'Ha ocurrido un error interno. El incidente no expone detalles técnicos.';
    error_log((string) $exception);
    require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Views'
        . DIRECTORY_SEPARATOR . 'errors' . DIRECTORY_SEPARATOR . 'message.php';
}


<?php

declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Middleware\Authenticate;
use App\Middleware\Guest;
use App\Middleware\RequirePermission;

return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'], [
        new Authenticate(),
    ]);
    $router->get('/login', [AuthController::class, 'login'], [
        new Guest(),
    ]);
    $router->post('/login', [AuthController::class, 'authenticate'], [
        new Guest(),
    ]);
    $router->post('/logout', [AuthController::class, 'logout'], [
        new Authenticate(),
    ]);
    $router->get('/admin', [AdminController::class, 'index'], [
        new Authenticate(),
        new RequirePermission('users.view'),
    ]);
    $router->get('/admin/users/create', [AdminController::class, 'create'], [
        new Authenticate(),
        new RequirePermission('users.create'),
    ]);
    $router->post('/admin/users', [AdminController::class, 'store'], [
        new Authenticate(),
        new RequirePermission('users.create'),
        new RequirePermission('roles.assign'),
    ]);
    $router->get('/admin/users/{id}/edit', [AdminController::class, 'edit'], [
        new Authenticate(),
        new RequirePermission('users.update'),
    ]);
    $router->put('/admin/users/{id}', [AdminController::class, 'update'], [
        new Authenticate(),
        new RequirePermission('users.update'),
        new RequirePermission('roles.assign'),
    ]);
    $router->delete('/admin/users/{id}', [AdminController::class, 'destroy'], [
        new Authenticate(),
        new RequirePermission('users.suspend'),
    ]);
};

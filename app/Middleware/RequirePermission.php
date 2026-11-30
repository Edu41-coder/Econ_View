<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;

final class RequirePermission implements Middleware
{
    public function __construct(private readonly string $permission)
    {
    }

    public function handle(Request $request): void
    {
        if (!Auth::hasPermission($this->permission)) {
            throw new HttpException('No tienes permiso para acceder a este recurso.', 403);
        }
    }
}


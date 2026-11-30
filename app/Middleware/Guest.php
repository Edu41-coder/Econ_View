<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class Guest implements Middleware
{
    public function handle(Request $request): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
    }
}


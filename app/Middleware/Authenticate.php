<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Models\User;

final class Authenticate implements Middleware
{
    public function handle(Request $request): void
    {
        if (!Auth::check()) {
            Flash::add('error', 'Inicia sesión para continuar.', true);
            Response::redirect('/login');
        }

        $users = new User();
        $user = $users->find((int) Auth::id());
        if ($user !== null && $user['status'] === 'active') {
            $user['roles'] = $users->rolesFor((int) $user['id']);
            $user['permissions'] = $users->permissionsFor((int) $user['id']);
            Auth::refresh($user);
            return;
        }

        Auth::logout();
        Security::startSession();
        Flash::add('error', 'Tu sesión ya no es válida.');
        Response::redirect('/login');
    }
}


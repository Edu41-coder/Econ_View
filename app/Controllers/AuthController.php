<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function login(): void
    {
        $this->render('auth/login', [
            'title' => 'Iniciar sesión',
            'showNavLinks' => false,
        ]);
    }

    public function authenticate(): void
    {
        $email = trim((string) $this->request->post('email', ''));
        $password = (string) $this->request->post('password', '');
        $validator = (new Validator())
            ->required('email', $email, 'El correo electrónico')
            ->email('email', $email, 'El correo electrónico')
            ->required('password', $password, 'La contraseña');

        if (!$validator->passes()) {
            $this->render('auth/login', [
                'title' => 'Iniciar sesión',
                'showNavLinks' => false,
                'errors' => $validator->errors(),
                'old' => ['email' => $email],
            ]);
            return;
        }

        if ((new AuthService())->login($email, $password)) {
            Flash::add('success', sprintf(
                'Sesión iniciada correctamente como %s.',
                Auth::user()['email'],
            ), true);
            Response::redirect('/');
        }

        $this->render('auth/login', [
            'title' => 'Iniciar sesión',
            'showNavLinks' => false,
            'old' => ['email' => $email],
        ]);
    }

    public function logout(): void
    {
        (new AuthService())->logout();
        Response::redirect('/');
    }
}


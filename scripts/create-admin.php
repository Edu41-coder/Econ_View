<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\User;

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script solo puede ejecutarse desde la terminal.\n");
    exit(1);
}

$name = trim((string) ($argv[1] ?? ''));
$email = trim((string) ($argv[2] ?? ''));
$password = trim((string) ($argv[3] ?? ''));

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 12) {
    fwrite(STDERR, "Uso: php scripts/create-admin.php \"Nombre\" admin@example.com \"contraseña-min-12\"\n");
    exit(2);
}

$users = new User();
if ($users->emailExists($email)) {
    fwrite(STDERR, "Ya existe una cuenta con ese correo.\n");
    exit(3);
}

$actorId = (int) Database::connection()->query(
    'SELECT id FROM users WHERE deleted_at IS NULL ORDER BY id LIMIT 1',
)->fetchColumn();

if ($actorId === 0) {
    Database::connection()->beginTransaction();
    try {
        $statement = Database::connection()->prepare(
            'INSERT INTO users (name, email, password_hash, locale, status)
             VALUES (:name, :email, :password_hash, :locale, :status)',
        );
        $statement->execute([
            'name' => $name,
            'email' => strtolower($email),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'locale' => 'es',
            'status' => 'active',
        ]);
        $userId = (int) Database::connection()->lastInsertId();
        Database::connection()->exec(
            sprintf(
                'INSERT INTO user_roles (user_id, role_id)
                 SELECT %d, id FROM roles WHERE code = \'admin\'',
                $userId,
            ),
        );
        Database::connection()->commit();
    } catch (Throwable $exception) {
        Database::connection()->rollBack();
        throw $exception;
    }
} else {
    $userId = $users->create([
        'name' => $name,
        'email' => $email,
        'password' => $password,
        'status' => 'active',
        'roles' => ['admin'],
    ], $actorId);
}

fwrite(STDOUT, sprintf("Administrador #%d creado.\n", $userId));


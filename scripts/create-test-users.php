<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script solo puede ejecutarse desde la terminal.\n");
    exit(1);
}

if (Config::get('app.env') !== 'development') {
    fwrite(STDERR, "Las cuentas de prueba solo pueden crearse con APP_ENV=development.\n");
    exit(2);
}

$password = 'user123';
$accounts = [
    [
        'name' => 'Administrador de prueba',
        'email' => 'admin.test@econview.local',
        'role' => 'admin',
    ],
    [
        'name' => 'Investigador de prueba',
        'email' => 'user.test@econview.local',
        'role' => 'researcher',
    ],
];

$database = Database::connection();
$database->beginTransaction();

try {
    foreach ($accounts as $account) {
        $select = $database->prepare(
            'SELECT id FROM users WHERE email = :email LIMIT 1',
        );
        $select->execute(['email' => $account['email']]);
        $userId = $select->fetchColumn();

        if ($userId === false) {
            $insert = $database->prepare(
                'INSERT INTO users (name, email, password_hash, locale, status)
                 VALUES (:name, :email, :password_hash, :locale, :status)',
            );
            $insert->execute([
                'name' => $account['name'],
                'email' => $account['email'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'locale' => 'es',
                'status' => 'active',
            ]);
            $userId = (int) $database->lastInsertId();
        } else {
            $userId = (int) $userId;
            $update = $database->prepare(
                'UPDATE users
                 SET name = :name,
                     password_hash = :password_hash,
                     locale = :locale,
                     status = :status,
                     deleted_at = NULL
                 WHERE id = :id',
            );
            $update->execute([
                'id' => $userId,
                'name' => $account['name'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'locale' => 'es',
                'status' => 'active',
            ]);
        }

        $deleteRoles = $database->prepare('DELETE FROM user_roles WHERE user_id = :user_id');
        $deleteRoles->execute(['user_id' => $userId]);

        $assignRole = $database->prepare(
            'INSERT INTO user_roles (user_id, role_id)
             SELECT :user_id, id FROM roles WHERE code = :role',
        );
        $assignRole->execute([
            'user_id' => $userId,
            'role' => $account['role'],
        ]);
    }

    $database->commit();
} catch (Throwable $exception) {
    $database->rollBack();
    throw $exception;
}

fwrite(STDOUT, "Cuentas de desarrollo creadas o restablecidas:\n");
fwrite(STDOUT, "  admin.test@econview.local / user123 (admin)\n");
fwrite(STDOUT, "  user.test@econview.local  / user123 (researcher)\n");


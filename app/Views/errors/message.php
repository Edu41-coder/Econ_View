<?php

use App\Core\Security;

$status = http_response_code();
$message = $errorMessage ?? 'Error desconocido.';
$title = 'Error ' . $status;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Security::escape($title) ?></title>
    <link rel="stylesheet" href="<?= Security::escape(Security::url('/assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= Security::escape(Security::url('/assets/css/app.css')) ?>">
</head>
<body>
    <main class="container auth-card">
        <p class="eyebrow"><?= Security::escape($title) ?></p>
        <h1><?= Security::escape($message) ?></h1>
        <a href="<?= Security::escape(Security::url('/')) ?>">Volver al inicio</a>
    </main>
</body>
</html>


<?php

use App\Core\Security;

?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <title><?= Security::escape($title) ?> | Econ View</title>
    <link rel="stylesheet" href="<?= Security::escape($appUrl) ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="<?= Security::escape($appUrl) ?>/assets/css/app.css">
</head>
<body>
    <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'navbar.php'; ?>
    <main class="container">
        <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'breadcrumb.php'; ?>
        <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'flash.php'; ?>
        <?= $content ?>
    </main>
    <script src="<?= Security::escape($appUrl) ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js" defer></script>
    <script src="<?= Security::escape($appUrl) ?>/assets/js/flash.js" defer></script>
    <script src="<?= Security::escape($appUrl) ?>/assets/js/datatable-pagination.js" defer></script>
    <script src="<?= Security::escape($appUrl) ?>/assets/js/datatable.js" defer></script>
    <script src="<?= Security::escape($appUrl) ?>/assets/js/chart-counters.js" defer></script>
</body>
</html>


<?php

use App\Core\Security;

?>
<?php if (!empty($breadcrumbs)): ?>
    <nav class="breadcrumb" aria-label="Ruta de navegación">
        <ol>
            <?php foreach ($breadcrumbs as $crumb): ?>
                <li>
                    <?php if ($crumb['url'] === null): ?>
                        <span aria-current="page"><?= Security::escape($crumb['label']) ?></span>
                    <?php else: ?>
                        <a href="<?= Security::escape(Security::url($crumb['url'])) ?>">
                            <?= Security::escape($crumb['label']) ?>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>


<?php

use App\Core\Security;

?>
<?php foreach ($flashMessages as $type => $messages): ?>
    <?php foreach ($messages as $message): ?>
        <div class="flash flash-<?= Security::escape($type) ?>" role="status"<?= is_array($message) && $message['autoDismiss'] ? ' data-auto-dismiss' : '' ?>>
            <?= Security::escape(is_array($message) ? $message['message'] : $message) ?>
        </div>
    <?php endforeach; ?>
<?php endforeach; ?>


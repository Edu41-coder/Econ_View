<?php

use App\Core\Lang;
use App\Core\Security;

$e = static fn (mixed $value): string => Security::escape($value);
?>
<h1><?= $e($title) ?></h1>
<p><?= $e(Lang::get('trash.help')) ?></p>
<div class="table-wrap">
    <?php if ($datasets === []): ?>
        <p class="p-3 mb-0"><?= $e(Lang::get('trash.empty')) ?></p>
    <?php else: ?>
        <table>
            <tbody>
                <?php foreach ($datasets as $dataset): $url = $e(Security::url('/trash/' . $dataset['id'])); ?>
                    <tr>
                        <td class="text-break"><?= $e($dataset['title']) ?></td>
                        <td><?= number_format(max(1, ceil($dataset['size_bytes'] / 1024)), 0, ',', '.') ?> KB</td>
                        <td>
                            <form class="inline-form" method="post" action="<?= $url ?>/restore">
                                <input type="hidden" name="_token" value="<?= $e(Security::csrfToken()) ?>">
                                <button class="link-button" type="submit" aria-label="<?= $e(Lang::get('trash.restore_of', ['name' => $dataset['title']])) ?>"><?= $e(Lang::get('trash.restore')) ?></button>
                            </form>
                        </td>
                        <td><a class="link-button danger" href="<?= $url ?>/delete" aria-label="<?= $e(Lang::get('trash.delete_of', ['name' => $dataset['title']])) ?>"><?= $e(Lang::get('trash.delete')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php

use App\Core\Lang;
use App\Core\Security;

$e = static fn (mixed $value): string => Security::escape($value);
?>
<h1><?= $e($title) ?></h1>
<p><?= $e(Lang::get('sharing.with_me_help')) ?></p>
<div class="table-wrap">
    <?php if ($datasets === []): ?>
        <p class="p-3 mb-0"><?= $e(Lang::get('sharing.empty')) ?></p>
    <?php else: ?>
        <table>
            <tbody>
                <?php foreach ($datasets as $dataset): $url = $e(Security::url('/datasets/' . $dataset['id'])); ?>
                    <tr>
                        <td class="text-break"><a href="<?= $url ?>"><?= $e($dataset['title']) ?></a></td>
                        <td class="text-break"><?= $e(Lang::get('sharing.owner', ['name' => $dataset['owner_name']])) ?></td>
                        <td><?= $e(Lang::get('sharing.permission.' . $dataset['permission'])) ?></td>
                        <td>
                            <form class="inline-form" method="post" action="<?= $url ?>/shares/<?= $userId ?>" data-confirm="<?= $e(Lang::get('sharing.leave_confirm', ['name' => $dataset['title']])) ?>"
                                  data-confirm-title="<?= $e(Lang::get('sharing.leave')) ?>" data-confirm-accept="<?= $e(Lang::get('sharing.leave')) ?>">
                                <input type="hidden" name="_token" value="<?= $e(Security::csrfToken()) ?>">
                                <input type="hidden" name="_method" value="DELETE">
                                <button class="link-button danger" type="submit"><?= $e(Lang::get('sharing.leave')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

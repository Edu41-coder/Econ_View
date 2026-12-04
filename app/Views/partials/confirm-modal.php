<?php

use App\Core\Lang;
use App\Core\Security;

?>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-describedby="confirmModalText" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content confirm-modal">
            <h2 id="confirmModalTitle"><?= Security::escape(Lang::get('confirm.title')) ?></h2>
            <p class="text-break" id="confirmModalText"></p>
            <div class="form-actions">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal"><?= Security::escape(Lang::get('trash.cancel')) ?></button>
                <button class="btn btn-danger" type="button" id="confirmModalAccept"><?= Security::escape(Lang::get('confirm.accept')) ?></button>
            </div>
        </div>
    </div>
</div>

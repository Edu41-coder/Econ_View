// Pide confirmación en una ventana de la aplicación antes de enviar un formulario con data-confirm.
(function () {
    'use strict';

    const element = document.getElementById('confirmModal');
    if (!element) return;
    const title = document.getElementById('confirmModalTitle');
    const accept = document.getElementById('confirmModalAccept');
    const defaultTitle = title.textContent;
    const defaultAccept = accept.textContent;
    let pending = null;

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!form.dataset.confirm) return;
        event.preventDefault();
        pending = form;
        title.textContent = form.dataset.confirmTitle || defaultTitle;
        accept.textContent = form.dataset.confirmAccept || defaultAccept;
        document.getElementById('confirmModalText').textContent = form.dataset.confirm;
        bootstrap.Modal.getOrCreateInstance(element).show();
    });
    element.addEventListener('hide.bs.modal', function () { pending = null; });
    accept.addEventListener('click', function () {
        const form = pending;
        pending = null; // evita enviarlo dos veces
        if (form) form.submit();
    });
})();

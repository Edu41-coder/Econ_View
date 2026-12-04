// Limpieza: pide un valor solo cuando la acción elegida lo necesita.
(function () {
    'use strict';

    document.querySelectorAll('[data-finding]').forEach(function (finding) {
        const box = finding.querySelector('[data-value]');
        if (!box) return;
        const select = finding.querySelector('select');
        const input = box.querySelector('input');
        function refresh() {
            const needed = select.value === 'fill_value';
            box.hidden = !needed;
            input.required = needed;
        }
        select.addEventListener('change', refresh);
        refresh();
    });
})();

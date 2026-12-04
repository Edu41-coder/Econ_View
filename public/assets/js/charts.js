// Gráficos: muestra solo las opciones que necesita el tipo elegido.
(function () {
    'use strict';

    const form = document.querySelector('[data-chart-form]');
    if (!form) return;
    const type = form.querySelector('[name="type"]');
    const x = form.querySelector('[name="x"]');
    const boxes = Array.from(form.querySelectorAll('[name="y[]"]'));

    function refresh() {
        const several = type.value === 'line' || type.value === 'bar';
        const max = several ? Number(form.dataset.max) : 1;
        form.querySelector('[data-chart-x]').hidden = type.value === 'histogram';
        form.querySelector('[data-chart-aggregate]').hidden = !several;
        // La dispersión necesita números también en el eje horizontal.
        Array.from(x.options).forEach(function (option) {
            option.disabled = type.value === 'scatter' && !option.hasAttribute('data-number');
        });
        if (x.selectedOptions[0] && x.selectedOptions[0].disabled) {
            const valid = Array.from(x.options).find(function (option) { return !option.disabled; });
            if (valid) valid.selected = true;
        }
        let checked = 0;
        boxes.forEach(function (box) {
            if (box.checked && ++checked > max) box.checked = false;
        });
        boxes.forEach(function (box) {
            box.disabled = several && checked >= max && !box.checked;
        });
    }

    boxes.forEach(function (box) {
        box.addEventListener('change', function () {
            if (box.checked && (type.value === 'scatter' || type.value === 'histogram')) {
                boxes.forEach(function (other) { other.checked = other === box; });
            }
            refresh();
        });
    });
    type.addEventListener('change', refresh);
    refresh();
})();

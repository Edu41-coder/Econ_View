'use strict';

document.querySelectorAll('[data-count]').forEach((element) => {
    const target = Number.parseInt(element.dataset.count ?? '0', 10);
    element.textContent = Number.isNaN(target) ? '0' : String(target);
});


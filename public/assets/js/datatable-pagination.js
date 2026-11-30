'use strict';

document.querySelectorAll('[data-page-previous], [data-page-next]').forEach((control) => {
    control.addEventListener('click', (event) => event.preventDefault());
});


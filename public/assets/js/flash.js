'use strict';

document.querySelectorAll('.flash[data-auto-dismiss]').forEach((message) => {
    window.setTimeout(() => message.remove(), 10000);
});

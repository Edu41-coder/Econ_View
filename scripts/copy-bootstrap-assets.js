'use strict';

const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const assets = [
    ['bootstrap/dist/css/bootstrap.min.css', 'bootstrap/bootstrap.min.css'],
    ['bootstrap/dist/js/bootstrap.bundle.min.js', 'bootstrap/bootstrap.bundle.min.js'],
    ['bootstrap/LICENSE', 'bootstrap/LICENSE'],
    ['@popperjs/core/LICENSE.md', 'bootstrap/POPPER-LICENSE.md'],
    ['bootstrap-icons/LICENSE', 'bootstrap-icons/LICENSE'],
    ['bootstrap-icons/icons/house.svg', 'bootstrap-icons/house.svg'],
    ['bootstrap-icons/icons/people.svg', 'bootstrap-icons/people.svg'],
    ['bootstrap-icons/icons/box-arrow-in-right.svg', 'bootstrap-icons/box-arrow-in-right.svg'],
    ['bootstrap-icons/icons/box-arrow-right.svg', 'bootstrap-icons/box-arrow-right.svg'],
];

for (const [source, destination] of assets) {
    const target = path.join(root, 'public', 'assets', 'vendor', destination);
    fs.mkdirSync(path.dirname(target), { recursive: true });
    fs.copyFileSync(path.join(root, 'node_modules', source), target);
}

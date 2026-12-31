const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const pos = path.resolve(__dirname, '../../resources/views/restaurant/pos');
const read = file => fs.readFileSync(path.join(pos, file), 'utf8');
const orders = read('partials/recent-orders.blade.php');
const screen = read('index.blade.php');

/** The part of the arranging script that picks which cards it lays out, run on made-up buttons. */
function pickedParents(buttons) {
    const start = orders.indexOf('function compact() {');
    const end = orders.indexOf('parents.forEach(parent => {', start);
    assert.ok(start > 0 && end > start, 'The arranging script was not found');
    const body = orders.slice(start + 'function compact() {'.length, end);
    const document = {
        querySelectorAll: selector => selector === '.rb-server-order-wrapper' ? [] : buttons,
    };
    return [...new Function('document', body + '; return parents;')(document)];
}

const button = (parent, ...inside) => ({
    parentElement: parent,
    closest: selector => inside.includes(selector) ? {} : null,
});

test('the orders list arranges its own buttons only, never those of a previous invoice', () => {
    const picked = pickedParents([
        button('an order in the list', '.rb-server-order-wrapper'),
        button('a previous invoice'),
        button('an order already arranged', '.rb-server-order-wrapper', '.tish50951-grid'),
    ]);
    assert.deepEqual(picked, ['an order in the list']);
});

test('previous invoice buttons keep an even width, with the main action on its own row', () => {
    assert.match(screen, /\.rb-receipt-actions>\*\{[^}]*flex:1 1 calc\(33\.333% - 4px\);min-width:0/);
    assert.match(screen, /\.rb-receipt-actions\[data-rest="4"\]>\*\{flex-basis:calc\(50% - 3px\)\}/);
    assert.match(screen, /\.rb-receipt-actions>\.is-main\{order:-1;flex-basis:100%;min-height:46px\}/);
    assert.match(screen, /actions\.dataset\.rest = String\(/);
});

test('a table button on the cashier strip is never narrower than its own words', () => {
    const strip = read('partials/table-strip-v1.blade.php');
    const widths = [...strip.matchAll(/#rbPosRoot #tishPosTableStripV1 \.tpts-table\{[^}]*?min-width:([^!;]+)/g)];
    assert.equal(widths.at(-1)[1], 'max-content');
});

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.resolve(__dirname, '../..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const view = read('resources/views/restaurant/pos/index.blade.php');
const slice = (from, to) => {
    const start = view.indexOf(from);
    const end = view.indexOf(to, start);
    assert.ok(start >= 0 && end > start, from);
    return view.slice(start, end);
};

test('a lowered original row is sent as a reduction, never as a cancellation', () => {
    const context = vm.createContext({
        unifiedEditState: {snapshot: {items: [
            {order_item_id: 1, quantity: 3}, {order_item_id: 2, quantity: 1}, {order_item_id: 3, quantity: 2},
        ]}},
        cart: new Map([
            ['unified-original:1', {quantity: 2}], ['unified-original:2', {quantity: 1}], ['new', {quantity: 5, unified_new: true}],
        ]),
    });
    vm.runInContext(slice('function unifiedEditCancelledIds()', '// TISH-UNIFIED-EDIT-REASON-V1'), context);
    const run = code => JSON.parse(vm.runInContext(`JSON.stringify(${code})`, context));
    assert.deepEqual(run('unifiedEditReductions()'), [{order_item_id: 1, quantity: 2}]);
    assert.deepEqual(run('unifiedEditCancelledIds()'), [3]);
});

test('the cashier explains only what is taken off the order', async () => {
    const asked = [];
    const window = {tishPosAskReason: options => { asked.push(options); return Promise.resolve('طلب الزبون'); }};
    const context = vm.createContext({window});
    vm.runInContext(slice('async function unifiedEditReason(', '    function unifiedEditCanAppend()'), context);

    const automatic = await context.unifiedEditReason([], []);
    assert.equal(asked.length, 0);
    // The server refuses anything shorter than 8 characters.
    assert.ok(automatic.length >= 8);

    assert.equal(await context.unifiedEditReason([7], []), 'طلب الزبون');
    assert.equal(await context.unifiedEditReason([], [{order_item_id: 7, quantity: 1}]), 'طلب الزبون');
    assert.deepEqual(asked.map(options => options.min), [8, 8]);
    assert.match(view, /const reason = await unifiedEditReason\(cancelItems, reduceItems\);/);
});

test('additions saved before printing stay on the next kitchen ticket', () => {
    const block = slice('const additionTokens = state.additionPrinted', '            unifiedEditBanner();');
    const save = (state, data) => {
        const context = vm.createContext({state, data, unifiedEditState: {}});
        vm.runInContext(`{${block}}`, context);
        return [...context.unifiedEditState.additionPrintTokens];
    };
    assert.deepEqual(save({}, {token: 'a', appended_item_ids: [1]}), ['a']);
    assert.deepEqual(save({additionPrintTokens: ['a']}, {token: 'b', appended_item_ids: [2]}), ['a', 'b']);
    assert.deepEqual(save({additionPrintTokens: ['a']}, {token: 'b', appended_item_ids: []}), ['a']);
    assert.deepEqual(save({additionPrintTokens: ['a'], additionPrinted: true}, {token: 'b', appended_item_ids: [2]}), ['b']);
});

test('the cashier screen never opens a blocking browser dialog', () => {
    const blocking = /(?<![\w.])(?:window\.)?(?:confirm|alert|prompt)\(/;
    assert.doesNotMatch(view, blocking);
    assert.match(view, /restaurant\.pos\.partials\.ask-dialog/);
    for (const name of [
        'resources/views/restaurant/pos/partials/live-alerts.blade.php',
        'resources/views/restaurant/pos/partials/order-preview.blade.php',
        'resources/views/restaurant/pos/partials/table-picker.blade.php',
        'public/assets/js/tish-pos-append-v127.js',
        'public/assets/js/tish-pos-table-strip-v131-20261220-124750.js',
        'public/assets/js/tish-table-center-v4032.js',
    ]) {
        const partial = read(name);
        assert.doesNotMatch(partial, blocking, name);
        // An answer that is not awaited is a truthy promise: every "no" becomes "yes".
        for (const [call] of partial.matchAll(/.*tishPosAsk(?:Reason|Text|Choice)?\(/g)) assert.match(call, /await window\./, name);
    }
});

test('every inline script of the cashier partials is closed correctly', () => {
    // A single missing brace silently disables the whole script in a browser.
    const file = read('resources/views/restaurant/pos/partials/table-strip-v1.blade.php');
    assert.doesNotMatch(file, /TISH-QUICK-POS-BAR/);
    for (const name of ['ask-dialog']) {
        const source = read(`resources/views/restaurant/pos/partials/${name}.blade.php`);
        for (const [, code] of source.matchAll(/<script>([\s\S]*?)<\/script>/g)) new vm.Script(code);
    }
});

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

test('paying or printing an open order saves its changes first, and never goes on after a failed save', async () => {
    const run = async (state, dirty, afterSave = () => {}) => {
        const steps = [];
        const context = vm.createContext({unifiedEditState: state, unifiedEditLoading: false});
        vm.runInContext(slice('    async function unifiedEditSaveThen(', '    window.tishOpenOrderInCart'), context);
        Object.assign(context, {
            isDirty: dirty, unifiedEditActive: () => context.unifiedEditState !== null, unifiedEditDirty: () => context.isDirty,
            unifiedEditSave: async () => { steps.push('save'); afterSave(context); },
        });
        await context.unifiedEditSaveThen(() => steps.push('next'));
        return steps;
    };
    assert.deepEqual(await run(null, false), ['next']);
    assert.deepEqual(await run({}, false), ['next']);
    assert.deepEqual(await run({}, true, c => { c.isDirty = false; }), ['save', 'next']);
    assert.deepEqual(await run({}, true), ['save']);
    assert.deepEqual(await run({}, true, c => { c.isDirty = false; c.unifiedEditState = {pendingPayload: {}}; }), ['save']);
});

test('opening another order never drops unsaved changes', () => {
    const leave = (state, dirty) => {
        let closed = 0;
        const context = vm.createContext({unifiedEditLoading: false, unifiedEditState: state,
            unifiedEditActive: () => state !== null, unifiedEditDirty: () => dirty, unifiedEditClose: () => { closed++; }});
        vm.runInContext(slice('    function unifiedEditLeaveClean()', '    function unifiedEditClose()'), context);
        return [context.unifiedEditLeaveClean(), closed];
    };
    assert.deepEqual(leave(null, false), [true, 0]);
    assert.deepEqual(leave({}, false), [true, 1]);
    assert.deepEqual(leave({}, true), [false, 0]);
    assert.deepEqual(leave({busy: true}, false), [false, 0]);
    assert.deepEqual(leave({pendingPayload: {}}, false), [false, 0]);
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

test('a percentage discount on an open order follows the items on the screen', () => {
    const totals = (snapshot, rows) => {
        const context = vm.createContext({cart: new Map(rows), unifiedEditState: {snapshot: {items: [], ...snapshot}}});
        vm.runInContext(slice('    function unifiedEditTotals()', '    function getTotals()'), context);
        const {total, discount, delta} = vm.runInContext('unifiedEditTotals()', context);
        return [total, discount, delta];
    };
    const added = [['new', {unified_new: true, price: 9, quantity: 1}]];
    const percent = {total: 15.3, subtotal: 17, discount_type: 'percentage', discount_value: 10, discount_amount: 1.7};
    assert.deepEqual(totals(percent, []), [15.3, 1.7, 0]);
    assert.deepEqual(totals(percent, added), [23.4, 2.6, 8.1]);
    assert.deepEqual(totals({...percent, total: 12, discount_type: 'fixed', discount_value: 5, discount_amount: 5}, added), [21, 5, 9]);
    assert.deepEqual(totals({total: 15.3, subtotal: 17, channel_discount_type: 'percentage',
        channel_discount_value: 10, channel_discount_amount: 1.7}, added), [23.4, 0, 8.1]);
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

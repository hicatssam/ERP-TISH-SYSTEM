const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const page = fs.readFileSync(path.join(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8').replace(/\r\n/g, '\n');
const code = page.slice(page.indexOf('    const tishSalesChannel ='), page.indexOf('    async function clearOrder('));

function screen() {
    const partner = (value, collectedBy) => ({ value, dataset: { collectedBy }, hasAttribute: name => name === 'data-external' });
    const options = [{ value: '1', dataset: {}, hasAttribute: () => false }, partner('3', 'restaurant'), partner('4', 'channel'), partner('5', 'either'), partner('6', 'either')];
    const rootClasses = new Set();
    const elements = { tishChannelCollectedRow: { hidden: true }, tishChannelCollected: { checked: false },
        rbPosRoot: { classList: { toggle: (name, on) => on ? rootClasses.add(name) : rootClasses.delete(name) } } };
    const classes = new Set();
    const select = { options, selectedIndex: 0, get selectedOptions() { return [options[this.selectedIndex]]; },
        parentElement: { classList: { toggle: (name, on) => on ? classes.add(name) : classes.delete(name) } } };
    const reference = { hidden: true, value: '' };
    let drawn = 0;
    const api = new Function('document', 'renderSummary', `${code}; return { syncSalesChannel, resetSalesChannel, changeSalesChannel, canRestoreSalesChannel, tishChannelCollects };`)(
        { getElementById: id => id === 'tishSalesChannel' ? select : elements[id] || reference }, () => { drawn++; });
    return { ...api, select, reference, classes, elements, rootClasses, drawn: () => drawn };
}

test('the partner number is asked only for a partner and does not stay for the next order', () => {
    const pos = screen();
    pos.select.selectedIndex = 1;
    pos.syncSalesChannel();
    assert.equal(pos.reference.hidden, false);
    assert.ok(pos.classes.has('is-external'));
    pos.reference.value = 'SN-1';
    pos.resetSalesChannel();
    assert.equal(pos.select.selectedIndex, 0);
    assert.equal(pos.reference.hidden, true);
    assert.equal(pos.reference.value, '');
    assert.equal(pos.drawn(), 2);
});

test('opening the page does not draw the summary before the rest of the screen is ready', () => {
    const wiring = page.slice(page.indexOf("tishSalesChannel?.addEventListener('change'"));
    assert.doesNotMatch(wiring.slice(0, wiring.indexOf("newOrderBtn.addEventListener('click'")), /^ {4}syncSalesChannel\(\);/m);
});

test('the cashier is asked who took the money only where it differs by order', () => {
    const pos = screen();
    const choose = index => { pos.select.selectedIndex = index; pos.syncSalesChannel(); };
    choose(1);
    assert.deepEqual([pos.tishChannelCollects(), pos.elements.tishChannelCollectedRow.hidden], [false, true]);
    choose(2);
    assert.deepEqual([pos.tishChannelCollects(), pos.elements.tishChannelCollectedRow.hidden], [true, true]);
    assert.ok(pos.rootClasses.has('tish-channel-collects'));
    choose(3);
    assert.deepEqual([pos.tishChannelCollects(), pos.elements.tishChannelCollectedRow.hidden], [false, false]);
    pos.elements.tishChannelCollected.checked = true;
    pos.syncSalesChannel();
    assert.ok(pos.rootClasses.has('tish-channel-collects'));
    pos.resetSalesChannel();
    assert.equal(pos.elements.tishChannelCollected.checked, false);
    assert.ok(!pos.rootClasses.has('tish-channel-collects'));
});

test('the total says the app was paid wherever the cashier is not asked about it', () => {
    assert.match(page, /<span>الإجمالي: <em class="tish-channel-paid">مدفوع بالتطبيق<\/em><\/span>/);
    assert.match(page, /#rbPosRoot \.tish-channel-paid \{display:none/);
    assert.match(page, /\.tish-channel-collects \.rb-order-panel:not\(\.tish-editing\) \.tish-channel-paid \{display:inline-block\}/);
    assert.match(page, /#tishChannelCollectedRow:not\(\[hidden\]\) ~ \.rb-summary \.tish-channel-paid \{display:none\}/);
});

test('the cashier panels take the height the screen has, down to a zoomed laptop', () => {
    const fit = page.slice(page.indexOf('TISH-POS-FIT-SCREEN'));
    const rules = fit.slice(0, fit.indexOf('</style>'));
    assert.match(rules, /@media screen and \(min-width:821px\) and \(min-height:451px\) \{/);
    assert.match(rules, /\.rb-products-panel, #rbPosRoot\.rb-pos \.rb-order-panel \{height:100%!important;max-height:none!important\}/);
    assert.match(rules, /#rbCartScroll \{min-height:84px!important\}/);
    assert.doesNotMatch(rules, /height:calc\(100dvh/);
});

test('switching between external channels clears both the former reference and the collection flag', () => {
    const pos = screen();
    pos.select.selectedIndex = 3;
    pos.changeSalesChannel();
    pos.reference.value = 'APP-A-1';
    pos.elements.tishChannelCollected.checked = true;
    pos.syncSalesChannel();
    assert.equal(pos.tishChannelCollects(), true);
    pos.select.selectedIndex = 4;
    pos.changeSalesChannel();
    assert.equal(pos.reference.value, '');
    assert.equal(pos.tishChannelCollects(), false);
    pos.reference.value = 'APP-B-2';
    pos.elements.tishChannelCollected.checked = true;
    pos.syncSalesChannel();
    assert.equal(pos.reference.value, 'APP-B-2');
    assert.equal(pos.tishChannelCollects(), true);
});

test('draft restoration checks the saved channel before consuming the saved draft', () => {
    const pos = screen();
    assert.equal(pos.canRestoreSalesChannel(5, pos.select), true);
    assert.equal(pos.canRestoreSalesChannel(99, pos.select), false);
    assert.equal(pos.canRestoreSalesChannel(1, {value: '1'}), true);
    assert.equal(pos.canRestoreSalesChannel(5, {value: '1'}), false);
    assert.equal(pos.canRestoreSalesChannel(undefined, pos.select), true);
    pos.select.options[3].disabled = true;
    assert.equal(pos.canRestoreSalesChannel(5, pos.select), false);
    const restore = page.slice(page.indexOf('async function restoreLocalDraft('), page.indexOf('function deleteLocalDraft('));
    assert.ok(restore.indexOf('canRestoreSalesChannel(') < restore.indexOf('tishWriteRecovery(draft,true)'));
    assert.ok(restore.indexOf('canRestoreSalesChannel(') < restore.indexOf('cart.set(key, item)'));
});

test('cashier percentages agree with exact decimal truncation rather than floating point rounding', () => {
    const start = page.indexOf('    function tishDiscountCents(');
    const end = page.indexOf('    function currentDiscount(', start);
    assert.ok(start >= 0 && end > start);
    const calculate = new Function(page.slice(start, end) + '; return tishDiscountCents;')();
    const amounts = [0, 1, 3, 10, 99, 115, 199, 1990, 3500, 9999, 100000, 1234567];
    const rates = [0, 0.001, 0.1, 1, 5.5, 7.125, 10, 12.5, 20, 33.333, 50, 100];
    for (const cents of amounts) for (const rate of rates) {
        const expected = Number(BigInt(cents) * BigInt(Math.round(rate * 1000)) / 100000n);
        assert.equal(calculate(cents, 'percentage', rate), expected, cents + ' @ ' + rate);
    }
    assert.equal(calculate(1990, 'percentage', 20), 398);
    assert.equal(calculate(100, 'fixed', 0.125), 13);
    assert.equal(calculate(500, 'fixed', 1.005), 101);
    assert.equal(calculate(100, 'fixed', 4), 100);
    assert.equal(calculate(100, 'none', 95), 0);
});

test('cashier computes both discounts in order and leaves the customer total in cents', () => {
    const discountSource = page.slice(page.indexOf('    function tishDiscountCents('), page.indexOf('    // TISH-UNIFIED-EDIT-TOTALS-V1'));
    const totalsSource = page.slice(page.indexOf('    function getTotals('), page.indexOf('    function productImage('));
    const calculate = new Function('cart', 'discountType', 'discountValue', 'channelRules', 'form', 'unifiedEditActive',
        discountSource + totalsSource + '; return getTotals();');
    const cart = new Map([[1, {price: 10, quantity: 2}], [2, {price: 15, quantity: 1}]]);
    const result = calculate(cart, {value: 'fixed'}, {value: '5'},
        {3: {discount_type: 'percentage', discount_value: 20}}, {querySelector: () => ({value: '3'})}, () => false);
    assert.deepEqual(result, {subtotal: 35, discount: 5, channelDiscount: 6, total: 24});
    const exact = calculate(new Map([[1, {price: 19.9, quantity: 1}]]), {value: 'none'}, {value: '0'},
        {3: {discount_type: 'percentage', discount_value: 20}}, {querySelector: () => ({value: '3'})}, () => false);
    assert.deepEqual(exact, {subtotal: 19.9, discount: 0, channelDiscount: 3.98, total: 15.92});
});

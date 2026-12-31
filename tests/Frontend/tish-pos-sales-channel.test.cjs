const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const page = fs.readFileSync(path.join(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8').replace(/\r\n/g, '\n');
const code = page.slice(page.indexOf('    const tishSalesChannel ='), page.indexOf('    async function clearOrder('));

function screen() {
    const partner = (value, collectedBy) => ({ value, dataset: { collectedBy }, hasAttribute: name => name === 'data-external' });
    const options = [{ value: '1', dataset: {}, hasAttribute: () => false }, partner('3', 'restaurant'), partner('4', 'channel'), partner('5', 'either')];
    const rootClasses = new Set();
    const elements = { tishChannelCollectedRow: { hidden: true }, tishChannelCollected: { checked: false },
        rbPosRoot: { classList: { toggle: (name, on) => on ? rootClasses.add(name) : rootClasses.delete(name) } } };
    const classes = new Set();
    const select = { options, selectedIndex: 0, get selectedOptions() { return [options[this.selectedIndex]]; },
        parentElement: { classList: { toggle: (name, on) => on ? classes.add(name) : classes.delete(name) } } };
    const reference = { hidden: true, value: '' };
    let drawn = 0;
    const api = new Function('document', 'renderSummary', `${code}; return { syncSalesChannel, resetSalesChannel, tishChannelCollects };`)(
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

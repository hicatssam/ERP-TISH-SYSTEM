const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const page = fs.readFileSync(path.join(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8').replace(/\r\n/g, '\n');
const code = page.slice(page.indexOf('    const tishSalesChannel ='), page.indexOf('    async function clearOrder('));

function screen() {
    const options = [{ value: '1', hasAttribute: () => false }, { value: '3', hasAttribute: name => name === 'data-external' }];
    const classes = new Set();
    const select = { options, selectedIndex: 0, get selectedOptions() { return [options[this.selectedIndex]]; },
        parentElement: { classList: { toggle: (name, on) => on ? classes.add(name) : classes.delete(name) } } };
    const reference = { hidden: true, value: '' };
    let drawn = 0;
    const api = new Function('document', 'renderSummary', `${code}; return { syncSalesChannel, resetSalesChannel };`)(
        { getElementById: id => id === 'tishSalesChannel' ? select : reference }, () => { drawn++; });
    return { ...api, select, reference, classes, drawn: () => drawn };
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

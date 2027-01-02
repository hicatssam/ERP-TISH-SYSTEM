const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const page = fs.readFileSync(path.join(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8');
const between = (from, to) => {
    const start = page.indexOf(from);
    assert.notEqual(start, -1, from);
    return page.slice(start, page.indexOf(to, start + from.length));
};

test('what stops a payment is said beside the confirm button', () => {
    const show = between('function showCheckoutError(', '\n    }\n\n    function currentDiscount');
    assert.match(show, /querySelector\('\.rb-modal-foot'\)\?\.before\(box\)/);
    assert.match(show, /setAttribute\('role', 'alert'\)/);
    assert.doesNotMatch(show, /\.prepend\(box\)/);
});

test('a sale the app was paid for prints the kitchen ticket, and an invoice when nothing goes to the kitchen', () => {
    const done = between("const channelPaidSale = tishChannelCollects();", '// TISH-KOT-KEEP-OPEN-V1');
    assert.ok(done.indexOf('resetSalesChannel()') > 0, 'read before the channel is reset');
    const choose = new Function('data', 'action', 'channelPaidSale',
        between('const kitchenTicket =', '// TISH-KOT-KEEP-OPEN-V1') + '\nreturn printUrl;');
    const saved = {kitchen_dispatched: true, thermal_kitchen_print_url: 'kitchen', combined_print_url: 'both', invoice_print_url: 'invoice'};
    assert.equal(choose(saved, 'bill_print', true), 'kitchen');
    assert.equal(choose(saved, 'bill_print', false), 'both');
    assert.equal(choose(saved, 'kot_print', false), 'kitchen');
    assert.equal(choose({...saved, kitchen_dispatched: false}, 'bill_print', true), 'both');
});

test('the window that moves an order to another table is never opened under the orders list', () => {
    const open = between('const openTransferModal = ', '\n    };');
    assert.ok(open.indexOf('closeDrawer();') > 0);
    assert.ok(open.indexOf('closeDrawer();') < open.indexOf('tableTransferModal.hidden = false'));
});

test('the order shows the customer, discount and notes it already carries', () => {
    const mark = between('function tishMarkDetails()', '\n    }\n\n    function renderSummary');
    assert.match(mark, /textContent = customer \|\| 'العميل'/);
    assert.match(mark, /classList\.toggle\('is-filled'/);
    assert.match(between('function renderSummary()', '\n    }\n'), /tishMarkDetails\(\);/);
});

test('night mode gives every light surface of the day its dark one', () => {
    const night = between('/* Night mode:', '</style>');
    assert.match(night, /--rb-surface:#1c2025/);
    for (const part of ['.rb-products-panel', '.rb-modal-head', '.rb-modal-foot', '.rb-product-card', '#tishPosTableStripV1', '.tish-v12-account-card']) {
        assert.ok(night.includes(part), part);
    }
});

test('open orders show their saved channel and a separate hospitality action', () => {
    const banner = between('function unifiedEditBanner()', '// TISH-UNIFIED-EDIT-SUBMIT-V1');
    assert.match(banner, /state\.snapshot\.sales_channel/);
    assert.match(banner, /data-unified-channel/);
    assert.match(banner, /data-unified-hospitality/);
    assert.match(banner, /button\.disabled = button\.disabled \|\| locked/);
    const action = between('async function unifiedEditOrderAction(', '/** Payment and kitchen buttons');
    assert.match(action, /await unifiedEditSave\(\)/);
    assert.match(action, /expected_total_cents:hospitality\.total_cents/);
    assert.match(action, /operation_token:window\.crypto\.randomUUID\(\)/);
    assert.match(action, /sessionStorage\.setItem\(recoveryKey/);
    assert.match(action, /data\.operation_token !== payload\.operation_token/);
    assert.match(action, /window\.tishOpenAppendHospitality\(hospitality\.append_url, hospitality\.url\)/);
    assert.doesNotThrow(() => new Function(action));
});

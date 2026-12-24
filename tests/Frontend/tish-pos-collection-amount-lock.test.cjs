const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const view = fs.readFileSync(
    path.resolve(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8'
);
// Each collection panel is one inline script without Blade expressions.
const script = marker => {
    const code = [...view.matchAll(/<script>([\s\S]*?)<\/script>/g)]
        .map(match => match[1]).filter(body => body.includes(marker));
    assert.equal(code.length, 1, marker);
    return code[0];
};

function screen(code) {
    const elements = {};
    const make = () => ({
        value: '', checked: false, disabled: false, hidden: false, open: false,
        dataset: {}, style: {}, listeners: {}, textContent: '',
        addEventListener(type, fn) { (this.listeners[type] ??= []).push(fn); },
        setAttribute() {}, replaceChildren() {}, add() {}, reset() {},
        checkValidity() { return true; }, showModal() { this.open = true; },
        close() { this.open = false; },
        fire(type) { return (this.listeners[type] ?? []).map(fn => fn({preventDefault() {}})); },
    });
    const el = id => (elements[id] ??= make());
    const requests = [];
    const reply = () => new Promise(resolve => requests.push(data => resolve({
        ok: true, json: async () => data,
    })));
    const document = Object.assign(make(), {getElementById: el, querySelector: () => ({content: 'csrf'})});
    const window = {location: {href: 'http://pos.test/', origin: 'http://pos.test'}};
    const sent = [];
    const collected = [];
    window.dispatchEvent = event => collected.push([event.type, event.detail.settled]);
    window.tishCollectionV72 = {submit: async (url, options) => {
        sent.push(JSON.parse(options.body));
        return {ok: true, json: async () => ({ok: true, status: 'confirmed', balance: {total: 31, paid: 10, remaining: 21}})};
    }};
    vm.runInNewContext(code, {document, window, URL, fetch: reply, Option: function () {}, console, setTimeout,
        CustomEvent: function (type, {detail}) { Object.assign(this, {type, detail}); }});
    const trigger = {dataset: {tishTransfer: '/collect', location: '1'}};
    const open = () => document.listeners.click.forEach(fn => fn({
        target: {closest: () => trigger}, preventDefault() {},
    }));
    return {el, open, requests, sent, collected, settle: () => new Promise(resolve => setImmediate(resolve))};
}

const balance = {
    ok: true, number: 'T-1', cash_method: {id: 1, type: 'cash'},
    methods: [], accounts: [], balance: {total: 31, paid: 0, pending: 0, remaining: 31},
};

test('cash amount and confirmation stay locked until the balance is loaded', async () => {
    const pos = screen(script('// TISH-CASH-COLLECTION-V33.1'));
    pos.open();
    pos.el('ttChooseCash').fire('click');
    assert.equal(pos.el('ttCashAmount').disabled, true);
    assert.equal(pos.el('ttCashReceived').disabled, true);
    assert.equal(pos.el('ttCashSave').disabled, true);

    pos.requests[0](balance);
    await pos.settle();
    assert.equal(pos.el('ttCashAmount').disabled, false);
    assert.equal(pos.el('ttCashReceived').disabled, false);
    assert.equal(pos.el('ttCashAmount').value, '31.00');

    // More than the remaining balance can never be saved.
    pos.el('ttCashReceived').checked = true;
    pos.el('ttCashAmount').value = '50';
    pos.el('ttCashAmount').fire('input');
    assert.equal(pos.el('ttCashSave').disabled, true);

    pos.el('ttCashAmount').value = '10';
    pos.el('ttCashAmount').fire('input');
    assert.equal(pos.el('ttCashSave').disabled, false);
    await Promise.all(pos.el('ttCashSave').fire('click'));
    assert.deepEqual(pos.sent.map(body => [body.amount, body.expected_remaining]), [[10, 31]]);
    assert.equal(pos.el('ttCashAmount').disabled, true);
    // Part of the balance is left, so the open order must not be closed as paid.
    await new Promise(resolve => setTimeout(resolve, 5));
    assert.deepEqual(pos.collected, [['tish:order-collected', false]]);
});

test('transfer amount and confirmation stay locked until the balance is loaded', async () => {
    const pos = screen(script("$('ttFull').addEventListener"));
    pos.open();
    assert.equal(pos.el('ttAmount').disabled, true);
    assert.equal(pos.el('ttConfirmed').disabled, true);

    pos.requests[0](balance);
    await pos.settle();
    assert.equal(pos.el('ttAmount').disabled, false);
    assert.equal(pos.el('ttConfirmed').disabled, false);
    assert.equal(pos.el('ttAmount').value, '31.00');
});

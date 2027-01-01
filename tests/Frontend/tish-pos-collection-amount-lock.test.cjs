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
        elements: [], dataset: {}, style: {}, listeners: {}, textContent: '',
        addEventListener(type, fn) { (this.listeners[type] ??= []).push(fn); },
        setAttribute() {}, replaceChildren() {}, add() {}, reset() {},
        checkValidity() { return true; }, showModal() { this.open = true; },
        close() { this.open = false; },
        fire(type, event = {}) { return (this.listeners[type] ?? []).map(fn => fn({preventDefault() {}, ...event})); },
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
    window.tishCollectionV72 = {pending: () => null, submit: async (url, options) => {
        sent.push(JSON.parse(options.body));
        const balance = sent.at(-1).cash_method_id
            ? {total: 60, paid: 60, remaining: 0} : {total: 31, paid: 10, remaining: 21};
        return {ok: true, json: async () => ({ok: true, status: 'confirmed', balance})};
    }};
    vm.runInNewContext(code, {document, window, URL, fetch: reply, Option: function () {}, console, setTimeout,
        CustomEvent: function (type, {detail}) { Object.assign(this, {type, detail}); }});
    const trigger = {closest: () => null, dataset: {tishTransfer: '/collect', location: '1'}};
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

test('mixed collection computes change in cents, resets consent and sends both parts together', async () => {
    const pos = screen(script('window.tishChangeSplit = function') + '\n' + script("$('ttFull').addEventListener"));
    pos.open();
    assert.equal(pos.el('ttChooseMixed').hidden, true);
    pos.requests[0]({...balance, can_split: true, methods: [{id: 3, name: 'Bank'}],
        accounts: [{id: 21, payment_method_id: 3, name: 'Test'}],
        balance: {total: 60, paid: 4, remaining: 56, pending: 0}});
    await pos.settle();
    assert.equal(pos.el('ttChooseMixed').hidden, false);
    pos.el('ttMixedNet').toggleAttribute = () => {};
    pos.el('ttMixedTendered').focus = () => {};
    pos.el('ttChooseMixed').fire('click');
    const input = (id, value) => {
        pos.el(id).value = value;
        pos.el(id).fire('input');
    };
    input('ttMixedTendered', '50');
    assert.equal(pos.el('ttAmount').value, '6.00');
    assert.equal(pos.el('ttSave').disabled, false);
    assert.doesNotMatch(view, /data-net=|data-change-toggle/);
    input('ttMixedTendered', '200');
    assert.match(pos.el('ttMixedNet').textContent, /144\.00/);
    assert.equal(pos.el('ttSave').disabled, true);
    input('ttMixedReturned', '150');
    assert.equal(pos.el('ttAmount').value, '6.00');
    input('ttMixedTendered', '73.50');
    input('ttMixedReturned', '23.75');
    assert.equal(pos.el('ttAmount').value, '6.25');
    input('ttMixedTendered', '100');
    for (const invalid of ['', '0', '44', '100', '101', '-1', '50.001']) {
        input('ttMixedReturned', invalid);
        assert.equal(pos.el('ttAmount').value, '');
        assert.equal(pos.el('ttSave').disabled, true);
    }
    input('ttMixedReturned', '50.25');
    assert.equal(pos.el('ttAmount').value, '6.25');
    pos.el('ttConfirmed').checked = true;
    input('ttMixedReturned', '50');
    assert.equal(pos.el('ttConfirmed').checked, false);
    assert.equal(pos.el('ttAmount').value, '6.00');
    assert.equal(pos.el('ttAmount').readOnly, true);
    assert.equal(pos.el('ttSave').disabled, false);
    input('ttSender', 'سامي');
    assert.equal(pos.el('ttSave').disabled, false);
    assert.match(pos.el('ttSave').textContent, /6\.00/);
    await Promise.all(pos.el('ttForm').fire('submit'));
    assert.equal(pos.sent.length, 0);
    await Promise.all(pos.el('ttForm').fire('submit', {submitter: pos.el('ttSave')}));
    assert.equal(pos.sent.length, 1);
    assert.equal(pos.el('ttRemaining').textContent, '0.00 ₪');
    const payload = pos.sent[0];
    assert.equal(payload.sender_name, 'سامي');
    assert.equal(payload.reference_number, null);
    assert.equal(payload.amount, undefined);
    assert.deepEqual([payload.cash_method_id, payload.cash_received, payload.change_returned,
        payload.transfer_amount, payload.expected_remaining], [1, 100, 50, 6, 56]);
});

test('a cashier without split permission still has the ordinary transfer form', async () => {
    const pos = screen(script("$('ttFull').addEventListener"));
    pos.open();
    pos.requests[0]({...balance, can_split: false, accounts: [{id: 21, payment_method_id: 3}]});
    await pos.settle();
    assert.equal(pos.el('ttChooseMixed').hidden, true);
    assert.equal(pos.el('ttAmount').readOnly, false);
    assert.equal(pos.el('ttReference').disabled, false);
    assert.equal(pos.el('ttAmount').value, '31.00');
});

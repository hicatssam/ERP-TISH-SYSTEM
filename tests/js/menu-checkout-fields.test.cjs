const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.join(__dirname, '../..');
const page = fs.readFileSync(path.join(root, 'resources/views/customer-menu/checkout/checkout.blade.php'), 'utf8');
const between = (from, to) => page.slice(page.indexOf(from), page.indexOf(to, page.indexOf(from)));
const code = between('function checkoutProblems()', 'const reviewFields') + between('function latinDigits', 'function saveCustomerDetails');

function problems({fields = {}, service = 'takeaway', table = '', method = '1', account = '', methods, proof = {}, sender = {}} = {}) {
    const elements = {};
    for (const name of ['name', 'phone', 'address', 'car_type', 'car_color', 'parking_spot']) {
        elements[name] = {name, value: fields[name] ?? ''};
    }
    const nodes = {
        checkoutForm: {elements},
        serviceType: {value: service},
        tableField: {lastElementChild: {}},
        tableIdInput: {name: 'table', value: table},
        paymentMethodId: {name: 'method', value: method},
        paymentMethods: {name: 'methods', querySelector: () => null},
        paymentAccountId: {value: account},
        paymentAccountSelect: {name: 'account'},
        paymentProofInput: {name: 'proof', required: false, files: [], ...proof},
        tishProofCount: {},
        tishSenderName: {name: 'sender', required: false, value: '', ...sender},
    };
    const document = {getElementById: id => nodes[id], querySelector: () => ({disabled: false})};
    const context = {document, methods: methods ?? [{id: 1, accounts: []}]};
    const list = vm.runInNewContext(`${code}; checkoutProblems()`, context);
    return {names: Array.from(list, problem => problem.field.name), account: nodes.paymentAccountId.value};
}
const customer = {name: 'Sami', phone: '0599123456'};

test('a complete order has no problems and Arabic digits count as a phone number', () => {
    assert.deepEqual(problems({fields: customer}).names, []);
    assert.deepEqual(problems({fields: {...customer, phone: '٠٥٩٩١٢٣٤٥٦'}}).names, []);
    assert.deepEqual(problems({fields: {...customer, phone: '۰۵۹۹۱۲۳۴۵۶'}}).names, []);
});

test('missing details are listed in page order', () => {
    assert.deepEqual(problems({method: ''}).names, ['name', 'phone', 'methods']);
    assert.deepEqual(problems({fields: {name: 'Sami', phone: 'abc12'}}).names, ['phone']);
});

test('each way of receiving the order asks for its own details', () => {
    assert.deepEqual(problems({fields: customer, service: 'dine_in'}).names, ['table']);
    assert.deepEqual(problems({fields: customer, service: 'dine_in', table: '4'}).names, []);
    assert.deepEqual(problems({fields: customer, service: 'delivery'}).names, ['address']);
    assert.deepEqual(problems({fields: customer, service: 'outdoor'}).names, ['car_type', 'car_color', 'parking_spot']);
});

test('a transfer needs its account and either the receipt or the sender name', () => {
    const two = [{id: 1, accounts: [{id: 5}, {id: 6}]}];
    assert.deepEqual(problems({fields: customer, methods: two}).names, ['account']);
    assert.deepEqual(problems({fields: customer, methods: two, account: '6'}).names, []);
    assert.equal(problems({fields: customer, methods: [{id: 1, accounts: [{id: 5}]}]}).account, '5');
    assert.deepEqual(problems({fields: customer, proof: {required: true}}).names, ['proof']);
    assert.deepEqual(problems({fields: customer, proof: {required: true, files: [{}]}}).names, []);
    assert.deepEqual(problems({fields: customer, sender: {required: true, value: ' '}}).names, ['sender']);
});

test('every checkout message has an English text', () => {
    const dictionary = fs.readFileSync(path.join(root, 'public/assets/js/customer-menu/i18n.js'), 'utf8');
    const messages = [...between('function checkoutProblems()', 'let flaggedFields').matchAll(/'([^'\n]*[\u0600-\u06ff][^'\n]*)'/g)].map(match => match[1]);
    assert.ok(messages.length >= 12);
    for (const message of messages) assert.ok(dictionary.includes(JSON.stringify(message) + ':'), message);
});

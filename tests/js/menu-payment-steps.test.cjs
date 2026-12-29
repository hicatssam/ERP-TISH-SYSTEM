const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const menuPage = require('./_menu-page.cjs');

const root = path.join(__dirname, '../..');
const page = menuPage('checkout/checkout');
const between = (from, to) => page.slice(page.indexOf(from), page.indexOf(to, page.indexOf(from)));
const dictionary = fs.readFileSync(path.join(root, 'public/assets/js/customer-menu/i18n.js'), 'utf8');
const fill = (text, values) => Object.entries(values).reduce((line, [key, value]) => line.replace(`{${key}}`, value), text);

function steps(method, transfer) {
    const nodes = {payStepTransfer: {span: {}}, payStepProof: {}, payStepSend: {}, paymentHint: {}};
    nodes.payStepTransfer.querySelector = () => nodes.payStepTransfer.span;
    vm.runInNewContext(between('function paintPaymentSteps', "document.getElementById('tishEvidenceOptions')") + '\npaintPaymentSteps(method, transfer);', {
        method, transfer, menuT: text => text, menuF: fill,
        CM: {cartTotal: () => 42, money: value => `₪${value}`},
        document: {getElementById: id => nodes[id]},
    });
    return nodes;
}

test('a wallet names its own app and the amount, then asks to come back', () => {
    const shown = steps({type: 'electronic_wallet', name: 'بال باي', accounts: [{id: 1}]}, true);
    assert.equal(shown.payStepTransfer.span.textContent, 'افتح تطبيق بال باي وحوّل ₪42 إلى هذا الحساب');
    assert.deepEqual([shown.payStepTransfer.hidden, shown.payStepProof.hidden, shown.payStepSend.hidden], [false, false, false]);
    assert.equal(shown.paymentHint.hidden, true);
});

test('a bank transfer may come from any bank app', () => {
    const shown = steps({type: 'bank_transfer', name: 'بنك فلسطين', accounts: [{id: 1}]}, true);
    assert.equal(shown.payStepTransfer.span.textContent, 'افتح تطبيق البنك وحوّل ₪42 إلى هذا الحساب');
});

test('cash has no transfer steps and says when it is paid', () => {
    const shown = steps({type: 'cash', name: 'نقداً', accounts: []}, false);
    assert.deepEqual([shown.payStepTransfer.hidden, shown.payStepProof.hidden, shown.payStepSend.hidden], [true, true, true]);
    assert.equal(shown.paymentHint.hidden, false);
    assert.equal(shown.paymentHint.textContent, 'تدفع نقداً عند استلام الطلب.');
});

test('the line above the button says the first thing that is missing, then that all is ready', () => {
    const line = {classList: {toggle(name, on) { line.ready = on; }}};
    const run = problems => vm.runInNewContext(between('function paintNextStep()', 'for (const type of') + '\npaintNextStep();', {
        methods: [{id: 1}], menuT: text => text, checkoutProblems: () => problems,
        CM: {cartRows: () => [{}], expiredMealRows: () => []}, document: {getElementById: () => line},
    });
    run([{message: 'اكتب اسمك.'}, {message: 'اختر طريقة الدفع قبل تأكيد الطلب.'}]);
    assert.deepEqual([line.textContent, line.ready], ['المطلوب الآن: اكتب اسمك.', false]);
    run([]);
    assert.deepEqual([line.textContent, line.ready], ['كل شيء جاهز. أرسل طلبك.', true]);
});

test('what was typed stays in the tab only and leaves with the order', () => {
    const typed = between('const TYPED_KEY', '// Runs before the availability check');
    assert.ok(typed.length > 500);
    assert.doesNotMatch(typed, /localStorage/);
    assert.match(page, /tishClearPaymentDraft\(\); sessionStorage\.removeItem\(TYPED_KEY\)/);
    assert.match(page, /localStorage\.removeItem\(DETAILS_KEY\); sessionStorage\.removeItem\(TYPED_KEY\)/);
});

test('the payment steps have an English text', () => {
    const view = fs.readFileSync(path.join(root, 'resources/views/customer-menu/checkout/checkout.blade.php'), 'utf8');
    const texts = [
        ...between('function paintPaymentSteps', "document.getElementById('tishEvidenceOptions')").matchAll(/'([^'\n]*[\u0600-\u06ff][^'\n]*)'/g),
        ...between('function paintNextStep()', 'for (const type of').matchAll(/'([^'\n]*[\u0600-\u06ff][^'\n]*)'/g),
        ...[...view.matchAll(/class="pay-(?:step|hint)".*$/gm)].flatMap(line => [...line[0].matchAll(/>([^<>]*[\u0600-\u06ff][^<>]*)</g)]),
    ].map(match => match[1].trim());
    assert.ok(texts.length >= 8, String(texts.length));
    for (const text of texts) assert.ok(dictionary.includes(JSON.stringify(text) + ':'), text);
});

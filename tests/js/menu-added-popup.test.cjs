const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../resources/views/customer-menu/partials/cart-engine.blade.php'), 'utf8');
const code = source.slice(source.indexOf('    let toastTimer;'), source.indexOf('    function cartRows()'));

function popup(cartUrl, english = false) {
    const node = tag => ({
        tag, children: [], dataset: {}, attributes: {}, shown: false,
        append(...items) { this.children.push(...items); },
        replaceChildren() { this.children = []; },
        setAttribute(name, value) { this.attributes[name] = value; },
        get classList() { return {add: () => { this.shown = true; }, remove: () => { this.shown = false; }}; },
    });
    const toast = node('div');
    if (cartUrl) toast.dataset.cartUrl = cartUrl;
    const document = {getElementById: () => toast, createElement: node};
    const api = vm.runInNewContext(`${code}; ({toast, addedToast})`, {document, mealEnglish: english, setTimeout: () => 1, clearTimeout() {}});
    return {toast, api, actions: () => toast.children.find(x => x.className === 'tish-toast-actions')};
}

test('adding a product offers completing the payment in the cart', () => {
    const {toast, api, actions} = popup('/menu/B01/cart');
    api.addedToast('added');
    const [pay, more] = actions().children;
    assert.deepEqual([pay.tag, pay.href, pay.textContent], ['a', '/menu/B01/cart', 'إكمال الدفع']);
    assert.equal(more.textContent, 'متابعة التصفح');
    assert.equal(toast.shown, true);
    more.onclick();
    assert.equal(toast.shown, false);
});

test('English menu shows English buttons', () => {
    const {api, actions} = popup('/menu/B01/cart', true);
    api.addedToast('added');
    assert.deepEqual(actions().children.map(x => x.textContent), ['Complete payment', 'Keep browsing']);
});

test('other messages and the cart page itself have no buttons', () => {
    const page = popup('/menu/B01/cart');
    page.api.addedToast('added');
    page.api.toast('warning', 10, 'warning');
    assert.equal(page.actions(), undefined);
    const cart = popup(null);
    cart.api.addedToast('added');
    assert.equal(cart.actions(), undefined);
});

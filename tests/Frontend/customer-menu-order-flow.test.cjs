const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const menuPage = require('../js/_menu-page.cjs');
const root = path.resolve(__dirname, '../..');
const products = [{product_id: 1, name: 'Cake', price: 10, available: true, is_variant_product: true,
    variants: [{id: 2, name: 'Large', price: 18, modifier_groups: [{id: 3, modifiers: [{id: 4, name: 'Extra', price_delta: 2}]}]}], modifier_groups: []}];
function makeClassList() {
    const names = new Set();
    return {
        add(name) { names.add(name); },
        remove(name) { names.delete(name); },
        contains(name) { return names.has(name); },
        toggle(name, force) {
            const shouldAdd = force === undefined ? !names.has(name) : Boolean(force);
            if (shouldAdd) names.add(name); else names.delete(name);
            return shouldAdd;
        },
    };
}
function cart(blocked = false, saved = {}, table = null, motion = false) {
    const values = new Map([['dahab_cart_B01', JSON.stringify(saved)]]);
    const stickyCart = {hidden: true, attributes: {}, classList: makeClassList(), setAttribute(name, value) { this.attributes[name] = value; }};
    const animations = [];
    if (motion) {
        stickyCart.animate = (_, options) => {
            animations.push(options.duration);
            return {finished: Promise.resolve(), cancel() {}};
        };
        stickyCart.querySelectorAll = () => [];
    }
    const stickyCount = {textContent: ''};
    const stickyTotal = {textContent: ''};
    const bodyClassList = makeClassList();
    const menuClassList = makeClassList();
    const nodes = {cmStickyCart: stickyCart, cmStickyCartCount: stickyCount, cmStickyCartTotal: stickyTotal};
    const source = fs.readFileSync(path.join(root, 'public/assets/js/customer-menu/view-cart-engine.js'), 'utf8');
    const engine = {products, english: false, mealStatus: {}, mealStatusUrl: '/menu/B01/meal-schedules', location: 'B01',
        table, leaveTable: false, currency: '₪', webpProducts: {}};
    const context = {performance, window: {TishMenuData: {engine}}, document: {documentElement: {lang: 'ar'}, body: {classList: bodyClassList}, addEventListener() {}, dispatchEvent() {},
        querySelectorAll() { return []; }, querySelector(selector) { return selector === 'main.menu-area' ? {classList: menuClassList} : null; },
        getElementById(id) { return nodes[id] || null; }},
        localStorage: {getItem(k) {return values.get(k) || null;}, setItem(k, v) {if(blocked) throw Error('blocked'); values.set(k, v);}},
        sessionStorage: {getItem(k) {return values.get(k) || null;}, setItem(k, v) {values.set(k, v);}, removeItem(k) {values.delete(k);}},
        CustomEvent: class {}, setTimeout, clearTimeout, console: {...console, warn() {}}};
    vm.runInNewContext(source, context);
    const customerMenu = context.window.CustomerMenu;
    customerMenu.__testNodes = nodes;
    customerMenu.__testAnimations = animations;
    customerMenu.__testBodyClassList = bodyClassList;
    customerMenu.__testMenuClassList = menuClassList;
    return customerMenu;
}
test('variant-only add-ons keep the same price through cart reload', () => {
    const cm = cart();
    assert.equal(cm.addToCart(1, 2, {variantId: 2, modifiers: [{modifier_id: 4, quantity: 1}]}), true);
    assert.equal(cm.cartTotal(), 40);
    const reloaded = cart(false, Object.fromEntries(cm.cartRows().map(row => [row.key, row])));
    assert.equal(reloaded.cartTotal(), 40);
    assert.equal(reloaded.cartRows()[0].modifiers[0].modifier_id, 4);
});
test('mobile cart summary mirrors quantity and total, then hides when empty', () => {
    const cm = cart();
    const {cmStickyCart, cmStickyCartCount, cmStickyCartTotal} = cm.__testNodes;
    cm.addToCart(1, 2, {variantId: 2});
    assert.equal(cmStickyCart.hidden, false);
    assert.equal(cmStickyCartCount.textContent, 'قطعتان');
    assert.equal(cmStickyCartTotal.textContent, '36 ₪');
    assert.equal(cmStickyCart.attributes['aria-label'], 'عرض السلة، قطعتان، الإجمالي 36 ₪');
    assert.equal(cm.__testBodyClassList.contains('cm-has-sticky-cart'), true);
    cm.removeFromCart(cm.cartRows()[0].key);
    assert.equal(cmStickyCart.hidden, true);
    assert.equal(cm.__testBodyClassList.contains('cm-has-sticky-cart'), false);
});
test('sticky cart unfolds once and pulses only when quantity increases', () => {
    const cm = cart(false, {}, null, true);
    cm.syncBadges();
    cm.addToCart(1, 2, {variantId: 2});
    cm.syncBadges();
    cm.changeCart(cm.cartRows()[0].key, 1);
    cm.changeCart(cm.cartRows()[0].key, -1);
    assert.deepEqual(cm.__testAnimations, [420, 340]);
    assert.equal(cm.__testNodes.cmStickyCartCount.textContent, 'قطعتان');
});
test('cart quantity stops at the server limit and can be removed', () => {
    const cm = cart(); cm.addToCart(1, 50, {variantId: 2});
    const key = cm.cartRows()[0].key;
    cm.changeCart(key, 1); assert.equal(cm.cartCount(), 50);
    cm.changeCart(key, -50); assert.equal(cm.cartCount(), 0);
});
test('ordering again uses today\'s menu, reports what changed and never doubles', () => {
    const cm = cart(), large = {id: 1, name: 'Old name', quantity: 2, options: {variantId: 2, modifiers: [{modifier_id: 4, quantity: 1}]}};
    const lines = [large, {...large, options: {variantId: 9, modifiers: []}}, {...large, options: {variantId: 2, modifiers: [{modifier_id: 99, quantity: 1}]}}, {id: 77, name: 'Gone', quantity: 1, options: {}}];
    const plain = value => JSON.parse(JSON.stringify(value));
    assert.deepEqual(plain(cm.orderAgain(lines)), {added: 1, missed: [{id: 1, name: 'Cake', reason: ''}, {id: 1, name: 'Cake', reason: ''}, {id: null, name: 'Gone', reason: 'غير متوفر حالياً'}]});
    assert.equal(cm.cartTotal(), 40);
    cm.orderAgain(lines);
    assert.equal(cm.cartCount(), 2);
    cm.changeCart(cm.cartRows()[0].key, 3);
    cm.orderAgain(lines);
    assert.equal(cm.cartCount(), 5);
});
test('blocked storage does not interrupt successful checkout housekeeping', () => {
    const cm = cart(true); cm.addToCart(1, 1, {variantId: 2});
    assert.doesNotThrow(() => cm.pushOrder({url: '/menu/order/token'}));
    assert.doesNotThrow(() => cm.clearCart()); assert.equal(cm.cartCount(), 0);
});
test('retried order is stored once in history', () => {
    const cm = cart(); cm.pushOrder({url: '/track/1', location: 'B01'}); cm.pushOrder({url: '/track/1', location: 'B01'});
    assert.equal(cm.ordersHistory().length, 1);
});
async function worker({networkFails = false, path: asset = '/assets/app.js', destination = 'script', saved = true, savedAt = Date.now(), headers = {}} = {}) {
    const handlers = {}, requests = [], stored = []; const waits = [];
    const fresh = {ok: true, status: 200, redirected: false, headers: new Headers({date: new Date(savedAt).toUTCString()}), clone() { return this; }, tag: 'fresh'};
    const cached = saved ? {tag: 'old', headers: new Headers({date: new Date(savedAt).toUTCString()})} : undefined;
    const context = {URL, Response, Date, self: {location: {origin: 'https://example.test'}, addEventListener(type, fn) { handlers[type] = fn; }},
        caches: {async match() {return cached;}, async open() {return {async put(request) {stored.push(request.url);}, async keys() {return [];}, async delete() {}};}},
        async fetch(request, opts) {requests.push(opts?.cache || 'default'); if (networkFails) throw Error('offline'); return fresh;}};
    vm.runInNewContext(fs.readFileSync(path.join(root, 'public/sw.js'), 'utf8'), context);
    let response;
    handlers.fetch({request: {method: 'GET', mode: 'cors', url: 'https://example.test' + asset, destination, headers: new Headers(headers)},
        respondWith(p) {response = p;}, waitUntil(p) {waits.push(p);}});
    const result = await response;
    for (let i = 0; i < waits.length; i++) await waits[i];
    return {response: result, requests, stored};
}
test('installed app uses the new script immediately when online', async () => {
    const result = await worker(); assert.equal(result.response.tag, 'fresh'); assert.deepEqual(result.requests, ['no-cache']);
});
test('installed app retains cached assets when offline', async () => {
    assert.equal((await worker({networkFails: true})).response.tag, 'old');
});
const hash = 'a'.repeat(64);
for (const [asset, destination] of [
    ['/assets/css/customer-menu/bundle-shared.min.css?v=62ef4d822559', 'style'],
    ['/assets/js/customer-menu/menu-search.js?v=1', 'script'],
    ['/assets/tish-paper/light-1/background.webp', 'image'],
    [`/storage/tish-optimized/menu/${hash}-500.webp`, 'image'],
]) {
    test(`a saved copy of ${asset.slice(0, 60)} is used without asking the network`, async () => {
        const again = await worker({path: asset, destination});
        assert.equal(again.response.tag, 'old'); assert.deepEqual(again.requests, []);
        const first = await worker({path: asset, destination, saved: false});
        assert.equal(first.response.tag, 'fresh'); assert.deepEqual(first.requests, ['default']);
        assert.equal(first.stored.length, 1);
    });
}
test('artwork without a version is shown at once and refreshed once a day', async () => {
    const icon = {path: '/assets/tish-paper/icons/cart.svg', destination: 'image'};
    assert.deepEqual((await worker(icon)).requests, []);
    const old = await worker({...icon, savedAt: Date.now() - 25 * 3600 * 1000});
    assert.equal(old.response.tag, 'old'); assert.deepEqual(old.requests, ['no-cache']); assert.equal(old.stored.length, 1);
    assert.equal((await worker({...icon, savedAt: 0, networkFails: true})).response.tag, 'old');
    // Not saved yet: the browser's own cache may answer, and an old answer is checked too.
    assert.deepEqual((await worker({...icon, saved: false})).requests, ['default']);
    assert.deepEqual((await worker({...icon, saved: false, savedAt: 0})).requests, ['default', 'no-cache']);
});
test('uploaded pictures and pages with private pictures still ask the network first', async () => {
    for (const asset of ['/storage/products/photo.png', '/storage/products/photo.png?v=2', '/orders/5/proof', '/assets/app.js']) {
        const result = await worker({path: asset, destination: asset.endsWith('.js') ? 'script' : 'image'});
        assert.equal(result.response.tag, 'fresh', asset); assert.deepEqual(result.requests, ['no-cache'], asset);
    }
});

test('standalone app checks service worker updates too', async () => {
    let registered = false, updated = false;
    const source = menuPage('partials/pwa-install').split('<script>')[1].split('</script>')[0];
    const navigator = {serviceWorker: {register(url, options) {
        assert.equal(url, '/sw.js'); assert.equal(options.updateViaCache, 'none'); registered = true;
        return Promise.resolve({update() {updated = true; return Promise.resolve();}});
    }}};
    const loaded = [];
    const run = readyState => vm.runInNewContext(source, {navigator, document: {readyState, getElementById() {return null;}},
        window: {matchMedia() {return {matches: true};}, navigator, addEventListener(name, call) {if (name === 'load') loaded.push(call);}}});
    run('loading');
    assert.equal(registered, false, 'the page itself comes first on a slow line');
    loaded.forEach(call => call());
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(registered, true); assert.equal(updated, true);
    registered = false;
    run('complete');
    assert.equal(registered, true, 'an open page registers at once');
});

test('refresh token is reused for the same cart but changes for a changed cart', () => {
    const cm = cart(); cm.addToCart(1, 1, {variantId: 2});
    assert.equal(cm.checkoutToken('first'), 'first');
    assert.equal(cm.checkoutToken('new-page'), 'first');
    cm.changeCart(cm.cartRows()[0].key, 1);
    assert.equal(cm.checkoutToken('changed-cart'), 'changed-cart');
});
test('successful checkout clears the pending request token', () => {
    const cm = cart(); cm.addToCart(1, 1, {variantId: 2}); cm.checkoutToken('first');
    cm.clearCart(); cm.addToCart(1, 1, {variantId: 2});
    assert.equal(cm.checkoutToken('second-order'), 'second-order');
});

test('selected bank account exposes receiving details and escapes instructions', () => {
    const source = menuPage('checkout/checkout');
    const fn = source.slice(source.indexOf('function renderSelectedPaymentAccount()'), source.indexOf('\n}\n', source.indexOf('function renderSelectedPaymentAccount()')) + 3);
    const target = {innerHTML: ''};
    const context = {menuT: label => label, tishCopyButton: () => '', methods: [{id: 1, accounts: [{id: 2, account_number: 'ACC-123', account_holder_name: 'Dahab', iban: 'PS-123', instructions: '<img src=x>'}]}],
        CM: cart(), document: {getElementById(id) {return id === 'selectedPaymentAccount' ? target : {value: id === 'paymentMethodId' ? '1' : '2'};}}};
    vm.runInNewContext(fn + '\nrenderSelectedPaymentAccount();', context);
    assert.match(target.innerHTML, /ACC-123/); assert.match(target.innerHTML, /Dahab/); assert.match(target.innerHTML, /PS-123/);
    assert.match(target.innerHTML, /&lt;img/); assert.doesNotMatch(target.innerHTML, /<img/);
});

test('QR table is carried across menu pages and cleared after checkout', () => {
    const cm = cart(false, {}, {id: 7, code: 'T7'});
    assert.equal(cm.selectedTable().id, 7);
    cm.clearCart(); assert.equal(cm.selectedTable(), null);
});
test('QR checkout preselects only the server-resolved table when dine-in is enabled', () => {
    const source = menuPage('checkout/checkout');
    const fn = source.slice(source.indexOf('function showLockedTable()'), source.indexOf('function serviceFields()'));
    assert.match(fn, /qrTable/);
    for (const [qrTable, dineIn, expected] of [
        [{id: 7, name: 'T7'}, true, '7'],
        [null, true, ''],
        [{id: 7, name: 'T7'}, false, ''],
    ]) {
        const service = {options: [{value: 'takeaway'}, ...(dineIn ? [{value: 'dine_in'}] : [])], value: 'takeaway'};
        const input = {value: '99'};
        const hint = {hidden: true, textContent: ''};
        const nodes = {serviceType: service, tableIdInput: input, tableOneTimeHint: hint};
        vm.runInNewContext(fn + '\npreselectQrTable();', {
            qrTable, menuT: text => text,
            CM: {selectedTable() { return {id: 99}; }},
            document: {getElementById(id) {return nodes[id];}},
        });
        assert.equal(service.value, expected ? 'dine_in' : 'takeaway');
        assert.equal(input.value, expected);
        assert.equal(hint.hidden, !expected);
    }
});

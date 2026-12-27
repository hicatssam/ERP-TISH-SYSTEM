/* node --test tests/js/menu-availability-check.test.cjs
 * What the buying button says while availability is checked, after a failure and when an item cannot be bought.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const vm = require('node:vm');
const menuPage = require('./_menu-page.cjs');
const read = path => readFileSync(resolve(__dirname, '../..', path), 'utf8');
const viewer = read('public/assets/js/customer-menu/tish-category-v5056.js');
const source = viewer.slice(viewer.indexOf(' const unavailableText='), viewer.indexOf(' function tvAvailabilityReasonV386'));

function button(over = {}) {
  const buy = { attrs: {}, setAttribute(k, v) { this.attrs[k] = v; } };
  const product = { id: 1, available: true, ...over.product };
  const context = {
    $: () => buy, id: String, tr: ar => ar, busy: false, locked: false, stockAt: 5, stockPromise: null, lastAttempt: 4,
    liveProducts: new Map([['1', over.live !== false]]), pAvailable: () => over.ok !== false,
    CM: { mealUnavailable: () => !!over.later, mealLabel: () => 'متاح من 12:00 ظهراً' }, ...over.state, product,
  };
  vm.runInNewContext(source + ';paintBuy(product);', context);
  return [buy.textContent, buy.disabled, buy.attrs['aria-busy']];
}

test('the first check is shown and nothing can be bought yet', () => {
  assert.deepEqual(button({ ok: false, state: { stockAt: 0, lastAttempt: 0 } }), ['جارٍ التحقق من التوفر…', true, 'true']);
  assert.deepEqual(button({ ok: false, state: { stockAt: 0, stockPromise: {} } }), ['جارٍ التحقق من التوفر…', true, 'true']);
});
test('a failed check offers another try', () => {
  assert.deepEqual(button({ ok: false, state: { stockAt: 0 } }), ['أعد المحاولة', false, 'false']);
});
test('orderable, later and sold-out items', () => {
  assert.deepEqual(button(), ['إضافة للسلة', false, 'false']);
  assert.deepEqual(button({ ok: false, later: true }), ['متاح من 12:00 ظهراً', true, 'false']);
  assert.deepEqual(button({ ok: false, live: false, later: true }), ['غير متوفر حالياً', true, 'false']);
});
test('pressing the button without a result checks again and never adds', () => {
  const press = viewer.slice(viewer.indexOf("$('tvBuy').onclick"), viewer.indexOf('window.TishCartFailureV386=null;busy=true'));
  assert.match(press, /if\(!stockAt\)\{\$\('tvRetry'\)\.onclick\(\);return;\}/);
});
test('notifications are offered only after an order from this device', () => {
  const push = menuPage('partials/visitor-push');
  assert.match(push, /if\(\(question\|\|!active&&Date\.now\(\)>until\)\s*&& ordered\s*&& Notification\.permission!=='denied'/);
  assert.match(push, /let ordered=false;[\s\S]{0,200}customer_menu_orders/);
});

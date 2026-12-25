/* node --test tests/js/menu-text-format.test.cjs
 * Item counts and prices read the same everywhere on the menu.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const vm = require('node:vm');
const menuPage = require('./_menu-page.cjs');
const read = path => readFileSync(resolve(__dirname, '../..', path), 'utf8');

function i18n(lang) {
  const window = { addEventListener() {} };
  const document = {
    documentElement: { lang }, readyState: 'loading', cookie: '',
    addEventListener() {}, querySelectorAll: () => [], querySelector: () => null,
  };
  vm.runInNewContext(read('public/assets/js/customer-menu/i18n.js'), { window, document, location: { href: 'https://menu.test/' }, URL, MutationObserver: class { observe() {} } });
  return window.CustomerMenuI18n;
}

test('Arabic counts follow the number', () => {
  const { itemCount } = i18n('ar');
  assert.deepEqual([1, 2, 6, 10, 11, 32, 99, 100, 103].map(itemCount),
    ['صنف واحد', 'صنفان', '6 أصناف', '10 أصناف', '11 صنفاً', '32 صنفاً', '99 صنفاً', '100 صنف', '103 أصناف']);
});
test('English counts and translated Arabic counts', () => {
  const { itemCount, t } = i18n('en');
  assert.deepEqual([1, 2, 32].map(itemCount), ['1 item', '2 items', '32 items']);
  assert.equal(t('32 صنفاً'), '32 items');
  assert.equal(t('11 قطعة'), '11 items');
});
test('prices drop only a zero fraction', () => {
  const engine = menuPage('partials/cart-engine');
  const money = vm.runInNewContext(`const currencySymbol='₪';(${engine.match(/function money\(value\) \{.*\}/)[0]})`);
  assert.deepEqual([8, 8.5, 12.25, 100, 0, '20.00'].map(money), ['8 ₪', '8.50 ₪', '12.25 ₪', '100 ₪', '0 ₪', '20 ₪']);
  const compact = read('public/assets/js/customer-menu/tish-compact-price-v15.js');
  const [, pattern] = compact.match(/original\.replace\(\/(.+)\/g,'\$1'\)/);
  assert.equal('8.00 ₪'.replace(new RegExp(pattern, 'g'), '$1'), '8 ₪');
  assert.equal('8.50 ₪'.replace(new RegExp(pattern, 'g'), '$1'), '8.50 ₪');
});

/* node --test tests/js/menu-cart-suggestions.test.cjs
 * The basket offers what the manager chose, and nothing the customer already has or must configure.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const vm = require('node:vm');
const source = readFileSync(resolve(__dirname, '../../public/assets/js/customer-menu/view-cart.js'), 'utf8');
const code = source.slice(source.indexOf('function renderSuggestions(rows)'), source.indexOf("document.addEventListener('click'"));

const item = (id, category, with_ = {}) => ({ id, category: String(category), name: `item-${id}`, price: 5, modifierGroups: [], ...with_ });
const menu = [item(1, 10), item(2, 20), item(3, 20), item(4, 30), item(5, 30, { blocked: 'sold out' }), item(6, 30, { requiresChoices: true }),
  item(7, 30, { modifierGroups: [{ required: true }] }), item(8, 40), item(9, 30)];
function offered(cart, suggest) {
  const list = {}, box = { querySelector: () => list };
  const CM = { PRODUCTS: menu, product: id => menu.find(p => String(p.id) === String(id)), blockedReason: p => p.blocked || '', esc: String, money: String, image: () => '' };
  vm.runInNewContext(`${code};renderSuggestions(rows)`, { CM, rows: cart.map(product_id => ({ product_id })), document: { getElementById: () => box },
    window: { TishMenuData: { cart: { suggest: { withheld: {}, ...suggest } } } } });
  return { hidden: box.hidden, ids: [...list.innerHTML.matchAll(/data-suggest="(\d+)"/g)].map(match => Number(match[1])) };
}
const sections = { 1: [20, 30], 4: [], 2: [30] };

test('sections take turns and items that cannot be added in one tap are left out', () => {
  assert.deepEqual(offered([1], { sections }), { hidden: false, ids: [2, 4, 3, 9] });
});
test('a section already in the basket is not offered again', () => {
  assert.deepEqual(offered([1, 4], { sections }).ids, [2, 3]);
  assert.deepEqual(offered([1, 4, 2], { sections }), { hidden: true, ids: [] });
});
test('tea alone and an empty basket offer nothing, and an item taken off a meal stays off', () => {
  assert.equal(offered([4], { sections }).hidden, true);
  assert.equal(offered([], { sections }).hidden, true);
  assert.deepEqual(offered([1], { sections, withheld: { 1: [2, 4] } }).ids, [3, 9]);
});

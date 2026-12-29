/* node --test tests/js/menu-basket-reason.test.cjs
 * When the basket's button is grey, the customer reads which item is the cause and what to do.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const vm = require('node:vm');
const read = file => readFileSync(resolve(__dirname, '../../public/assets/js/customer-menu', file), 'utf8');

/* The basket page's own script, with items named by their key and a reason (or '') for each. */
function basket(reasons, season = '') {
  const nodes = {}, rows = Object.keys(reasons).map(key => ({ key, product_id: key, name: key, price: 5, quantity: 1 }));
  const node = id => nodes[id] ??= { draws: 0, set innerHTML(html) { this.html = html; this.draws++; }, addEventListener(type, run) { this[type] = run; }, querySelector: () => ({}) };
  const window = { location: { href: '' }, TishMenuData: { cart: { productsUrl: '/products', checkoutUrl: '/checkout', suggest: { sections: {}, withheld: {} } } }, CustomerMenu: {
    cartRows: () => rows, cartTotal: () => 0, product: id => id, blockedReason: id => reasons[id],
    blockedRows: () => rows.filter(row => reasons[row.product_id]), esc: String, money: String,
  } };
  let second;
  vm.runInNewContext(read('view-cart.js'), { window, document: { getElementById: node, addEventListener() {}, querySelector: selector => selector === '.season' && season ? { classList: { contains: name => season.split(' ').includes(name) } } : null }, setInterval: run => { second = run; } });
  return { list: nodes.cartItems, button: nodes.checkoutStart, window, reasons, second: () => second() };
}

test('an item that cannot be ordered keeps the button grey and shows its reason', () => {
  const page = basket({ breakfast: '', rings: 'غير متاح الآن · متاح من 12:00 ظهراً' });
  assert.equal(page.button.disabled, true);
  assert.equal(page.list.html.split('غير متاح الآن · متاح من 12:00 ظهراً').length, 2);
  page.button.click();
  assert.equal(page.window.location.href, '');
});
test('a basket that can be ordered goes on to checkout', () => {
  const page = basket({ breakfast: '', drink: '' });
  assert.equal(page.button.disabled, false);
  page.button.click();
  assert.equal(page.window.location.href, '/checkout');
});
test('a time that starts while the page is open frees the button, without redrawing before that', () => {
  const page = basket({ rings: 'later' });
  page.second();
  assert.equal(page.list.draws, 1);
  page.reasons.rings = '';
  page.second();
  assert.deepEqual([page.list.draws, page.button.disabled, page.list.html.includes('later')], [2, false, false]);
});

const smart = read('tish-smart-cart-v5069.js');
const part = (from, to) => smart.slice(smart.indexOf(from), smart.indexOf(to));

/* The designed card replaces the plain one: it once dropped the reason. */
test('the designed card keeps the reason and is drawn again when it changes', () => {
  const make = (tag, cls, text) => ({ cls, text, kids: [], dataset: {}, append(...kids) { this.kids.push(...kids); }, setAttribute() {}, addEventListener() {} });
  const card = { kids: [], draws: 0, dataset: {}, querySelector: css => css === '.row-actions' ? null : css === '.tc69-head' ? card.kids[0] : make(),
    replaceChildren(...kids) { this.kids = kids; this.draws++; } };
  const all = node => [node, ...(node.kids || []).flatMap(all)];
  const context = { make, card, why: 'later', num: Number, money: String, tr: ar => ar, img() {}, kind: () => 'sides', ingredients: {}, opened: new Set() };
  context.CM = { product: () => ({ name: 'Rings' }), blockedReason: () => context.why };
  vm.runInNewContext(part('function decorate(card,x){', '// The button is grey') + ';this.draw=()=>decorate(card,{key:1,product_id:1,name:"Rings",price:7,quantity:1});', context);
  const shown = () => all(card).filter(node => node.cls === 'tc69-blocked').map(node => node.text).join();
  context.draw(); context.draw();
  assert.deepEqual([shown(), card.draws], ['later', 1]);
  context.why = '';
  context.draw();
  assert.deepEqual([shown(), card.draws], ['', 2]);
});
test('the line above the button names the items and says what to do', () => {
  const note = (names, english) => vm.runInNewContext(part('function blockedNote(names){', "const reason=make('p','tc69-reason')") + ';blockedNote(names)', { names, tr: (ar, en) => english ? en : ar });
  assert.equal(note([]), '');
  assert.equal(note(['حلقات بصل']), 'الصنف «حلقات بصل» غير متاح الآن. احذفه من السلة لتكمل الطلب.');
  assert.equal(note(['حلقات بصل', 'برجر']), 'غير متاح الآن: حلقات بصل، برجر. احذفها من السلة لتكمل الطلب.');
  assert.equal(note(['Rings'], true), '“Rings” is not available right now. Remove it from your basket to continue.');
  assert.match(smart, /dock\.append\(reason,checkout\)/);
});
test('the empty bag is dressed only between the dates of a season, with lights only when they are on', () => {
  const plain = basket({}).list.html;
  assert.ok(plain.includes('kraft-cart-bag.webp') && !plain.includes('/season/') && !plain.includes('season-string'));
  const lit = basket({}, 'season season--christmas season--lights').list.html;
  assert.ok(lit.includes('season/bag-christmas.webp') && lit.includes('season/gifts-christmas.webp') && lit.includes('season-string'));
  assert.ok(!lit.includes('kraft-cart-bag.webp'));
  const dark = basket({}, 'season season--new_year').list.html;
  assert.ok(dark.includes('season/bag-new_year.webp') && !dark.includes('season-string'));
});

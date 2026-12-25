/* node --test tests/js/menu-featured.test.cjs
 * Which items the "most ordered" section shows.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const menuPage = require('./_menu-page.cjs');
const page = menuPage('show');
const start = page.indexOf('    function pickFeatured(');
const pick = vm.runInNewContext(`const CM={mealUnavailable:p=>!!p.later};${page.slice(start, page.indexOf('\n    }\n', start) + 7)};pickFeatured`);
const item = (id, category, over = {}) => ({ id, category, available: true, ...over });
const ids = (...args) => pick(...args).map(p => p.id).join();

test('best sellers come first, two from a category at most', () => {
  const products = [item(1, 'drinks'), item(2, 'beef'), item(3, 'beef'), item(4, 'beef'), item(5, 'chicken')];
  assert.equal(ids(products, [4, 3, 2, 5], 4), '4,3,5,1');
});
test('sold-out items never show and closed meals come last', () => {
  const products = [item(1, 'beef', { later: true }), item(2, 'beef', { available: false }), item(3, 'drinks'), item(4, 'sides')];
  assert.equal(ids(products, [1, 2, 4], 4), '4,3,1');
});
test('the section stays full when only one category is left', () => {
  assert.equal(ids([1, 2, 3, 4].map(id => item(id, 'drinks')), [3], 4), '3,1,2,4');
});

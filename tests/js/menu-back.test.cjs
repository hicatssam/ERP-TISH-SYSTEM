/* node --test tests/js/menu-back.test.cjs
 * The back arrow on both product pages returns to where the visitor came from.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const vm = require('node:vm');
const views = resolve(__dirname, '../../resources/views/customer-menu');
const partial = readFileSync(resolve(views, 'partials/menu-back.blade.php'), 'utf8');
const source = partial.slice(partial.indexOf('<script>') + 8, partial.indexOf('</script>'));

function press(search, referrer = '') {
  const went = {};
  const back = { addEventListener: (_, run) => { back.run = run; } };
  const location = { href: 'https://menu.test/menu/B01/product/7' + search, origin: 'https://menu.test', assign: url => { went.url = url; } };
  vm.runInNewContext(source, {
    URL, location, history: { length: 3, back: () => { went.back = true; } },
    document: { referrer, querySelector: () => back },
  });
  back.run({ preventDefault() {}, stopImmediatePropagation() {} });
  return went.back ? 'history' : new URL(went.url).pathname;
}

test('the starting page is respected', () => {
  assert.equal(press('?menu_from=home'), '/menu/B01');
  assert.equal(press('?menu_from=products'), '/menu/B01/products');
  assert.equal(press(''), '/menu/B01/products');
});
test('browser history is used when it leads to the same page', () => {
  assert.equal(press('?menu_from=home', 'https://menu.test/menu/B01'), 'history');
  assert.equal(press('?menu_from=home', 'https://menu.test/menu/B01/product/9'), '/menu/B01');
});
test('both product pages use it', () => {
  for (const page of ['product.blade.php', 'category-viewer-v5056.blade.php']) {
    assert.match(readFileSync(resolve(views, page), 'utf8'), /partials\.menu-back'/, page);
  }
});

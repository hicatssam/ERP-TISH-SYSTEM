/* node --test tests/js/menu-search.test.cjs */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const vm = require('node:vm');

const window = {};
vm.runInNewContext(readFileSync(resolve(__dirname, '../../public/assets/js/customer-menu/menu-search.js'), 'utf8'), { window });
const { normalize, filter } = window.TishMenuSearch;
const item = (id, name, searchText, category_name, description = '') => ({ id, name, searchText, category_name, description });
const products = [
  item(1, 'تكساس برجر', 'Texas Burger تكساس برجر Beef Burgers برجر لحم', 'برجر لحم'),
  item(2, 'فرايز', 'Fries فرايز Appetizers المقبلات', 'المقبلات'),
  item(3, 'أصبع موزريلا', 'Mozzarella Sticks أصبع موزريلا', 'المقبلات'),
  item(4, 'سلطة كول سلو', 'Coleslaw Salad سلطة كول سلو', 'المقبلات'),
  item(5, 'كولا', 'Cola كولا Cold Drinks المشروبات الباردة', 'المشروبات الباردة'),
];
const ids = query => filter(products, query).map(p => p.id).join();

test('letters with several spellings and vowel marks are treated alike', () => {
  assert.equal(normalize('أُصْبُع'), normalize('اصبع'));
  assert.equal(normalize('سلطة'), normalize('سلطه'));
  assert.equal(normalize('على'), normalize('علي'));
  assert.equal(ids('اصبع'), '3');
  assert.equal(ids('سلطه'), '4');
  assert.equal(ids('المشروبات البارده'), '5');
});
test('every burger spelling finds the burgers', () => {
  for (const query of ['برجر', 'برغر', 'برقر', 'بركر', 'burger', 'BURGERS', 'البرغر']) assert.equal(ids(query), '1', query);
});
test('potato words find the fries', () => {
  for (const query of ['بطاطا', 'بطاطس', 'fries', 'فرايز']) assert.equal(ids(query), '2', query);
});
test('results do not disappear while a synonym is being typed', () => {
  assert.equal(ids('برغ'), '1');
  assert.equal(ids('بطا'), '2');
});
test('all words must match, and either language works', () => {
  assert.equal(ids('texas برغر'), '1');
  assert.equal(ids('cola'), '5');
  assert.equal(ids('كولا برغر'), '');
  assert.equal(ids('xyz'), '');
});
test('an empty search keeps the list and its order', () => {
  assert.equal(ids('   '), '1,2,3,4,5');
  assert.equal(ids(''), '1,2,3,4,5');
});

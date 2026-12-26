/* node --test tests/js/menu-state-labels.test.cjs
 * The wording and order of item states, taken from the page's own script.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const menuPage = require('./_menu-page.cjs');
const engine = menuPage('partials/cart-engine');
const source = engine.slice(engine.indexOf('    function mealState(p)'), engine.indexOf('    function mealMessage(p)'));

function api(mealEnglish, now, windows) {
  const context = { mealEnglish, mealNow: () => now, mealStatus: { windows } };
  vm.runInNewContext(source + ';this.api={stateLabel,blockedReason,sortByState,mealTime};', context);
  return context.api;
}
const lunch = { enabled: true, start: '12:00', starts_ms: 100, ends_ms: 200, next_start_day_ar: 'السبت', next_start_day_en: 'Saturday' };
const item = (over = {}) => ({ available: true, mealPeriod: 'lunch', ...over });

test('an item outside its time says when it can be ordered', () => {
  assert.equal(api(false, 50, { lunch }).stateLabel(item()), 'متاح من 12:00 ظهراً');
  assert.equal(api(true, 50, { lunch }).stateLabel(item()), 'Available from 12:00 PM');
  assert.equal(api(false, 250, { lunch }).stateLabel(item()), 'متاح السبت من 12:00 ظهراً');
  assert.equal(api(true, 250, { lunch }).stateLabel(item()), 'Available Saturday from 12:00 PM');
});
test('sold out and orderable items have their own wording', () => {
  assert.equal(api(false, 150, { lunch }).stateLabel(item({ available: false })), 'غير متوفر حالياً');
  assert.equal(api(true, 50, { lunch }).stateLabel(item({ available: false })), 'Currently unavailable');
  assert.equal(api(false, 150, { lunch }).stateLabel(item()), 'متوفر');
  assert.equal(api(false, 50, { lunch: { ...lunch, enabled: false } }).stateLabel(item()), 'غير متوفر حالياً');
});
test('the reason an item cannot be ordered is empty when it can', () => {
  const why = (now, product = item(), english = false, windows = { lunch }) => api(english, now, windows).blockedReason(product);
  assert.equal(why(150), '');
  assert.equal(why(50, item({ mealPeriod: null })), '');
  assert.equal(why(50), 'غير متاح الآن · متاح من 12:00 ظهراً');
  assert.equal(why(250, item(), true), 'Not available now · Available Saturday from 12:00 PM');
  for (const gone of [item({ available: false }), item({ liveVisible: false }), null]) assert.equal(why(150, gone), 'غير متوفر حالياً');
  assert.equal(why(50, item(), false, { lunch: { ...lunch, enabled: false } }), 'غير متوفر حالياً');
});
test('times of day read naturally', () => {
  const { mealTime } = api(false, 0, {});
  assert.deepEqual(['08:00', '12:30', '16:00', '20:05'].map(mealTime), ['8:00 صباحاً', '12:30 ظهراً', '4:00 عصراً', '8:05 مساءً']);
});
test('the open page keeps orderable, later and sold-out items in that order', () => {
  const rows = [item({ id: 1, available: false }), item({ id: 2 }), item({ id: 3, mealPeriod: null }), item({ id: 4 })];
  assert.equal(api(false, 50, { lunch }).sortByState(rows).map(r => r.id).join(), '3,2,4,1');
  assert.equal(api(false, 150, { lunch }).sortByState(rows).map(r => r.id).join(), '2,3,4,1');
});
test('"coming soon" is not used for a meal that has a time', () => {
  assert.doesNotMatch(engine, /Coming soon|قريبًا/);
});

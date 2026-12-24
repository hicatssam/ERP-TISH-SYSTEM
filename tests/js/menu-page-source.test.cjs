/* node --test tests/js/menu-page-source.test.cjs
 * A written-out "\n" outside scripts is shown as text and closes the page head early.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync, readdirSync } = require('node:fs');
const { resolve } = require('node:path');

test('no menu page contains stray escaped line breaks', () => {
  const views = resolve(__dirname, '../../resources/views/customer-menu');
  for (const file of readdirSync(views, { recursive: true }).filter(name => name.endsWith('.blade.php'))) {
    assert.doesNotMatch(readFileSync(resolve(views, file), 'utf8'), /^\s*\\n|>\\n/m, file);
  }
});

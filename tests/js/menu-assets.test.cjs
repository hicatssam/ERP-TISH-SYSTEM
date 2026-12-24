/* node --test tests/js/menu-assets.test.cjs
 * The merged stylesheets and the small icon font must match their sources.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const { existsSync, readdirSync, readFileSync } = require('node:fs');
const { join, resolve } = require('node:path');
const { spawnSync } = require('node:child_process');

const root = resolve(__dirname, '../..');
const read = file => readFileSync(join(root, file), 'utf8');
const bundles = JSON.parse(read('resources/css/customer-menu-bundles.json'));
const walk = dir => readdirSync(join(root, dir), { withFileTypes: true })
  .flatMap(e => e.isDirectory() ? walk(`${dir}/${e.name}`) : [`${dir}/${e.name}`]);

test('every merged stylesheet exists and its version matches its content', () => {
  for (const [name, bundle] of Object.entries(bundles)) {
    const css = read(`public/assets/css/customer-menu/bundle-${name}.min.css`);
    assert.equal(createHash('sha256').update(css).digest('hex').slice(0, 12), bundle.version, name);
  }
});

test('merged stylesheets are rebuilt after a source file changes',
  { skip: !existsSync(join(root, 'node_modules/esbuild')) && 'esbuild is not installed' }, () => {
    const result = spawnSync(process.execPath, ['scripts/build-menu-css.mjs', '--check'], { cwd: root, encoding: 'utf8' });
    assert.equal(result.status, 0, result.stderr + '\nRun: node scripts/build-menu-css.mjs');
  });

test('every stylesheet group used by a page is defined', () => {
  for (const file of walk('resources/views/customer-menu')) {
    for (const [, name] of read(file).matchAll(/partials\.css', \['bundle' => '([\w-]+)'\]/g)) {
      assert.ok(bundles[name], `${file}: ${name}`);
    }
  }
});

test('the icon font contains every icon the menu mentions', () => {
  const css = read('public/assets/css/customer-menu/tish-icons.css');
  const styles = new Set(['fa-solid', 'fa-regular', 'fa-brands', 'fa-display']);
  const files = [
    ...walk('resources/views/customer-menu'), ...walk('public/assets/js/customer-menu'),
    'app/Http/Controllers/Concerns/ResolvesCustomerMenuBranding.php',
  ];
  for (const file of files) {
    for (const [icon] of read(file).matchAll(/\bfa-[a-z0-9]+(?:-[a-z0-9]+)*/g)) {
      if (!styles.has(icon)) assert.ok(css.includes(`.${icon}::before`), `${file}: ${icon} — run scripts/build-menu-icons.mjs`);
    }
  }
});

test('menu pages load no fonts or icons from other sites', () => {
  assert.doesNotMatch(read('resources/views/customer-menu/partials/styles.blade.php'), /googleapis|gstatic|cdnjs/);
});

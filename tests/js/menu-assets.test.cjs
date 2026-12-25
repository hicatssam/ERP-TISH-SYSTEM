/* node --test tests/js/menu-assets.test.cjs
 * The merged stylesheets and the small icon font must match their sources.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const { existsSync, readdirSync, readFileSync } = require('node:fs');
const { join, resolve } = require('node:path');
const { spawnSync } = require('node:child_process');
const menuPage = require('./_menu-page.cjs');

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

test('every minified script matches its version and is rebuilt after a change', t => {
  const scripts = JSON.parse(read('resources/js/customer-menu-scripts.json'));
  for (const [name, version] of Object.entries(scripts)) {
    const code = read(`public/assets/js/customer-menu/min/${name}.js`);
    assert.equal(createHash('sha256').update(code).digest('hex').slice(0, 12), version, name);
  }
  if (!existsSync(join(root, 'node_modules/esbuild'))) return t.diagnostic('esbuild is not installed: sources not compared');
  const result = spawnSync(process.execPath, ['scripts/build-menu-js.mjs', '--check'], { cwd: root, encoding: 'utf8' });
  assert.equal(result.status, 0, result.stderr + '\nRun: node scripts/build-menu-js.mjs');
});

test('each page passes exactly the values its scripts read', () => {
  const scripts = JSON.parse(read('resources/js/customer-menu-scripts.json'));
  const include = /partials\.js', \['script' => '([\w-]+)'(?:, 'pageKey' => '(\w+)', 'pageData' => \[\n([\s\S]*?)\n\s*\]\]\))?/g;
  const used = new Set();
  for (const file of walk('resources/views/customer-menu')) {
    for (const [, name, key, values = ''] of read(file).matchAll(include)) {
      assert.ok(name in scripts, `${file}: ${name}`);
      used.add(name);
      const code = read(`public/assets/js/customer-menu/${name}.js`);
      const reads = [...code.matchAll(/window\.TishMenuData\.(\w+)\.(\w+)/g)].map(([, k, value]) => `${k}.${value}`);
      const passes = [...values.matchAll(/^\s{4}'(\w+)' =>/gm)].map(([, value]) => `${key}.${value}`);
      assert.deepEqual([...new Set(reads)].sort(), passes.sort(), `${file}: ${name}`);
    }
  }
  assert.deepEqual([...used].sort(), Object.keys(scripts).sort());
});

test('a menu page carries only the styles that the settings decide', () => {
  for (const file of walk('resources/views/customer-menu')) {
    if (file.endsWith('/invoice.blade.php')) continue; // Opened and printed on its own.
    if (/partials\/(round-categories|meal-push-optin)\./.test(file)) continue; // No page uses them.
    for (const [block, css] of read(file).matchAll(/<style\b[^>]*>([\s\S]*?)<\/style>/g)) {
      assert.match(css, /\{\{ /, `${file}: move fixed rules to public/assets/css/customer-menu`);
      assert.ok(block.length < 1500, `${file}: ${block.length} characters of inline styles`);
    }
  }
});

test('every page links the styles of its parts in the head, in the order of the parts', () => {
  const views = Object.fromEntries(walk('resources/views/customer-menu')
    .map(file => [file.replace(/^.*customer-menu\//, '').replace('.blade.php', ''), read(file).replace(/\{\{--[\s\S]*?--\}\}/g, '')]));
  const link = /@include\('customer-menu\.partials\.css', \['bundle' => '([\w-]+)'\]\)/g;
  const parts = source => [...source.matchAll(/@include\w*\((?:[^,'"]+,\s*)?'customer-menu\.([\w.-]+)'/g)]
    .map(([, name]) => name.replaceAll('.', '/')).filter(name => name !== 'category-viewer-v5056')
    .flatMap(name => [name, ...parts(views[name])]);
  for (const [name, source] of Object.entries(views)) {
    if (!source.includes('</head>') || name === 'invoice') continue;
    const [head, body] = source.split('</head>');
    assert.ok(![...body.matchAll(link)].length, `${name}: link stylesheets in the head`);
    const linked = [...head.matchAll(link)].map(([, bundle]) => bundle);
    const needed = [...new Set(parts(body))].flatMap(part => Object.keys(bundles).filter(bundle => bundles[bundle].view === part));
    assert.deepEqual(linked.filter(bundle => bundles[bundle].view), needed, name);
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
  assert.doesNotMatch(menuPage('partials/styles'), /googleapis|gstatic|cdnjs/);
});

test('no letter makes the browser download two font files of one family', () => {
  const css = read('public/assets/css/customer-menu/tish-fonts-v1.css');
  const owner = new Map();
  for (const [face] of css.matchAll(/@font-face ?\{[^}]*\}/g)) {
    const [, family] = face.match(/font-family: ?"([^"]+)"/);
    const [, file] = face.match(/fonts\/tish\/([\w-]+\.woff2)/);
    if (family === 'Tajawal') continue; // One file per weight, only one is fetched.
    assert.ok(existsSync(join(root, 'public/assets/fonts/tish', file)), file);
    for (const [, from, to] of face.match(/unicode-range: ?([^;}]+)/)[1].matchAll(/U\+([0-9A-F]+)(?:-([0-9A-F]+))?/g)) {
      for (let code = parseInt(from, 16); code <= parseInt(to || from, 16); code++) {
        const key = `${family} U+${code.toString(16)}`;
        assert.ok(!owner.has(key), `${key} is in ${owner.get(key)} and ${file}`);
        owner.set(key, file);
      }
    }
  }
  for (const letter of 'ابتثجحخدذرزسشصضطظعغفقكلمنهويىةءآأإؤئ٠١٢٣،؟') {
    assert.equal(owner.get(`TISH Noto U+${letter.codePointAt(0).toString(16)}`), 'NotoSansArabic-menu.woff2', letter);
  }
});

test('menu pages use the light artwork, and each copy exists', () => {
  const heavy = /tish-paper\/(?:paper|categories|meals)\/[\w-]+\.webp/g;
  const files = [
    ...walk('resources/views/customer-menu'),
    ...walk('public/assets/css/customer-menu'),
  ].filter(file => !/invoice/.test(file)); // Invoices are printed: they keep the full artwork.
  for (const file of files) {
    const source = read(file);
    for (const [image] of source.matchAll(heavy)) {
      const copy = image.replace(/^.*\//, 'public/assets/tish-paper/light-1/');
      assert.ok(!existsSync(join(root, copy)), `${file}: ${image} has a light copy`);
    }
    for (const [image] of source.matchAll(/tish-paper\/light-\d+\/[\w-]+\.webp/g)) {
      assert.ok(existsSync(join(root, 'public/assets', image)), `${file}: ${image}`);
    }
  }
});

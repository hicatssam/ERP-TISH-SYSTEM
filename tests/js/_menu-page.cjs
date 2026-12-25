/* The full source of a customer-menu page: its template with the styles and
 * scripts that live in their own files put back where the page loads them.
 * Tests read a page through this, so moving code between files hides nothing. */
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');

const root = resolve(__dirname, '../..');
const read = file => readFileSync(resolve(root, file), 'utf8');
const bundles = JSON.parse(read('resources/css/customer-menu-bundles.json'));

const styles = name => bundles[name].files.map(file => file.startsWith('view-')
  ? `<style>\n${read(`public/assets/css/customer-menu/${file}`)}</style>`
  : `<link rel="stylesheet" href="${file}">`).join('\n');
const script = name => `<script>\n${read(`public/assets/js/customer-menu/${name}.js`)}</script>`;

// The stylesheet of a part is linked by the pages that use it.
const own = view => Object.keys(bundles).filter(name => bundles[name].view === view).map(name => `${styles(name)}\n`).join('');

module.exports = page => (view => own(view) + read(`resources/views/customer-menu/${view}.blade.php`))(page.replace(/\.blade\.php$/, ''))
  .replace(/@include\('customer-menu\.partials\.css', \['bundle' => '([\w-]+)'\]\)/g, (_, name) => styles(name))
  .replace(/@include\('customer-menu\.partials\.js', \['script' => '(view-[\w-]+)'(?:\]\)|, 'pageKey' => '\w+', 'pageData' => \[\n([\s\S]*?)\n\s*\]\]\))/g,
    (_, name, values) => (values ? `${values}\n` : '') + script(name));

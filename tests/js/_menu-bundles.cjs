/* Replace each merged-stylesheet include with the files it contains, in order,
 * so tests can check which stylesheets a page loads and in what order. */
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const bundles = JSON.parse(readFileSync(resolve(__dirname, '../../resources/css/customer-menu-bundles.json'), 'utf8'));
module.exports = source => source.replace(
  /@include\('customer-menu\.partials\.css', \['bundle' => '([\w-]+)'\]\)/g,
  (_, name) => bundles[name].files.join('\n'));

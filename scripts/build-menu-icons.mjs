#!/usr/bin/env node
/**
 * Build the small icon font used by the customer menu: only the Font Awesome
 * icons that the menu's templates, scripts and controllers mention.
 *
 *   npm install --no-save subset-font @fortawesome/fontawesome-free@6.5.0
 *   node scripts/build-menu-icons.mjs [path-to-node_modules]
 *   node scripts/build-menu-css.mjs
 *
 * Run it again after using a new icon. tests/js/menu-assets.test.cjs fails
 * when a used icon is missing. The output is committed.
 */
import { createRequire } from 'node:module';
import { mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const modules = resolve(process.argv[2] || join(root, 'node_modules'));
const subsetFont = createRequire(join(modules, 'x.js'))('subset-font');
const fa = join(modules, '@fortawesome/fontawesome-free');

const walk = (dir) => readdirSync(dir, { withFileTypes: true }).flatMap((entry) =>
    entry.isDirectory() ? walk(join(dir, entry.name)) : [join(dir, entry.name)]);
const sources = [
    ...walk(join(root, 'resources/views/customer-menu')),
    ...walk(join(root, 'public/assets/js/customer-menu')),
    ...walk(join(root, 'app/Http/Controllers/CustomerOrdering')),
    join(root, 'app/Http/Controllers/Concerns/ResolvesCustomerMenuBranding.php'),
    join(root, 'app/Support/MenuIconLibrary.php'),
];
const names = new Set(sources.flatMap((file) => readFileSync(file, 'utf8').match(/\bfa-[a-z0-9-]+/g) || []));
const css = readFileSync(join(fa, 'css/all.css'), 'utf8');
const icons = [...names].sort().map((name) => {
    const match = css.match(new RegExp(`\\.${name}::before[^{]*\\{\\s*content: "\\\\([0-9a-f]+)"`));
    return match ? [name, match[1]] : null;
}).filter(Boolean);
const text = icons.map(([, hex]) => String.fromCodePoint(parseInt(hex, 16))).join('');

const out = join(root, 'public/assets/fonts/tish');
mkdirSync(out, { recursive: true });
for (const [source, target] of [['fa-solid-900', 'menu-icons-solid'], ['fa-regular-400', 'menu-icons-regular']]) {
    const font = await subsetFont(readFileSync(join(fa, `webfonts/${source}.woff2`)), text, { targetFormat: 'woff2' });
    writeFileSync(join(out, `${target}.woff2`), font);
    console.log(target, font.length, 'bytes');
}

writeFileSync(join(root, 'public/assets/css/customer-menu/tish-icons.css'), `/* Built by scripts/build-menu-icons.mjs — do not edit by hand.
 * Font Awesome Free 6.5 by @fontawesome - https://fontawesome.com
 * License - https://fontawesome.com/license/free (Icons: CC BY 4.0, Fonts: SIL OFL 1.1, Code: MIT License)
 */
@font-face{font-family:"Font Awesome 6 Free";font-style:normal;font-weight:400;font-display:block;src:url("../../fonts/tish/menu-icons-regular.woff2") format("woff2")}
@font-face{font-family:"Font Awesome 6 Free";font-style:normal;font-weight:900;font-display:block;src:url("../../fonts/tish/menu-icons-solid.woff2") format("woff2")}
.fa,.fa-regular,.fa-solid,.far,.fas{-moz-osx-font-smoothing:grayscale;-webkit-font-smoothing:antialiased;display:var(--fa-display,inline-block);font-style:normal;font-variant:normal;line-height:1;text-rendering:auto}
.fa-regular,.fa-solid,.far,.fas{font-family:"Font Awesome 6 Free"}
.fa,.fa-solid,.fas{font-weight:900}
.fa-regular,.far{font-weight:400}
${icons.map(([name, hex]) => `.${name}::before{content:"\\${hex}"}`).join('\n')}
`);
console.log(icons.length, 'icons');

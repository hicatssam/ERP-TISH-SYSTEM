#!/usr/bin/env node
/**
 * Merge and minify the customer-menu stylesheets.
 *
 *   node scripts/build-menu-css.mjs          write the merged files
 *   node scripts/build-menu-css.mjs --check  fail when they are out of date
 *
 * Edit the original files in public/assets/css/customer-menu, never the
 * bundle-*.min.css ones. The order inside each bundle is the page's cascade
 * order: keep it. "view" names the part of the page a bundle belongs to; every
 * page that uses the part links the bundle in its head. The merged files stay
 * in the same folder so that relative url(...) values keep working.
 */
import { createHash } from 'node:crypto';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { transformSync } from 'esbuild';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const cssDir = join(root, 'public/assets/css/customer-menu');
const manifestPath = join(root, 'resources/css/customer-menu-bundles.json');
const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
const check = process.argv.includes('--check');
let stale = 0;

for (const [name, bundle] of Object.entries(manifest)) {
    const parts = bundle.files.map((file) => transformSync(
        readFileSync(join(cssDir, file), 'utf8'),
        { loader: 'css', minify: true, target: 'esnext', charset: 'utf8', legalComments: 'none' },
    ).code.trim());
    const css = parts.join('\n') + '\n';
    const version = createHash('sha256').update(css).digest('hex').slice(0, 12);
    const output = join(cssDir, `bundle-${name}.min.css`);
    const current = existsSync(output) ? readFileSync(output, 'utf8') : null;

    if (current !== css || bundle.version !== version) {
        stale++;
        if (check) console.error(`out of date: ${name}`);
        else {
            writeFileSync(output, css);
            bundle.version = version;
            console.log(`${name}: ${bundle.files.length} files, ${css.length} bytes`);
        }
    }
}

if (check) process.exit(stale ? 1 : 0);
writeFileSync(manifestPath, JSON.stringify(manifest, null, 4) + '\n');

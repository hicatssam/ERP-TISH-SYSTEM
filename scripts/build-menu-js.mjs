#!/usr/bin/env node
/**
 * Minify the customer-menu scripts.
 *
 *   node scripts/build-menu-js.mjs          write the minified files
 *   node scripts/build-menu-js.mjs --check  fail when they are out of date
 *
 * Edit the original files in public/assets/js/customer-menu, never the ones in
 * its min folder. To add a script, put its name with an empty version in
 * resources/js/customer-menu-scripts.json and run this. The scripts are plain
 * page scripts, not modules: their top-level names are shared between files
 * and stay as they are. The output needs no newer browser than the sources do.
 */
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { transformSync } from 'esbuild';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const source = join(root, 'public/assets/js/customer-menu');
const manifestPath = join(root, 'resources/js/customer-menu-scripts.json');
const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
const check = process.argv.includes('--check');
let stale = 0;

mkdirSync(join(source, 'min'), { recursive: true });
for (const [name, version] of Object.entries(manifest)) {
    const code = transformSync(
        readFileSync(join(source, `${name}.js`), 'utf8'),
        { loader: 'js', minify: true, target: 'es2020', charset: 'utf8', legalComments: 'none' },
    ).code;
    const hash = createHash('sha256').update(code).digest('hex').slice(0, 12);
    const output = join(source, `min/${name}.js`);

    if (version !== hash || !existsSync(output) || readFileSync(output, 'utf8') !== code) {
        stale++;
        if (check) console.error(`out of date: ${name}`);
        else {
            writeFileSync(output, code);
            manifest[name] = hash;
            console.log(`${name}: ${code.length} bytes`);
        }
    }
}

if (check) process.exit(stale ? 1 : 0);
writeFileSync(manifestPath, JSON.stringify(manifest, null, 4) + '\n');

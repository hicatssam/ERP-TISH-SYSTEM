#!/usr/bin/env node
/**
 * Make light copies of the paper artwork for the customer menu.
 *
 *   npm install --no-save sharp
 *   node scripts/build-menu-art.mjs
 *
 * The originals in public/assets/tish-paper are only read. The copies are kept
 * by phones for years: after changing one, raise the number in the folder name
 * here and in the pages, never overwrite a published copy.
 */
import { mkdirSync, statSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const sharp = createRequire(import.meta.url)(process.env.SHARP || 'sharp');
const art = join(dirname(fileURLToPath(import.meta.url)), '../public/assets/tish-paper');
const output = join(art, 'light-1');

// Width in pixels (about 2-3 times the largest width shown on a phone), quality.
const files = {
    'paper/background.webp': [810, 65],
    'paper/product-disc.webp': [480, 65],
    'paper/favorite-disc.webp': [180, 70],
    'paper/category-ivory.webp': [511, 65],
    'paper/category-red.webp': [501, 65],
    'paper/price-ticket.webp': [360, 65],
    'paper/nav-active.webp': [264, 65],
    'paper/nav-charcoal.webp': [675, 65],
    'paper/availability-green.webp': [240, 65],
    'categories/all-ivory-v291279.webp': [180, 75],
    'categories/all-red-v291279.webp': [180, 75],
    'meals/breakfast-v287.webp': [200, 75],
    'meals/lunch-v287.webp': [200, 75],
    'brand/telephone-nav.webp': [54, 80],
    'brand/logo-disc-small.webp': [186, 80],
};

mkdirSync(output, { recursive: true });
let before = 0;
let after = 0;
for (const [file, [width, quality]] of Object.entries(files)) {
    const source = join(art, file);
    const target = join(output, file.split('/').pop());
    await sharp(source).resize({ width, withoutEnlargement: true })
        .webp({ quality, alphaQuality: 60, effort: 6 }).toFile(target);
    before += statSync(source).size;
    after += statSync(target).size;
    console.log(`${file}: ${statSync(source).size} -> ${statSync(target).size}`);
}
console.log(`total: ${before} -> ${after}`);

// The ivory paper is drawn over a black sheet, and its corner looked like a stain
// under names, prices and buttons. In this copy the sheet behind is light paper too.
const cleaned = join(art, 'light-2');
mkdirSync(cleaned, { recursive: true });
const ivory = join(art, 'paper/category-ivory.webp');
const { data, info } = await sharp(ivory).ensureAlpha().raw().toBuffer({ resolveWithObject: true });
for (let i = Math.round(info.height * 0.35) * info.width * 4; i < data.length; i += 4) {
    const light = data[i] * 0.3 + data[i + 1] * 0.59 + data[i + 2] * 0.11;
    const part = Math.min(1, Math.max(0, (190 - light) / 50));
    [226, 205, 178].forEach((tone, c) => { data[i + c] += (tone - 6 * part - data[i + c]) * part; });
}
await sharp(data, { raw: info }).webp({ quality: 65, alphaQuality: 60, effort: 6 }).toFile(join(cleaned, 'category-ivory.webp'));
console.log(`light-2/category-ivory.webp: ${statSync(join(cleaned, 'category-ivory.webp')).size}`);

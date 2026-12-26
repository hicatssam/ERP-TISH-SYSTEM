/* node --test tests/js/menu-page-width.test.cjs
 * What reaches to the screen's edges must reach out exactly as far as the page's gutter.
 * One pixel more and the whole page can be dragged sideways on a phone.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const css = file => readFileSync(resolve(__dirname, '../../public/assets/css/customer-menu', file), 'utf8');
const number = (text, pattern) => Number(text.match(pattern)[1]);

test('home: the top picture reaches out as far as the gutter, on phones and on wider screens', () => {
  const polish = css('tish-menu-responsive-polish-v1.css'), phone = polish.indexOf('.shell{width:calc(100% - ');
  const reach = /\.reference-masthead\{\s*margin-inline:-(\d+)px;padding-inline:\1px/;
  assert.equal(2 * number(polish.slice(0, phone), reach), number(css('tish-paper-v2.css'), /\nbody\.tish-paper \.shell\{width:min\(100% - (\d+)px/));
  assert.equal(2 * number(polish.slice(phone), reach), number(polish.slice(phone), /\.shell\{width:calc\(100% - (\d+)px/));
});
test('basket: the dots of the header start at the edge, on narrow phones too', () => {
  const page = css('view-cart-page.css'), narrow = page.indexOf('.cart-reference-header{width:calc(100% - ');
  const dots = /\.cart-reference-header::before\{\s*(?:content:"";position:absolute;)?left:-(\d+)px/;
  assert.equal(2 * number(page, dots), number(page, /\.cart-reference-header\{[^}]*?width:min\(calc\(100% - (\d+)px/));
  assert.equal(2 * number(page.slice(narrow), dots), number(page.slice(narrow), /width:calc\(100% - (\d+)px/));
});

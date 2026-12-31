const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const pos = path.resolve(__dirname, '../../resources/views/restaurant/pos');
const read = file => fs.readFileSync(path.join(pos, file), 'utf8');
const DRAW = 'job.picture ??= draw(job)';
const script = read('partials/invoice-share.blade.php').match(/<script>([\s\S]*)<\/script>/)[1];

const COMPUTER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/143.0.0.0 Safari/537.36';
const ANDROID = 'Mozilla/5.0 (Linux; Android 14; SM-X200) Chrome/143.0.0.0 Safari/537.36';
const invoice = id => `https://pos.test/restaurant/pos/orders/${id}/invoice-print`;
const settled = () => new Promise(resolve => setImmediate(() => setImmediate(resolve)));

/** The real sharing window on a made-up page; only the drawing of the picture is replaced. */
function page({agent = COMPUTER, numbers = {}, popups = true, clipboard = true, storage = new Map(), slow = {}} = {}) {
    assert.ok(script.includes(DRAW), 'The place where the picture is drawn was not found');
    const opened = [], copied = [], frames = [], saved = [], elements = new Map();
    const element = (id = '') => ({
        id, value: '', textContent: '', hidden: false, disabled: false, handlers: {}, children: [],
        addEventListener(type, handler) { (this.handlers[type] ??= []).push(handler); },
        fire(type, event = {}) { (this.handlers[type] ?? []).forEach(handler => handler({preventDefault() {}, ...event})); },
        focus() { document.activeElement = this; },
        blur() { if (document.activeElement === this) document.activeElement = null; },
        append(...children) { this.children.push(...children); },
        replaceChildren(...children) { this.children = children; this.textContent = children.map(child => child?.textContent ?? child).join(''); },
        remove() {},
        click() { if (this.download) saved.push(this.download); },
        querySelectorAll: () => ['tishShareCopy', 'tishShareWhatsapp'].map(name => document.getElementById(name)),
    });
    const document = {
        ...element(), activeElement: null, body: element('body'),
        getElementById(id) { if (!elements.has(id)) elements.set(id, element(id)); return elements.get(id); },
        createElement(tag) {
            const made = element(tag);
            if (tag === 'iframe') frames.push(made);
            return made;
        },
    };
    const $ = id => document.getElementById(id);
    $('tishSharePlace').value = 'web';
    $('tishInvoiceShare').hidden = true;
    const memory = map => ({getItem: key => map.get(key) ?? null, setItem: (key, value) => map.set(key, value), removeItem: key => map.delete(key)});
    const window = {open: (address, name) => { opened.push(address); return popups ? {name} : null; }};
    const navigator = {userAgent: agent, platform: '', maxTouchPoints: 0};
    if (clipboard) {
        window.ClipboardItem = class { constructor(data) { this.data = data; } };
        navigator.clipboard = {write: async ([item]) => { copied.push(await item.data['image/png']); }};
    }
    vm.runInNewContext(script.replace(DRAW, 'job.picture ??= drawForTest(job, read)'), {
        window, document, navigator, URL: Object.assign(URL, {createObjectURL: () => 'blob:picture', revokeObjectURL() {}}),
        ClipboardItem: window.ClipboardItem, location: new URL('https://pos.test/restaurant/pos'),
        sessionStorage: memory(new Map()), localStorage: memory(storage), console: {warn() {}},
        // Nothing here waits for the clock.
        setTimeout: () => 0, clearTimeout() {},
        drawForTest: async (job, readInvoice) => {
            const id = job.url.match(/orders\/(\d+)/)[1];
            await slow[id];
            readInvoice(job, {dataset: {number: 'TSH-' + id, customer: 'زبون', phone: numbers[id] ?? ''}});
            return 'picture of ' + id;
        },
    });
    return {
        opened, copied, frames, saved, storage, $,
        note: () => $('tishShareNote').textContent,
        share(id) {
            const button = {dataset: {invoiceShare: invoice(id)}};
            document.fire('click', {target: {closest: () => button}, stopPropagation() {}});
        },
        type(value) { $('tishSharePhone').value = value; $('tishSharePhone').fire('input'); },
        printed: id => window.tishOfferInvoicePicture(invoice(id)),
        focused: () => document.activeElement?.id,
    };
}

test('an invoice with the customer number goes straight to the chat with its picture copied', async () => {
    const it = page({numbers: {7: '0599123456'}});
    it.share(7);
    await settled();
    assert.deepEqual(it.copied, ['picture of 7']);
    // Not wa.me: on a computer that stops at a page asking where to continue.
    assert.deepEqual(it.opened, ['https://web.whatsapp.com/send/?phone=970599123456']);
    assert.match(it.note(), /Ctrl\+V/);
});

test('without a number the card waits for it, and its last digit opens the chat', async () => {
    const it = page();
    it.share(7);
    await settled();
    assert.deepEqual(it.opened, []);
    assert.equal(it.focused(), 'tishSharePhone');
    it.type('059912345');
    await settled();
    assert.deepEqual(it.opened, []);
    it.type('0599123456');
    await settled();
    assert.deepEqual(it.opened, ['https://web.whatsapp.com/send/?phone=970599123456']);
    assert.equal(it.copied.at(-1), 'picture of 7');
    assert.notEqual(it.focused(), 'tishSharePhone');
});

test('a number written while the picture is still being drawn is used, not the one on the invoice', async () => {
    let ready;
    const it = page({numbers: {7: '0599000000'}, slow: {7: new Promise(resolve => { ready = resolve; })}});
    it.share(7);
    it.type('٠٥٦٩١٢٣٤٥٦');
    await settled();
    assert.deepEqual(it.opened, []);
    ready();
    await settled();
    assert.deepEqual(it.opened, ['https://web.whatsapp.com/send/?phone=970569123456']);
});

test('numbers that name their country open on the last digit too, and others with Enter', async () => {
    for (const [written, number] of [['972599123456', '972599123456'], ['+970 599 123 456', '970599123456'], ['00970599123456', '970599123456']]) {
        const it = page();
        it.share(7);
        await settled();
        it.type(written);
        await settled();
        assert.deepEqual(it.opened, ['https://web.whatsapp.com/send/?phone=' + number], written);
    }
    const it = page();
    it.share(7);
    await settled();
    it.type('962791234567');
    await settled();
    assert.deepEqual(it.opened, []);
    it.$('tishSharePhone').fire('keydown', {key: 'Enter'});
    await settled();
    assert.deepEqual(it.opened, ['https://web.whatsapp.com/send/?phone=962791234567']);
});

test('the WhatsApp app opens on the chat when the computer was told to use it, and stays chosen', async () => {
    const it = page({numbers: {7: '0599123456'}});
    it.$('tishSharePlace').value = 'app';
    it.$('tishSharePlace').fire('change');
    it.share(7);
    await settled();
    assert.deepEqual(it.opened, []);
    assert.deepEqual(it.frames.map(frame => frame.src), ['whatsapp://send/?phone=970599123456']);

    const later = page({numbers: {8: '0599123456'}, storage: it.storage});
    later.share(8);
    await settled();
    assert.deepEqual(later.frames.map(frame => frame.src), ['whatsapp://send/?phone=970599123456']);
});

test('a phone or tablet opens its own WhatsApp and is not asked where', async () => {
    const it = page({agent: ANDROID, numbers: {7: '0599123456'}, storage: new Map([['tish-whatsapp-place', 'app']])});
    assert.equal(it.$('tishSharePlaceField').hidden, true);
    it.share(7);
    await settled();
    assert.deepEqual(it.opened, ['https://wa.me/970599123456']);
    assert.deepEqual(it.frames, []);
    assert.equal(page().$('tishSharePlaceField').hidden, false);
});

test('an invoice that lost the card while its picture was drawn never reaches the next chat', async () => {
    let first;
    const it = page({numbers: {7: '0599000007', 8: '0599000008'}, slow: {7: new Promise(resolve => { first = resolve; })}});
    it.share(7);
    it.share(8);
    await settled();
    first();
    await settled();
    assert.deepEqual(it.copied, ['picture of 8']);
    assert.deepEqual(it.opened, ['https://web.whatsapp.com/send/?phone=970599000008']);
    assert.equal(it.$('tishSharePhone').value, '0599000008');
    assert.equal(it.$('tishShareWhatsapp').disabled, false);

    const closed = page({numbers: {7: '0599000007'}, slow: {7: Promise.resolve()}});
    closed.share(7);
    closed.$('tishShareClose').fire('click');
    await settled();
    assert.deepEqual([closed.opened, closed.copied, closed.saved], [[], [], []]);
});

test('printing only offers the card; it never opens a chat by itself', async () => {
    const it = page({numbers: {7: '0599123456'}});
    it.printed(7);
    await settled();
    assert.equal(it.$('tishInvoiceShare').hidden, false);
    assert.deepEqual([it.opened, it.copied], [[], []]);
    it.$('tishShareWhatsapp').fire('click');
    await settled();
    assert.deepEqual(it.opened, ['https://web.whatsapp.com/send/?phone=970599123456']);
});

test('a blocked window leaves a link to the same chat, and one saved picture when copying is not allowed', async () => {
    const it = page({popups: false, clipboard: false});
    it.share(7);
    await settled();
    it.type('0599123456');
    await settled();
    assert.deepEqual(it.saved, ['invoice-TSH-7.png']);
    const link = it.$('tishShareNote').children[0].children.at(-1);
    assert.equal(link.href, 'https://web.whatsapp.com/send/?phone=970599123456');
    assert.match(it.note() + it.$('tishShareNote').children[0].children[0], /التنزيلات/);
});

test('the button is called "share the invoice" wherever an invoice is listed', () => {
    const orders = read('partials/recent-orders.blade.php');
    assert.match(read('index.blade.php'), /data-invoice-share="[^>]*>\$\{icon\('share'\)\}مشاركة الفاتورة<\/button>/);
    assert.match(orders, /data-invoice-share=[\s\S]{0,220}>مشاركة الفاتورة<\/button>/);
    assert.match(orders, /share: 'مشاركة الفاتورة'/);
});

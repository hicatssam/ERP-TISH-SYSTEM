const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const read = version => fs.readFileSync(path.join(__dirname, `../../public/assets/js/customer-menu/tish-invoice-image-${version}.js`), 'utf8');

for (const version of ['v2', 'v3']) {
const source = read(version);

function setup(render, shareAvailable = true, receipt = {number:'INV/25'}) {
    const calls = [];
    const window = { addEventListener() {} };
    const context = {
        window,
        URL: { createObjectURL: () => 'blob:invoice', revokeObjectURL() {} },
        navigator: shareAvailable ? {
            canShare: () => true,
            share: () => { calls.push('share'); return Promise.resolve(); },
        } : {},
        File: class { constructor(parts, name) { this.name = name; } },
        console: {error() {}}, setTimeout, clearTimeout,
    };
    vm.runInNewContext(source, context);
    function element(name) {
        return {
            hidden: true, disabled: false, innerHTML: 'save', textContent: '',
            style: {removeProperty() {}}, handlers: {},
            addEventListener(event, fn) { this.handlers[event] = fn; },
            click() { calls.push(name); return this.handlers.click?.(); },
        };
    }
    const controls = Object.fromEntries(['prepare', 'download', 'open', 'share', 'feedback'].map(n => [n, element(n)]));
    window.TishPaperInvoiceImage.bindSaveControls(controls, receipt, {}, true, render);
    return {controls, calls};
}

test(`${version}: invoice keeps download and open links available after rendering, shares only on direct click`, async () => {
    const {controls, calls} = setup(async () => ({size: 1024}));
    await controls.prepare.click();
    assert.equal(controls.download.href, 'blob:invoice');
    assert.equal(controls.download.download, 'Tish-Invoice-INV_25.png');
    assert.equal(controls.open.href, 'blob:invoice');
    assert.equal(controls.download.hidden, false);
    assert.equal(controls.open.hidden, false);
    assert.equal(controls.share.hidden, false);
    assert.equal(controls.prepare.disabled, false);
    assert.deepEqual(calls, ['prepare', 'download']);
    controls.share.click();
    assert.deepEqual(calls, ['prepare', 'download', 'share', 'share']);
});

test(`${version}: desktop and unsupported share browsers keep download and open links`, async () => {
    const {controls} = setup(async () => ({size: 1024}), false);
    await controls.prepare.click();
    assert.equal(controls.download.hidden, false);
    assert.equal(controls.open.hidden, false);
    assert.equal(controls.share.hidden, true);
});

test(`${version}: rendering errors allow a fresh attempt`, async () => {
    let attempts = 0;
    const {controls} = setup(async () => {
        if (++attempts === 1) throw new Error('encode failed');
        return {size: 1024};
    });
    await controls.prepare.click();
    assert.equal(controls.prepare.disabled, false);
    assert.equal(controls.download.hidden, true);
    assert.match(controls.feedback.textContent, /Retry/);
    await controls.prepare.click();
    assert.equal(controls.download.hidden, false);
});

if (version === 'v3') test('v3: a live receipt is read again on every save', async () => {
    let status = 'pending';
    const drawn = [];
    const {controls} = setup(async data => { drawn.push(data.status); return {size: 1024}; }, true,
        async () => ({number: 'INV/26', status}));
    await controls.prepare.click();
    status = 'paid';
    await controls.prepare.click();
    assert.deepEqual(drawn, ['pending', 'paid']);
    assert.equal(controls.download.download, 'Tish-Invoice-INV_26.png');
});
}

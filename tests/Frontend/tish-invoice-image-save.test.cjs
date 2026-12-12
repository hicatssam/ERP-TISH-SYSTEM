const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = fs.readFileSync(path.join(__dirname, '../../public/assets/js/customer-menu/tish-invoice-image-v2.js'), 'utf8');

function setup(render, shareAvailable = true) {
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
    window.TishPaperInvoiceImage.bindSaveControls(controls, {number:'INV/25'}, {}, true, render);
    return {controls, calls};
}

test('invoice keeps download and open links available after rendering, shares only on direct click', async () => {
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

test('desktop and unsupported share browsers keep download and open links', async () => {
    const {controls} = setup(async () => ({size: 1024}), false);
    await controls.prepare.click();
    assert.equal(controls.download.hidden, false);
    assert.equal(controls.open.hidden, false);
    assert.equal(controls.share.hidden, true);
});

test('rendering errors allow a fresh attempt', async () => {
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

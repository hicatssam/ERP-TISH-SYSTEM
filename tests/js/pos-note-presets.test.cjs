const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const page = fs.readFileSync(path.join(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8');
const cut = (from, to) => page.slice(page.indexOf(from), page.indexOf(to, page.indexOf(from)));

test('a ready kitchen note is added once, removed on the second tap, and typed text stays', () => {
    const {toggleNotePart: toggle} = vm.runInNewContext(`${cut('function noteParts', 'async function clearOrder')}; ({toggleNotePart})`);
    assert.equal(toggle('', 'حار'), 'حار');
    assert.equal(toggle('قليل الملح', 'حار'), 'قليل الملح، حار');
    assert.equal(toggle('قليل الملح، حار، بدون بصل', 'حار'), 'قليل الملح، بدون بصل');
    assert.equal(toggle(null, 'حار'), 'حار');
    assert.equal(toggle('ا'.repeat(500), 'حار').length, 500);
});

function finder(answers) {
    let calls = 0;
    const window = {setTimeout: run => setImmediate(run), clearTimeout() {}, location: {origin: 'https://pos.test'}};
    const context = {
        window, document: {querySelector: () => null}, URL, AbortController, setImmediate, locationId: 1,
        saleStatusUrlPattern: '/s/__TOKEN__',
        fetch: async () => {
            const answer = answers[Math.min(calls++, answers.length - 1)];
            if (answer === 'offline') throw new Error('offline');
            return {ok: true, json: async () => answer};
        },
    };
    const find = vm.runInNewContext(`${cut('async function tishFindSavedSale', '// The server must positively').split('\n}\n')[0]}\n}; tishFindSavedSale`, context);
    return {find, calls: () => calls};
}
const none = {ok: true, order_id: null};
const saved = {ok: true, order_id: 7};

test('a lost answer is looked up until it is certain', async () => {
    assert.equal((await finder(['offline', saved]).find('t')).order_id, 7);
    const late = finder([none, saved]);
    assert.equal((await late.find('t')).order_id, 7);
    const missing = finder([none, none]);
    assert.equal((await missing.find('t')).order_id, null);
    assert.equal(missing.calls(), 2);
    assert.equal(await finder(['offline']).find('t'), null);
});

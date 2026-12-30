const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const view = fs.readFileSync(path.resolve(__dirname, '../../resources/views/restaurant/pos/partials/live-alerts.blade.php'), 'utf8').replaceAll('\r\n', '\n');
const start = view.indexOf('        const qrAlarm = (() => {');
const source = view.slice(start, view.indexOf('\n        })();\n', start) + 14)
    .replace('const qrAlarm', 'globalThis.qrAlarm').replace('@json(auth()->id())', '7');

function screen(saved = []) {
    const store = new Map([['tish-qr-alarm-v291:1:7', JSON.stringify(saved)]]);
    const loops = new Set();
    let tones = 0;
    const param = () => ({setValueAtTime() {}, cancelScheduledValues() {}, exponentialRampToValueAtTime() {}});
    class Audio {
        constructor() { this.state = 'suspended'; this.currentTime = 0; }
        addEventListener() {}
        async resume() { this.state = 'running'; }
        createGain() { return {gain: param(), connect() {}, disconnect() {}}; }
        createOscillator() { tones++; return {frequency: {}, connect() {}, disconnect() {}, start() {}, stop() {}}; }
    }
    const element = () => ({style: {setProperty() {}}, setAttribute() {}, addEventListener() {}, contains: () => false});
    const context = vm.createContext({
        branch: 1, console,
        window: {AudioContext: Audio, addEventListener() {}},
        document: {createElement: element, querySelector: () => null, addEventListener() {}},
        qrButton: {insertAdjacentElement() {}},
        localStorage: {getItem: () => null, setItem() {}},
        sessionStorage: {getItem: key => store.get(key) ?? null, setItem: (key, value) => store.set(key, value)},
        setInterval: run => { loops.add(run); return run; },
        clearInterval: run => loops.delete(run),
    });
    vm.runInContext(source, context);
    return {alarm: context.qrAlarm, loops, tones: () => tones, saved: () => JSON.parse(store.get('tish-qr-alarm-v291:1:7'))};
}
const settled = () => new Promise(resolve => setImmediate(resolve));

test('the QR alarm rings until its orders are handled, on this screen or another', async () => {
    const {alarm, loops, tones, saved} = screen();
    await settled();
    assert.equal(loops.size, 0);

    alarm.arrive([{id: 11, status: 'draft'}, {id: 12, status: 'draft'}], 10);
    assert.equal(loops.size, 1);
    assert.ok(tones() > 0);

    alarm.settle(alarm.ringing(), [11, 12]);
    assert.equal(loops.size, 1);
    alarm.settle(alarm.ringing(), [12]);
    assert.deepEqual(saved(), ['12']);
    assert.equal(loops.size, 1);
    alarm.settle(alarm.ringing(), []);
    assert.equal(loops.size, 0);
    assert.deepEqual(saved(), []);
});

test('an order that arrives while the answer is on its way keeps ringing', async () => {
    const {alarm, loops} = screen(['11']);
    await settled();
    const asked = alarm.ringing();
    alarm.arrive([{id: 13, status: 'draft'}], 12);
    alarm.settle(asked, []);
    assert.deepEqual([...alarm.ringing()], ['13']);
    assert.equal(loops.size, 1);
});

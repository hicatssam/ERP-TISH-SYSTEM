const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const code = fs.readFileSync(path.join(__dirname, '../../public/assets/js/restaurant/pos-pulse.js'), 'utf8');
const settle = () => new Promise(resolve => setImmediate(resolve));

function harness(answer) {
    let clock = 0, id = 0;
    const timers = new Map(), calls = [];
    const window = {
        location: {origin: 'https://pos.test'}, Response, performance: {now: () => clock},
        setTimeout: (run, delay) => { timers.set(++id, {run, at: clock + delay}); return id; },
        clearTimeout: timer => timers.delete(timer),
        fetch: async url => { calls.push({url: new URL(url, 'https://pos.test'), at: clock}); return answer(calls.length, ms => { clock += ms; }); },
    };
    const parts = {alerts: '/a', ready: '/r', catalog: '/c'};
    const document = {currentScript: {dataset: {endpoint: '/pulse', parts: JSON.stringify(parts)}}};
    vm.runInNewContext(code, {window, document, URL, AbortController, console});
    return {
        pulse: window.tishPulse, calls, timers,
        async advance(ms) {
            const end = clock + ms;
            for (;;) {
                const due = [...timers].filter(([, timer]) => timer.at <= end).sort((a, b) => a[1].at - b[1].at)[0];
                if (!due) break;
                timers.delete(due[0]);
                clock = Math.max(clock, due[1].at);
                due[1].run();
                await settle(); await settle();
            }
            clock = Math.max(clock, end);
        },
    };
}
const ok = parts => ({ok: true, status: 200, json: async () => ({parts})});

test('reads asked for together travel in one request and get their own answers', async () => {
    const h = harness(() => ok({
        alerts: {status: 200, body: {ok: true}}, ready: {status: 403, body: null}, catalog: {status: 304, etag: '"x"', body: null},
    }));
    const reads = Promise.all([
        h.pulse.fetch('/a?after_id=5'), h.pulse.fetch('/r'), h.pulse.fetch('/c?live_sync=1', {headers: {'If-None-Match': '"x"'}}),
    ]);
    await h.advance(300);
    const [alerts, ready, catalog] = await reads;
    assert.equal(h.calls.length, 1);
    assert.equal(h.calls[0].url.searchParams.get('parts[alerts]'), 'after_id=5');
    assert.equal(h.calls[0].url.searchParams.get('etags[catalog]'), '"x"');
    assert.deepEqual(await alerts.json(), {ok: true});
    assert.equal(ready.status, 403);
    assert.equal(catalog.status, 304);
    assert.equal(catalog.headers.get('ETag'), '"x"');
});

test('the pause grows while the server is slow or failing, and returns to normal', async () => {
    const h = harness((call, spend) => {
        if (call === 2) spend(3000);
        if (call === 3) throw new Error('offline');
        return ok({alerts: {status: 200, body: {}}});
    });
    const read = async () => { const answer = h.pulse.fetch('/a').catch(error => error); await h.advance(25000); return answer; };
    await read(); await read();
    assert.match(String(await read()), /offline/);
    h.pulse.fetch('/a').catch(() => {});
    const third = h.calls[2].at;
    await h.advance(25000);
    assert.ok(h.calls[3].at - third >= 16000);
    const soon = h.calls[3].at;
    h.pulse.fetch('/a');
    await h.advance(300);
    assert.ok(h.calls[4].at - soon >= 4000);
});

test('a signed-out answer reaches every reader and other addresses are untouched', async () => {
    const h = harness(() => ({ok: false, status: 401}));
    const reads = Promise.all([h.pulse.fetch('/a'), h.pulse.fetch('/r')]);
    await h.advance(300);
    assert.deepEqual((await reads).map(answer => answer.status), [401, 401]);
    await h.pulse.fetch('/other');
    assert.equal(h.calls[1].url.pathname, '/other');
});

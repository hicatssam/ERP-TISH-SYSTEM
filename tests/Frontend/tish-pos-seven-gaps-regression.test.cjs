const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const view = fs.readFileSync(
  path.join(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8'
);

// Exercise the same pure helpers used by the real POS JavaScript, not mock
// copies of their implementation.
function loadHelpers(logs = []) {
  const start = view.indexOf('function validatePosCheckoutConfirmation(');
  const end = view.indexOf('async function submitOrder(action)', start);
  assert.ok(start >= 0 && end > start, 'POS helper functions must be present');
  const snippet = view.slice(start, end);
  const context = {console: {warn: (...args) => logs.push(args)}};
  vm.createContext(context);
  vm.runInContext(snippet, context);
  return context;
}

test('POS-NET-01: successful checkout requires positive persisted order identity', () => {
  const {validatePosCheckoutConfirmation: validate} = loadHelpers();
  assert.doesNotThrow(() => validate({ok:true}, {ok:true,order_id:12}));
  for (const result of [null, {}, {ok:true}, {ok:false,order_id:12},
                        {ok:true,order_id:0}, {ok:true,order_id:'unknown'}]) {
    assert.throws(() => validate({ok:true},result), /لم يصل تأكيد حفظ الطلب/);
  }
});

test('POS-NET-02: 422 validation response is handled by existing error UI, not as ambiguous success', () => {
  const {validatePosCheckoutConfirmation: validate} = loadHelpers();
  assert.doesNotThrow(() => validate({ok:false}, {errors:{items:['Quantity invalid']}}));
});

test('POS-NET-03: failed request keeps the retry key; only confirmed success removes it', () => {
  const submit = view.slice(view.indexOf('async function submitOrder(action)'),
                            view.indexOf('    // -----------------------------\n    // Product listeners', view.indexOf('async function submitOrder(action)')));
  assert.match(submit,/validatePosCheckoutConfirmation\(response, data\)/);
  const verifiedAt = submit.indexOf('validatePosCheckoutConfirmation(response, data)');
  // The pre-submit availability check may discard an unsubmitted token.
  // A submitted checkout must retain its token until the server confirms.
  const rotateAt = submit.lastIndexOf('sessionStorage.removeItem(posAttemptKey)');
  assert.ok(verifiedAt >= 0 && rotateAt > verifiedAt);
  assert.match(submit,/catch \(error\) \{[\s\S]*?افحص الطلبات قبل إعادة المحاولة/);
  assert.match(view,/attempt\.fingerprint !== fingerprint/);
});


// Exercise the current production iframe printing function.
function loadPrintHarness(options = {}) {
    const start = view.indexOf('function openPosPrint(');
    const end = view.indexOf(
        'async function submitOrder(action)', start
    );

    assert.ok(start >= 0 && end > start);

    const elements = [];
    const listeners = new Map();
    const timers = new Map();
    let timerId = 0;

    function element(tag) {
        return {
            tagName: tag,
            style: {},
            children: [],
            contentWindow: {},
            events: {},
            removed: false,

            setAttribute() {},

            addEventListener(name, callback) {
                this.events[name] = callback;
            },

            append(...children) {
                this.children.push(...children);
            },

            remove() {
                this.removed = true;
            }
        };
    }

    const document = {
        createElement: element,

        getElementById(id) {
            return elements.find(
                e => e.id === id && !e.removed
            ) || null;
        },

        body: {
            appendChild(e) {
                if (options.failAppend &&
                    e.tagName === 'iframe') {
                    throw new Error('DOM append failed');
                }

                elements.push(e);
            }
        }
    };

    const window = {
        location: {
            href: 'https://pos.test/restaurant/pos',
            origin: 'https://pos.test'
        },

        addEventListener(name, callback) {
            listeners.set(name, callback);
        },

        removeEventListener(name, callback) {
            if (listeners.get(name) === callback) {
                listeners.delete(name);
            }
        }
    };

    const context = {
        URL,
        window,
        document,
        console,

        setTimeout(callback, delay) {
            const id = ++timerId;
            timers.set(id, {callback, delay});
            return id;
        },

        clearTimeout(id) {
            timers.delete(id);
        }
    };

    vm.createContext(context);
    vm.runInContext(view.slice(start, end), context);

    function runTimer(delay) {
        const entry = [...timers.entries()].find(
            ([id, timer]) => timer.delay === delay
        );

        assert.ok(entry, `Expected timer ${delay}`);

        timers.delete(entry[0]);
        entry[1].callback();
    }

    return {
        open: context.openPosPrint,
        elements,
        listeners,
        timers,
        document,
        runTimer
    };
}

test('POS-PRINT-01: invalid or unavailable print target preserves saved sale', () => {
    const h = loadPrintHarness();

    assert.equal(h.open(null), false);
    assert.equal(h.open('https://external.test/receipt'), false);
    assert.equal(h.open('http://['), false);
    assert.equal(h.elements.length, 0);
    assert.equal(h.listeners.size, 0);
    assert.equal(h.timers.size, 0);

    assert.match(view,
        /تم حفظ الطلب، لكن تعذرت معاينة الطباعة/);
});

test('POS-PRINT-05: a receipt waiting for its turn prints after the current one', () => {
    const h = loadPrintHarness();
    assert.equal(h.open('/receipts/1'), true);
    h.open.waiting = ['/receipts/2'];
    const first = h.document.getElementById('rbInlinePrint');
    h.listeners.get('message')({origin: 'https://pos.test', source: first.contentWindow, data: {type: 'tish-pos-print-finished'}});
    h.runTimer(1800);
    const second = h.document.getElementById('rbInlinePrint');
    assert.notEqual(second, first);
    assert.equal(new URL(second.src).pathname, '/receipts/2');
    assert.equal(h.open.waiting.length, 0);
});

test('POS-PRINT-02: valid receipt opens once and validates completion messages', () => {
    const h = loadPrintHarness();
    let completed = 0;

    assert.equal(
        h.open('/receipts/123?preview=1',
            () => completed++),
        true
    );

    const frame = h.document.getElementById(
        'rbInlinePrint'
    );

    assert.ok(frame);

    const url = new URL(frame.src);

    assert.equal(url.origin, 'https://pos.test');
    assert.equal(url.pathname, '/receipts/123');
    assert.equal(url.searchParams.has('preview'), false);
    assert.equal(url.searchParams.get('tish_direct'), '1');

    assert.equal(h.open('/receipts/456'), false);

    const receive = h.listeners.get('message');
    const event = {
        origin: 'https://pos.test',
        source: frame.contentWindow,
        data: {type: 'tish-pos-print-finished'}
    };

    receive({...event, origin: 'https://external.test'});
    receive({...event, source: {}});
    receive({...event, data: {type: 'unknown'}});

    assert.equal(completed, 0);
    assert.equal(h.listeners.has('message'), true);

    receive(event);
    receive(event);

    assert.equal(h.listeners.has('message'), false);

    h.runTimer(1800);
    assert.equal(completed, 1);

    h.runTimer(15000);
    assert.equal(frame.removed, true);
});

test('POS-PRINT-03: initialization failure cleans resources without reversing sale', () => {
    const h = loadPrintHarness({failAppend: true});

    let completed = 0;

    assert.equal(
        h.open('/receipts/123', () => completed++),
        false
    );

    assert.equal(completed, 0);
    assert.equal(h.listeners.size, 0);
    assert.equal(h.timers.size, 0);

    const submit = view.slice(
        view.indexOf('async function submitOrder(action)')
    );

    const savedAt = submit.indexOf(
        'rbCheckoutSucceeded = true'
    );

    const printAt = submit.indexOf(
        'previewOpened = openPosPrint(printUrl, nextOrder)'
    );

    assert.ok(savedAt >= 0 && printAt > savedAt);

    assert.match(submit,
        /catch \(printError\)/);

    assert.match(submit,
        /if \(!previewOpened\) nextOrder\(\)/);
});

test('POS-PRINT-04: printer timeout permits continuation without creating another sale', () => {
    const h = loadPrintHarness();

    let completed = 0;

    assert.equal(
        h.open('/receipts/123', () => completed++),
        true
    );

    h.runTimer(30000);

    const notice = h.elements.find(
        e => e.tagName === 'div'
    );

    assert.ok(notice);

    assert.match(
        notice.children[0].textContent,
        /دون تسجيل بيع جديد/
    );

    const button = notice.children[1];

    button.events.click();
    button.events.click();

    h.runTimer(1800);

    assert.equal(completed, 1);
    assert.equal(notice.removed, true);

    h.runTimer(15000);
    assert.equal(
        h.document.getElementById('rbInlinePrint'),
        null
    );
});

test('POS-RESPONSIVE-01: POS defines tablet and phone breakpoints', () => {
  assert.match(view,/@media\s*\(max-width:\s*820px\)/);
  assert.match(view,/@media\s*\(max-width:\s*560px\)/);
  assert.match(view,/id="rbBillPaymentBtn"/);
  assert.match(view,/id="rbCheckoutContinueBtn"/);
});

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
function loadHelpers(logs = [], globals = {}) {
  const start = view.indexOf('function validatePosCheckoutConfirmation(');
  const end = view.indexOf('async function submitOrder(action)', start);
  assert.ok(start >= 0 && end > start, 'POS helper functions must be present');
  const snippet = view.slice(start, end);
  const context = {console: {warn: (...args) => logs.push(args)}, ...globals};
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

function printEnvironment() {
  const nodes = [];
  const listeners = new Map();
  const document = {
    getElementById: id => nodes.find(n => n.id === id && !n.removed),
    createElement: tag => ({tag, contentWindow:{}, style:{}, children:[], setAttribute(){}, append(...items){this.children.push(...items);}, remove(){this.removed=true;}, focus(){}}),
    body: {appendChild(node){nodes.push(node);}}
  };
  return {nodes, document, URL, listeners, window:{location:{href:'https://pos.example/restaurant/pos',origin:'https://pos.example'}, addEventListener(type, fn){listeners.set(type, fn);}, removeEventListener(type){listeners.delete(type);}}};
}
test('POS-PRINT-01: absent or foreign receipt URL fails safely', () => {
  const env = printEnvironment();
  const {openPosPrint: open} = loadHelpers([], env);
  assert.equal(open(null), false);
  assert.equal(open('https://external.example/receipt'), false);
  assert.equal(env.nodes.length, 0);
  assert.match(view,/تم حفظ الطلب، لكن تعذرت معاينة الطباعة/);
});
test('POS-PRINT-02: receipt opens inside page and closes before next order', () => {
  const env = printEnvironment();
  const {openPosPrint: open} = loadHelpers([], env);
  let closed = false;
  assert.equal(open('/receipts/123', () => {closed=true;}), true);
  const overlay = env.nodes[0];
  assert.equal(overlay.children[1].tag, 'iframe');
  assert.equal(overlay.children[1].src, 'https://pos.example/receipts/123');
  assert.equal(open('/receipts/124'), false);
  overlay.children[0].onclick();
  assert.equal(overlay.removed, true);
  assert.equal(closed, true);
});
test('POS-PRINT-03: preview failure does not invalidate a committed sale', () => {
  const env = printEnvironment();
  const logs = [];
  env.document.body.appendChild = () => {throw new Error('Preview blocked');};
  const {openPosPrint: open} = loadHelpers(logs, env);
  assert.equal(open('/receipts/123'), false);
  assert.equal(logs.length, 1);
  assert.match(view,/rbCheckoutSucceeded = true/);
});

test('POS-RESPONSIVE-01: POS defines tablet and phone breakpoints', () => {
  assert.match(view,/@media\s*\(max-width:\s*820px\)/);
  assert.match(view,/@media\s*\(max-width:\s*560px\)/);
  assert.match(view,/id="rbBillPaymentBtn"/);
  assert.match(view,/id="rbCheckoutContinueBtn"/);
});

test('POS auto-return accepts completion only from the current same-origin print frame', () => {
  const env = printEnvironment();
  const {openPosPrint: open} = loadHelpers([], env);
  let closed = 0;
  assert.equal(open('/receipts/123', () => closed++), true);
  const frame = env.nodes[0].children[1];
  const listener = env.listeners.get('message');
  const data = {type:'tish-pos-print-finished'};
  listener({origin:'https://other.example',source:frame.contentWindow,data});
  listener({origin:'https://pos.example',source:{},data});
  assert.equal(closed, 0);
  listener({origin:'https://pos.example',source:frame.contentWindow,data});
  assert.equal(closed, 1);
  listener({origin:'https://pos.example',source:frame.contentWindow,data});
  assert.equal(closed, 1);
});

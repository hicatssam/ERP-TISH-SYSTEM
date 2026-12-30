const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const view = fs.readFileSync(path.resolve(__dirname, '../../resources/views/restaurant/pos/index.blade.php'), 'utf8').replaceAll('\r\n', '\n');
const start = view.indexOf('    function tishCustomerSearch({');
const source = view.slice(start, view.indexOf('\n    }\n', start) + 7);

class Box {
    constructor() { this.children = []; this.handlers = {}; this.value = ''; this.textContent = ''; }
    addEventListener(name, run) { (this.handlers[name] ||= []).push(run); }
    dispatchEvent(event) { (this.handlers[event.type] || []).forEach(run => run(event)); }
    appendChild(child) { this.children.push(...(child.fragment ? child.children : [child])); }
    replaceChildren() { this.children = []; }
    focus() {}
}

test('typing in the customer search never changes the customer; only a pick does', () => {
    const select = Object.assign(new Box(), {options: [
        {value: '', textContent: 'عميل نقدي'},
        {value: '1', textContent: ' أحمد علي — 0599123456 '},
        {value: '2', textContent: 'سارة — 0567000111'},
    ]});
    const query = new Box(), results = new Box(), count = new Box();
    const context = vm.createContext({
        select, query, results, count,
        Event: class { constructor(type) { this.type = type; } },
        document: {createElement: () => new Box(), createDocumentFragment: () => Object.assign(new Box(), {fragment: true})},
    });
    vm.runInContext(source + '\ntishCustomerSearch({select, query, results, count});', context);
    const type = value => {
        query.value = value;
        query.dispatchEvent({type: 'input'});
        return results.children.map(button => button.textContent);
    };

    assert.deepEqual(type('احمد'), ['أحمد علي — 0599123456']);
    assert.deepEqual(type('٠٥٦٧'), ['سارة — 0567000111']);
    assert.deepEqual(type('لا أحد'), []);
    type('');
    assert.equal(select.value, '');

    type('احمد');
    results.children[0].dispatchEvent({type: 'click'});
    assert.equal(select.value, '1');
});

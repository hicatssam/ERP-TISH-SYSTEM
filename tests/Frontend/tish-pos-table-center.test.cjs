const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const read = file => fs.readFileSync(path.resolve(__dirname, '../..', file), 'utf8');
const center = read('public/assets/js/tish-table-center-v4032.js');
const picker = read('resources/views/restaurant/pos/partials/table-picker.blade.php');
const partial = read('resources/views/restaurant/pos/partials/table-center-v4032.blade.php');
function section(source, start, end) {
    const a = source.indexOf(start);
    const b = source.indexOf(end, a);
    assert.ok(a >= 0 && b > a, start);
    return source.slice(a, b);
}

test('the hall exposes group selection even when the old toolbar shortcut is hidden', () => {
    new vm.Script(center);
    new vm.Script(section(picker, '(function(){', '</script>'));
    assert.match(partial, /data-merge-tables/);
    assert.match(partial, /data-transfer-order-picker/);
    let mode;
    const context = {
        document: {querySelector: () => null},
        window: {}, groupConfig: {}, trigger: {hidden: true}, select: {},
        mergeBusy: false, mergeBlocked: false, releasing: false,
        dialog: {open: false, querySelector: () => ({})},
        openPicker(toolbar) { assert.equal(toolbar, true); context.dialog.open = true; },
        setMode(value) { mode = value; },
    };
    vm.runInNewContext(section(picker, 'window.tishOpenTableMerge=', 'function openPicker('), context);
    assert.equal(context.window.tishOpenTableMerge(), true);
    assert.equal(mode, 'merge');
});

test('grouping keeps the first chosen table as primary and rejects stale or occupied tables', async () => {
    const options = ['1','2','5'].map(value => ({value, dataset: {}, textContent: value}));
    const requests = [];
    const context = {
        URL, location: {origin: 'https://pos.test'}, groupConfig: {dataset: {url: '/groups', location: '4'}},
        mergeIds: new Set(['5','1','2']), fresh: false, mergeBlocked: false, mergeBusy: false,
        guests: {value: '9'}, options: () => options, groupNotice: {scrollIntoView() {}},
        groupAccount: {}, managementConfig: {dataset: {canAccount: '1'}},
        name: o => o.value, sync() {}, render() {}, window: {dispatchEvent() {}},
        CustomEvent: class {},
        async fetch(url, init) {
            requests.push(JSON.parse(init.body));
            return {ok: true, json: async () => ({ok: true, group_id: 2, name: 'group', account_url: '/groups/2'})};
        },
    };
    vm.runInNewContext(section(picker, 'async function createDiningGroup()', "confirm.addEventListener('click'"), context);
    await context.createDiningGroup();
    context.fresh = true;
    options[1].dataset.occupied = '1';
    await context.createDiningGroup();
    assert.equal(requests.length, 0);
    options[1].dataset.occupied = '0';
    await context.createDiningGroup();
    assert.equal(requests.length, 1);
    assert.deepEqual(requests[0].table_ids, [5,1,2]);
    assert.equal(requests[0].guest_count, 9);
    assert.equal(context.chosen, '5');
    assert.equal(context.mergeBlocked, false);
    assert.ok(options.every(o => o.dataset.groupId === '2'));
});

test('transfer lists only allowed orders and rechecks the session after the choice', async () => {
    const opened = [];
    let pick;
    const context = {
        busy: false, stale: false, tables: [], selected: null, detailSnapshot: null,
        transferPicker: {addEventListener(_, fn) { pick = fn; }},
        window: {tishPosNotice() {}, async tishPosAskChoice({choices}) {
            assert.equal(choices.length, 1);
            assert.match(choices[0], /A02/);
            return 0;
        }},
        say() {}, money: String, renderGrid() {}, renderDetail(id) { opened.push(id); },
    };
    vm.runInNewContext(section(center, 'function currentSession(', 'function isReview(')
        + section(center, 'transferPicker?.addEventListener(', 'function transferForm('), context);
    await pick();
    const table = {id: 3, session_id: 7, occupied: true, orders: [
        {id: 1, number: 'A01', transfer_url: null},
        {id: 2, number: 'A02', transfer_url: '/move/2'},
    ]};
    context.tables = [table];
    await pick();
    assert.equal(context.selected, 3);
    context.window.tishPosAskChoice = async () => {
        context.tables = [{...table, session_id: 8}];
        return 0;
    };
    await pick();
    assert.deepEqual(opened, [2]);
});

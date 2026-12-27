/* The offers a phone receives: what the service worker shows and opens. */
const test = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const vm = require('node:vm');

const origin = 'https://menu.example';

async function push(message) {
    const handlers = {};
    const shown = [];
    const self = {
        location: {origin},
        registration: {showNotification: async (title, options) => shown.push({title, ...options})},
        clients: {}, skipWaiting() {},
        addEventListener: (name, handler) => { (handlers[name] ||= []).push(handler); },
    };
    vm.runInNewContext(readFileSync(join(__dirname, '../../public/sw.js'), 'utf8'),
        {self, URL, caches: {}, fetch() {}, Response, Request, Headers, console, setTimeout, Promise});
    let done;
    handlers.push[0]({data: {json: () => message}, waitUntil: promise => { done = promise; }});
    await done;
    return shown[0];
}

const token = 'a'.repeat(40);

test('an offer opens its counted address, the item or the menu', async () => {
    for (const url of [`/menu/offer/${token}`, '/menu/B01/product/12', '/menu/B01']) {
        assert.equal((await push({type: 'offer', title: 'x', url})).data.url, origin + url);
    }
});

test('an offer never leads anywhere else', async () => {
    for (const url of ['https://evil.example/menu/B01', '/admin', '/menu/B01/orders', '//evil.example/menu/B01']) {
        assert.equal((await push({type: 'offer', title: 'x', url})).data.url, origin + '/menu/', url);
    }
    assert.equal((await push({title: 'x', url: '/menu/B01/product/12'})).data.url, origin + '/menu/');
});

test('only the restaurant\'s own picture is shown, and only on an offer', async () => {
    assert.equal((await push({type: 'offer', url: '/menu/B01', image: '/storage/menu-banners/offers/a.jpg'})).image, origin + '/storage/menu-banners/offers/a.jpg');
    assert.equal((await push({type: 'offer', url: '/menu/B01', image: 'https://evil.example/a.jpg'})).image, undefined);
    assert.equal((await push({type: 'meal_reminder', url: '/menu/B01', image: '/a.jpg'})).image, undefined);
});

test('a reminder still opens the menu and an order its tracking page', async () => {
    assert.equal((await push({type: 'meal_reminder', url: '/menu/B01'})).data.url, origin + '/menu/B01');
    assert.equal((await push({url: '/menu/track/abc'})).data.url, origin + '/menu/track/abc');
});

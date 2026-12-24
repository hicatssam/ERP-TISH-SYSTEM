/*
 * One background request for the whole cashier screen.
 *
 * The screen's pollers keep their own logic and call tishPulse.fetch() instead
 * of fetch(). Reads asked for close together travel in one request. When the
 * server is slow or unreachable the pause between requests grows by itself.
 */
(function (window) {
    'use strict';

    const script = document.currentScript;
    const endpoint = script?.dataset.endpoint;
    if (!endpoint) return;

    const NORMAL = 4000;
    const SLOWEST = 20000;
    const GATHER = 250;
    const TIMEOUT = 12000;
    const SLOW_ANSWER = 1500;

    let paths = {};
    try { paths = JSON.parse(script.dataset.parts || '{}'); } catch (_) { return; }

    let waiting = new Map();
    let timer = null;
    let running = false;
    let lastSent = -Infinity;
    let pause = NORMAL;

    const now = () => window.performance.now();

    function schedule() {
        if (timer || running || !waiting.size) return;
        timer = window.setTimeout(send, Math.max(GATHER, lastSent + pause - now()));
    }

    function answerOf(status, body, etag) {
        const empty = status === 204 || status === 304;
        return new window.Response(empty ? null : JSON.stringify(body ?? null), {
            status,
            headers: etag ? {ETag: etag, 'Content-Type': 'application/json'} : {'Content-Type': 'application/json'},
        });
    }

    async function send() {
        timer = null;
        const batch = waiting;
        waiting = new Map();
        running = true;
        lastSent = now();

        const url = new URL(endpoint, window.location.origin);
        for (const [name, read] of batch) {
            url.searchParams.set(`parts[${name}]`, read.query);
            if (read.etag) url.searchParams.set(`etags[${name}]`, read.etag);
        }
        const abort = new AbortController();
        const timeout = window.setTimeout(() => abort.abort(), TIMEOUT);

        try {
            const response = await window.fetch(url, {
                headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin',
                cache: 'no-store',
                signal: abort.signal,
            });
            // Signed out, no permission or a server error: every reader handles it as its own.
            const data = response.ok ? await response.json() : null;
            const slow = !response.ok || now() - lastSent > SLOW_ANSWER;
            pause = slow ? Math.min(SLOWEST, pause * 2) : NORMAL;
            for (const [name, read] of batch) {
                const part = data ? data.parts?.[name] : {status: response.status, body: null};
                if (part) read.settle.forEach(({resolve}) => resolve(answerOf(part.status, part.body, part.etag)));
                else read.settle.forEach(({reject}) => reject(new Error('Missing pulse part ' + name)));
            }
        } catch (error) {
            pause = Math.min(SLOWEST, pause * 2);
            for (const read of batch.values()) read.settle.forEach(({reject}) => reject(error));
        } finally {
            window.clearTimeout(timeout);
            running = false;
            schedule();
        }
    }

    window.tishPulse = {
        fetch(target, options = {}) {
            const url = new URL(target, window.location.origin);
            const name = Object.keys(paths).find(key => paths[key] === url.pathname);
            if (!name || url.origin !== window.location.origin || (options.method || 'GET') !== 'GET') {
                return window.fetch(target, options);
            }
            return new Promise((resolve, reject) => {
                const read = waiting.get(name) || {settle: []};
                read.query = url.searchParams.toString();
                read.etag = options.headers?.['If-None-Match'] || '';
                read.settle.push({resolve, reject});
                waiting.set(name, read);
                schedule();
            });
        },
        /** Used after a sale: the next reads do not wait for the usual pause. */
        soon() {
            if (pause !== NORMAL) return;
            lastSent = -Infinity;
            if (timer) { window.clearTimeout(timer); timer = null; }
            schedule();
        },
    };
})(window);

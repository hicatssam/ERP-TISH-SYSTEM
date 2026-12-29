/* The round button of the assistant: a press opens the talk, a drag moves it out of the way. */
(() => {
    'use strict';

    const button = document.getElementById('assistantFloat');
    const template = document.getElementById('assistantFloatWindow');
    if (!button || !template) return;
    // Pages shown inside another page have the button of the outer one.
    if (window.top !== window) { button.remove(); return; }

    const PLACE = 'erp-assistant-place';
    let place = { side: 'left', bottom: 20 };
    let panel = null;
    let chat = null;
    let loading = null;

    const highest = () => Math.max(14, window.innerHeight - button.offsetHeight - 80);
    // The menu of the panel stands at one edge of a wide screen; the button stays beside it.
    function menuWidth(side) {
        const menu = document.getElementById('sidebar')?.getBoundingClientRect();
        if (!menu || window.innerWidth <= 1024 || !menu.width) return 0;
        const right = menu.right >= window.innerWidth - 4 && menu.left < window.innerWidth;
        const left = menu.left <= 4 && menu.right > 0;
        return (side === 'right' ? right : left) ? menu.width : 0;
    }
    function put() {
        const phone = window.innerWidth <= 650;
        const gap = `${menuWidth(place.side) + (phone ? 14 : 20)}px`;
        button.style.left = place.side === 'left' ? gap : 'auto';
        button.style.right = place.side === 'left' ? 'auto' : gap;
        button.style.top = '';
        button.style.bottom = `${Math.min(highest(), Math.max(14, place.bottom))}px`;
        if (panel) {
            panel.style.left = phone ? '' : button.style.left;
            panel.style.right = phone ? '' : button.style.right;
        }
    }
    try {
        const saved = JSON.parse(localStorage.getItem(PLACE));
        if (saved && ['left', 'right'].includes(saved.side) && Number.isFinite(saved.bottom)) place = saved;
    } catch (_) { /* It stays in its usual place. */ }
    put();
    window.addEventListener('resize', put);

    let drag = null;
    let moved = false;
    button.addEventListener('pointerdown', event => {
        if (event.button !== 0) return;
        const box = button.getBoundingClientRect();
        drag = { x: event.clientX, y: event.clientY, left: box.left, top: box.top };
        moved = false;
        button.setPointerCapture(event.pointerId);
    });
    button.addEventListener('pointermove', event => {
        if (!drag) return;
        const x = event.clientX - drag.x;
        const y = event.clientY - drag.y;
        if (!moved && Math.hypot(x, y) < 8) return;
        moved = true;
        button.classList.add('is-dragged');
        Object.assign(button.style, { left: `${drag.left + x}px`, right: 'auto', top: `${drag.top + y}px`, bottom: 'auto' });
    });
    const drop = () => {
        if (!drag) return;
        drag = null;
        button.classList.remove('is-dragged');
        if (!moved) return;
        const box = button.getBoundingClientRect();
        place = {
            side: box.left + box.width / 2 < window.innerWidth / 2 ? 'left' : 'right',
            bottom: Math.min(highest(), Math.max(14, Math.round(window.innerHeight - box.bottom))),
        };
        put();
        try { localStorage.setItem(PLACE, JSON.stringify(place)); } catch (_) { /* Until the next page. */ }
    };
    button.addEventListener('pointerup', drop);
    button.addEventListener('pointercancel', drop);

    function load() {
        const style = new Promise(resolve => {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = button.dataset.css;
            link.onload = link.onerror = resolve;
            document.head.append(link);
        });
        const script = new Promise((resolve, reject) => {
            const tag = document.createElement('script');
            tag.src = button.dataset.chat;
            tag.onload = resolve;
            tag.onerror = () => { tag.remove(); reject(new Error('assistant')); };
            document.head.append(tag);
        });
        return Promise.all([style, script]);
    }

    async function open() {
        try {
            await (loading ??= load());
        } catch (_) {
            // The full page asks for the same things again and tells what is wrong.
            loading = null;
            window.location.href = template.content.querySelector('a').href;
            return;
        }
        if (!panel) {
            panel = template.content.firstElementChild.cloneNode(true);
            document.body.append(panel);
            panel.querySelector('[data-assistant-close]').addEventListener('click', close);
            panel.querySelector('[data-assistant-new]').addEventListener('click', () => chat.restart());
            panel.addEventListener('keydown', event => { if (event.key === 'Escape') { event.stopPropagation(); close(); } });
            chat = window.ErpAssistant.mount(panel, { user: button.dataset.user, ask: button.dataset.ask });
            fetch(button.dataset.start, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(response => response.ok ? response.json() : { suggestions: [] })
                .then(data => chat.suggest(data.suggestions || []))
                .catch(() => { /* Questions can still be written. */ });
        }
        put();
        panel.hidden = false;
        button.hidden = true;
        button.setAttribute('aria-expanded', 'true');
        chat.focus();
    }

    function close() {
        panel.hidden = true;
        button.hidden = false;
        button.setAttribute('aria-expanded', 'false');
        button.focus({ preventScroll: true });
    }

    button.addEventListener('click', event => {
        // The end of a drag is not a press; the keyboard has no drag before it.
        if (moved && event.detail !== 0) { moved = false; return; }
        moved = false;
        open();
    });
})();

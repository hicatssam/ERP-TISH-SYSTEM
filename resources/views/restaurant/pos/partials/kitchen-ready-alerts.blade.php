@can('orders.view')
<style>
#tishKitchenReadyV1 {
    position:fixed;
    bottom:16px;
    left:16px;
    width:min(340px,calc(100vw - 32px));
    z-index:2147482000;
    direction:rtl;
    font-family:inherit;
}
#tishKitchenReadyV1 [hidden] {
    display:none!important;
}
#tishKitchenReadyV1 .krn-panel {
    background:#fff;
    border:1px solid #bbdfc6;
    border-radius:12px;
    box-shadow:0 8px 28px #0002;
    overflow:hidden;
}
#tishKitchenReadyV1 .krn-head {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
    padding:12px;
    background:#166534;
    color:#fff;
}
#tishKitchenReadyV1 button {
    cursor:pointer;
    font:inherit;
}
#tishKitchenReadyV1 .krn-head button {
    border:1px solid #ffffff80;
    background:transparent;
    color:#fff;
    border-radius:6px;
    padding:4px 9px;
}
#tishKitchenReadyV1 .krn-list {
    display:grid;
    gap:8px;
    padding:10px;
    max-height:min(55vh,460px);
    overflow:auto;
}
#tishKitchenReadyV1 .krn-card {
    display:grid;
    gap:7px;
    padding:12px;
    background:#f0fdf4;
    color:#14532d;
    border:1px solid #bbdfc6;
    border-radius:8px;
}
#tishKitchenReadyV1 .krn-card a {
    display:block;
    background:#166534;
    color:#fff;
    text-decoration:none;
    text-align:center;
    border-radius:6px;
    padding:8px;
}
#tishKitchenReadyV1 .krn-status {
    padding:6px 12px;
    color:#64748b;
    font-size:11px;
}
</style>

<div id="tishKitchenReadyV1" hidden>
    <section class="krn-panel">
        <header class="krn-head">
            <strong data-krn-title>
                الطلبات الجاهزة
            </strong>
            <button type="button" data-krn-sound>
                تفعيل الصوت
            </button>
            <button type="button" data-krn-toggle
                    aria-expanded="true">
                −
            </button>
        </header>
        <div class="krn-list"
             data-krn-list
             aria-live="polite"></div>
        <div class="krn-status"
             data-krn-status></div>
    </section>
</div>

<script>
// TISH-KITCHEN-READY-UI-V1
(function () {
    'use strict';

    function init() {
        const root = document.getElementById(
            'tishKitchenReadyV1'
        );

        if (!root || root.dataset.initialized) return;
        root.dataset.initialized = '1';

        document.body.appendChild(root);

        const endpoint =
            @json(route('restaurant.pos.kitchen-ready-orders', [], false));

        const branch = Number(@json($location->id));

        const storageKey =
            'tish-kitchen-ready-v1:' +
            String(@json(auth()->id())) + ':' + branch;

        const list = root.querySelector('[data-krn-list]');
        const title = root.querySelector('[data-krn-title]');
        const status = root.querySelector('[data-krn-status]');
        const sound = root.querySelector('[data-krn-sound]');
        const toggle = root.querySelector('[data-krn-toggle]');

        let seen = new Set();
        let audio = null;
        let muted = false;
        let running = false;
        let stopped = false;
        let timer = null;
        let failures = 0;
        let lastSignature = null;
        let initialized = false;
        let pendingSound = false;

        try {
            const saved = JSON.parse(
                sessionStorage.getItem(storageKey) || '[]'
            );

            if (Array.isArray(saved)) {
                seen = new Set(saved.filter(
                    value => typeof value === 'string'
                ));
            }
        } catch (_) {}

        function saveSeen() {
            try {
                sessionStorage.setItem(
                    storageKey,
                    JSON.stringify([...seen])
                );
            } catch (_) {}
        }

        async function unlock() {
            if (muted) return false;

            try {
                const Audio =
                    window.AudioContext ||
                    window.webkitAudioContext;

                if (!Audio) return false;

                audio = audio || new Audio();

                if (audio.state === 'suspended') {
                    await audio.resume();
                }

                if (audio.state === 'running') {
                    sound.textContent = 'كتم الصوت';
                    return true;
                }
            } catch (_) {}

            return false;
        }

        function chime() {
            if (muted || !audio ||
                audio.state !== 'running') {
                return false;
            }

            try {
                const now = audio.currentTime;

                [523, 659, 784].forEach((hz, i) => {
                    const start = now + i * 0.16;
                    const oscillator = audio.createOscillator();
                    const gain = audio.createGain();

                    oscillator.type = 'sine';
                    oscillator.frequency.value = hz;

                    gain.gain.setValueAtTime(
                        0.001, start
                    );

                    gain.gain.exponentialRampToValueAtTime(
                        0.22, start + 0.025
                    );

                    gain.gain.exponentialRampToValueAtTime(
                        0.001, start + 0.22
                    );

                    oscillator.connect(gain);
                    gain.connect(audio.destination);

                    oscillator.start(start);
                    oscillator.stop(start + 0.24);

                    oscillator.onended = () => {
                        oscillator.disconnect();
                        gain.disconnect();
                    };
                });

                return true;
            } catch (_) {
                return false;
            }
        }

        document.addEventListener('pointerdown', event => {
            if (event.target.closest('[data-krn-sound]')) {
                return;
            }

            if (!muted && (!audio ||
                audio.state !== 'running')) {
                unlock().then(ok => {
                    if (ok && pendingSound) {
                        pendingSound = !chime();
                    }
                });
            }
        }, {passive:true});

        sound.onclick = async () => {
            if (!muted && audio &&
                audio.state === 'running') {
                muted = true;
                pendingSound = false;
                sound.textContent = 'تشغيل الصوت';
                return;
            }

            muted = false;

            if (await unlock()) {
                chime();
                pendingSound = false;
            }
        };

        toggle.onclick = () => {
            list.hidden = !list.hidden;

            toggle.textContent = list.hidden ? '+' : '−';

            toggle.setAttribute(
                'aria-expanded',
                String(!list.hidden)
            );
        };

        function element(tag, text, className) {
            const el = document.createElement(tag);

            if (text !== undefined) {
                el.textContent = String(text);
            }

            if (className) el.className = className;

            return el;
        }

        function render(rows) {
            title.textContent =
                'الطلبات الجاهزة (' + rows.length + ')';

            root.hidden = rows.length === 0;

            const signature = JSON.stringify(rows);

            if (signature === lastSignature) return;

            lastSignature = signature;

            const fragment = document.createDocumentFragment();

            for (const order of rows) {
                const card = element(
                    'article', undefined, 'krn-card'
                );

                card.append(
                    element('strong', '✓ الطلب جاهز للتسليم'),
                    element('strong', order.number),
                    element('div',
                        [order.area, order.table]
                            .filter(Boolean).join(' — ')
                        || order.service || 'طلب مطعم'
                    ),
                    element('small',
                        (order.stations || []).join('، ')
                    )
                );

                try {
                    const url = new URL(
                        order.url, location.origin
                    );

                    if (url.origin === location.origin) {
                        const link = element(
                            'a', 'عرض تفاصيل الطلب'
                        );

                        link.href = url.href;
                        card.appendChild(link);
                    }
                } catch (_) {}

                fragment.appendChild(card);
            }

            list.replaceChildren(fragment);
        }

        function schedule(delay) {
            clearTimeout(timer);

            if (!stopped) {
                timer = setTimeout(poll, delay);
            }
        }

        async function poll() {
            if (running || stopped) return;

            running = true;

            const controller = new AbortController();

            const timeout = setTimeout(
                () => controller.abort(), 8000
            );

            try {
                const url = new URL(
                    endpoint, location.origin
                );

                url.searchParams.set(
                    'location_id', String(branch)
                );

                const response = await fetch(url, {
                    credentials:'same-origin',
                    cache:'no-store',
                    headers:{Accept:'application/json'},
                    signal:controller.signal
                });

                if ([401,403,419].includes(response.status)) {
                    stopped = true;
                    root.hidden = true;
                    list.replaceChildren();
                    return;
                }

                if (!response.ok) {
                    throw new Error('HTTP '+response.status);
                }

                const data = await response.json();

                if (!data.ok ||
                    Number(data.location_id) !== branch ||
                    !Array.isArray(data.orders)) {
                    throw new Error('Invalid ready feed');
                }

                const rows = data.orders;

                if (rows.some(order =>
                    !order || typeof order.ready_key !== 'string'
                )) {
                    throw new Error('Invalid ready order');
                }

                const current = new Set(
                    rows.map(order => order.ready_key)
                );

                const fresh = rows.some(
                    order => !seen.has(order.ready_key)
                );

                render(rows);

                if (fresh && !muted) {
                    list.hidden = false;
                    toggle.textContent = '−';
                    toggle.setAttribute('aria-expanded','true');
                    pendingSound = !chime();
                }

                seen = current;
                saveSeen();

                initialized = true;
                failures = 0;

                status.textContent = 'متصل بالمطبخ';

            } catch (_) {
                failures++;

                if (initialized && !root.hidden) {
                    status.textContent =
                        'الاتصال متوقف — البيانات قديمة';
                }
            } finally {
                clearTimeout(timeout);
                running = false;

                schedule(failures
                    ? Math.min(60000, 5000 * failures)
                    : document.hidden ? 15000 : 3000
                );
            }
        }

        window.addEventListener('online', () => {
            if (!running) schedule(0);
        });

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && !running) schedule(0);
        });

        schedule(0);
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded', init, {once:true}
        );
    } else {
        init();
    }
})();
</script>
@endcan

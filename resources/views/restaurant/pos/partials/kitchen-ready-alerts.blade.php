@can('orders.view')
<style>

#tishKitchenReadyV1 {
    position:relative;
    display:inline-flex;
    flex:0 0 auto;
    align-items:center;
    margin-inline-start:auto;
    direction:rtl;
    font-family:inherit;
}

#tishKitchenReadyV1[hidden] {
    display:none!important;
}

#tishKitchenReadyV1 .krn-trigger {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:7px;
    padding:8px 12px;
    min-height:36px;
    border:1px solid #15803d;
    border-radius:8px;
    background:#166534;
    color:#fff;
    font-weight:700;
    white-space:nowrap;
}

#tishKitchenReadyV1 .krn-count {
    min-width:23px;
    height:23px;
    display:inline-grid;
    place-items:center;
    border-radius:50%;
    background:#fff;
    color:#166534;
    font-weight:800;
}

#tishKitchenReadyV1 .krn-panel {
    position:fixed;
    width:min(330px,calc(100vw - 24px));
    z-index:1050;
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
    max-height:min(42vh,340px);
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

/* TISH-KRN-STYLE-V1 */
#tishKitchenReadyV1 .krn-trigger {
    min-height:34px;
    height:34px;
    padding:6px 10px;
    gap:6px;
    border-radius:7px;
    font-size:12px;
    font-weight:600;
    line-height:1.2;
    opacity:1!important;
    background:#eaf5ee;
    color:#166534;
    border:1px solid #c5dfce;
}

#tishKitchenReadyV1 .krn-count {
    min-width:19px;
    height:19px;
    padding:0 4px;
    font-size:11px;
    background:#d2e9da;
    color:#166534;
}

#tishKitchenReadyV1 .krn-trigger[data-ready="true"] {
    background:#166534;
    border-color:#166534;
    color:#fff;
}

#tishKitchenReadyV1 .krn-trigger[data-ready="true"] .krn-count {
    background:#fff;
    color:#166534;
}

#tishKitchenReadyV1 .krn-trigger:hover {
    filter:brightness(.96);
}

#tishKitchenReadyV1 .krn-trigger svg {
    width:15px;
    height:15px;
    flex-shrink:0;
}

</style>


<div id="tishKitchenReadyV1" hidden>

    <button type="button"
            class="krn-trigger"
            data-krn-trigger
            aria-expanded="false"
            aria-controls="tishKrnPanel">

        <svg aria-hidden="true" viewBox="0 0 24 24"
    fill="none" stroke="currentColor"
    stroke-width="1.8" stroke-linecap="round"
    stroke-linejoin="round">
    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
    <path d="M10 21h4"/>
</svg>
        <span>الطلبات الجاهزة</span>
        <span class="krn-count" data-krn-count>0</span>

    </button>

    <section class="krn-panel"
             id="tishKrnPanel"
             data-krn-panel
             hidden>

        <header class="krn-head">

            <strong data-krn-title>
                الطلبات الجاهزة
            </strong>

            <button type="button"
                    data-krn-toggle
                    aria-label="إغلاق الإشعار"
                    title="إغلاق الإشعار"
                    style="font-size:21px;line-height:1">
                ×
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
// TISH-KITCHEN-READY-UI-V2
(function () {
    'use strict';

    function init() {
        const root = document.getElementById(
            'tishKitchenReadyV1'
        );

        if (!root || root.dataset.initialized) return;
        root.dataset.initialized = '1';


        const tools = document.getElementById('rbPosMoreTools');

        if (!tools || !tools.parentElement) {
            console.error('TISH: POS toolbar unavailable');
            return;
        }

        tools.parentElement.appendChild(root);


        const endpoint =
            @json(route('restaurant.pos.kitchen-ready-orders', [], false));

        const branch = Number(@json($location->id));

        const storageKey =
            'tish-kitchen-ready-v1:' +
            String(@json(auth()->id())) + ':' + branch;

        const list = root.querySelector('[data-krn-list]');
        const title = root.querySelector('[data-krn-title]');
        const status = root.querySelector('[data-krn-status]');

        const trigger = root.querySelector('[data-krn-trigger]');
        const panel = root.querySelector('[data-krn-panel]');
        const count = root.querySelector('[data-krn-count]');

        const notificationAudio = new Audio(
            @json(asset('sounds/notification.wav'))
        );

        notificationAudio.preload = 'auto';
        notificationAudio.volume = 1;

        const toggle = root.querySelector('[data-krn-toggle]');

        let seen = new Set();
        let audio = null;

        let playing = false;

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

                    return true;
                }
            } catch (_) {}

            return false;
        }

        function chime() {
            if (!audio ||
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


        function positionPanel() {
            if (panel.hidden) return;

            const rect = trigger.getBoundingClientRect();
            const width = panel.offsetWidth;

            panel.style.left = Math.max(
                12,
                Math.min(rect.left, window.innerWidth - width - 12)
            ) + 'px';

            panel.style.top = (rect.bottom + 8) + 'px';
            panel.style.bottom = 'auto';
        }

        function setOpen(open) {
            panel.hidden = !open;
            trigger.setAttribute('aria-expanded', String(open));

            if (open) positionPanel();
        }

        trigger.onclick = () => setOpen(panel.hidden);

        toggle.onclick = () => {
            setOpen(false);
            trigger.focus();
        };

        document.addEventListener('pointerdown', event => {
            if (!root.contains(event.target)) {
                setOpen(false);
            }
        }, true);

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                trigger.focus();
            }
        });

        window.addEventListener('resize', positionPanel);
        window.addEventListener('scroll', positionPanel, true);

        async function playNotification() {
            if (playing || stopped) return;

            playing = true;

            try {
                notificationAudio.currentTime = 0;
                await notificationAudio.play();
                pendingSound = false;

            } catch (_) {

                pendingSound = !chime();

                if (pendingSound) {
                    console.warn(
                        'TISH: Audio awaiting browser interaction'
                    );
                }

            } finally {
                playing = false;
            }
        }

        function activateAudio() {

            const retry = pendingSound && !playing;

            if (retry) {
                playNotification();
            }

            unlock().then(ok => {
                if (ok && pendingSound && !playing) {
                    pendingSound = !chime();
                }
            });
        }

        document.addEventListener(
            'pointerdown', activateAudio, {passive:true}
        );

        document.addEventListener(
            'keydown', activateAudio
        );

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


            count.textContent = String(rows.length);
            root.hidden = false;

            trigger.dataset.ready = String(rows.length > 0);

            if (!rows.length) {
                setOpen(false);
                pendingSound = false;
            }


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


            if (!rows.length) {
                fragment.appendChild(
                    element('div', 'لا توجد طلبات جاهزة')
                );
            }

            list.replaceChildren(fragment);
            positionPanel();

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

                const response = await (window.tishPulse?.fetch || fetch)(url, {
                    credentials:'same-origin',
                    cache:'no-store',
                    headers:{Accept:'application/json'},
                    signal:controller.signal
                });

                if ([401,403,419].includes(response.status)) {
                    stopped = true;
                    pendingSound = false;
                    notificationAudio.pause();
                    setOpen(false);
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

                if (fresh) {
                    setOpen(true);
                    pendingSound = true;
                    playNotification();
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

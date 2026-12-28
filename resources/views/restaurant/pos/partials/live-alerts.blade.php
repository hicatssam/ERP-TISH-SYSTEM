
<style>
/* TISH-PAYMENT-RETRY-WORKFLOW-V283 */

.tish-payment-attempt {
    display:block;
    padding:9px 11px;
    margin:0 0 7px;
    font-size:12px;
    line-height:1.5;
    font-weight:900;
    color:#695d51;
    background:#f4eee6;
    border:1px solid #ddd0c1;
    border-radius:6px;
}

.tish-payment-attempt[data-attempt="2"] {
    color:#9e241b;
    background:#fff0e9;
    border-color:#e8b3a4;
}

.tish-retry-live-heading {
    display:block;
    padding:10px;
    margin:7px 0;
    color:#9e241b;
    background:#fff0e9;
    border-inline-start:3px solid #aa241b;
    font-size:13px;
    line-height:1.6;
}


/* TISH-UI-UNIFIED-V6 */

.tish-live-toast .tish-live-receipt-row {
    display:grid;
    grid-template-columns:minmax(0,1fr) 44px 86px;
    align-items:center;
    gap:8px;
    padding:9px 0;
    border-bottom:1px solid rgba(136,19,55,.09);
    font-size:.86rem;
    line-height:1.6;
    font-variant-numeric:tabular-nums;
}

.tish-live-toast .tish-live-receipt-head {
    color:#78646c;
    font-size:.75rem;
    font-weight:700;
}

.tish-live-toast .tish-live-receipt-head > :nth-child(2),
.tish-live-toast .tish-live-receipt-head > :last-child {
    text-align:center;
}

.tish-live-toast .tish-live-receipt-main {
    color:inherit;
    font-weight:800;
}

.tish-live-toast .tish-live-receipt-addon {
    color:inherit;
    font-size:.82rem;
    font-weight:500;
}

.tish-live-toast .tish-live-receipt-addon
.tish-live-receipt-name {
    padding-inline-start:8px;
}

.tish-live-toast .tish-live-receipt-name {
    min-width:0;
    white-space:normal;
    overflow-wrap:anywhere;
}

.tish-live-toast .tish-live-receipt-name small {
    display:block;
    font-weight:400;
    opacity:.8;
    margin-top:3px;
}

.tish-live-toast .tish-live-receipt-qty,
.tish-live-toast .tish-live-receipt-price {
    text-align:center;
    white-space:nowrap;
}

.tish-live-toast .tish-live-receipt-price {
    color:#881337;
    font-weight:700;
}

.tish-live-toast .tish-live-receipt-row:last-child {
    border-bottom:none;
}

@media(max-width:480px) {

    .tish-live-toast .tish-live-receipt-row {
        grid-template-columns:minmax(0,1fr) 34px 72px;
        gap:5px;
        font-size:.78rem;
    }

    .tish-live-toast .tish-live-receipt-addon
    .tish-live-receipt-name {
        padding-inline-start:4px;
    }
}

</style>

<style>
/* TISH POS LIVE ALERTS V1 */

#rbQrOrdersBtn,#rbV6OrdersBtn{
    position:relative;
    overflow:visible;
}

.tish-live-count{
    position:absolute;
    top:-8px;
    inset-inline-end:-6px;
    min-width:23px;
    height:23px;
    padding:0 5px;
    display:flex;
    align-items:center;
    justify-content:center;
    border:2px solid #fff;
    border-radius:20px;
    background:#c81040;
    color:#fff;
    font-size:11px;
    font-weight:900;
    pointer-events:none;
    z-index:2;
}

.tish-live-count[hidden]{display:none!important}

#tishLiveAlerts{
    position:fixed;
    bottom:24px;
    left:24px;
    width:min(350px,calc(100vw - 32px));
    display:flex;
    flex-direction:column;
    gap:12px;
    z-index:9999;
    pointer-events:none;
    direction:rtl;
}

.tish-live-toast{
    background:#fff;
    color:#492331;
    border:1px solid #ead0d9;
    border-right:5px solid #c81040;
    border-radius:14px;
    padding:18px;
    box-shadow:0 12px 42px #38102026;
    pointer-events:auto;
    animation:tishLiveEnter .25s ease-out;
}

.tish-live-toast h3{
    font-size:18px;
    color:#881337;
    margin:0;
}

.tish-live-head{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:8px;
}

.tish-live-close{
    border:0;
    background:none;
    font-size:22px;
    cursor:pointer;
    color:#87636e;
}

.tish-live-detail{
    font-size:14px;
    line-height:1.9;
    margin:12px 0;
}

.tish-live-open{
    width:100%;
    min-height:40px;
    border:0;
    border-radius:8px;
    background:#881337;
    color:#fff;
    font-weight:800;
    cursor:pointer;
}

@keyframes tishLiveEnter{
    from{opacity:0;transform:translateY(12px)}
    to{opacity:1;transform:translateY(0)}
}

@media(max-width:600px){
    #tishLiveAlerts{bottom:16px;left:16px}
}

@media(prefers-reduced-motion:reduce){
    .tish-live-toast{animation:none}
}

@media print{
    #tishLiveAlerts,.tish-live-count{display:none!important}
}

/* TISH-ALERT-DETAILS-V2 */
#tishLiveAlerts{
    width:min(410px,calc(100vw - 32px));
    max-height:85vh;
    overflow-y:auto;
}
.tish-live-toast{
    flex-shrink:0;
    max-height:78vh;
    overflow-y:auto;
}
.tish-live-order-summary{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:8px;
    padding:10px 0;
}
.tish-live-field{
    display:flex;
    flex-direction:column;
    gap:3px;
    overflow-wrap:anywhere;
}
.tish-live-field small{
    color:#87636e;
    font-size:11px;
}
.tish-live-field strong{font-size:13px}
.tish-live-status{
    background:#f4e3e9;
    color:#881337;
    padding:6px 10px;
    border-radius:7px;
    font-size:13px;
    font-weight:800;
}
.tish-live-status[data-status=confirmed]{
    background:#dcfce7;
    color:#166534;
}
.tish-live-status[data-status=draft]{
    background:#fef3c7;
    color:#92400e;
}
.tish-live-items{
    max-height:190px;
    overflow-y:auto;
    border-top:1px solid #ead0d9;
    padding-top:8px;
}
.tish-live-item{
    display:grid;
    grid-template-columns:28px minmax(0,1fr) auto;
    gap:8px;
    padding:9px 0;
    border-bottom:1px solid #f3e8ec;
    font-size:13px;
}
.tish-live-item small{
    display:block;
    color:#87636e;
    overflow-wrap:anywhere;
}
.tish-live-quantity{
    color:#881337;
    font-weight:800;
}
.tish-live-total{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin:14px 0;
    font-weight:800;
}
.tish-live-total strong{
    color:#881337;
    font-size:23px;
}
.tish-live-notes{
    background:#fff7f8;
    padding:10px;
    border-radius:8px;
    margin-top:10px;
    overflow-wrap:anywhere;
}


.tish-live-approve{
    width:100%;
    min-height:45px;
    padding:10px;
    border:0;
    border-radius:9px;
    background:#166534;
    color:white;
    font-weight:850;
    cursor:pointer;
    margin-bottom:8px;
}
.tish-live-approve:disabled{
    background:#eee;
    color:#666;
    cursor:default;
}
.tish-live-feedback{
    font-size:12px;
    line-height:1.6;
    margin-bottom:8px;
}


.tish-transfer-panel{
    border:1px solid #e8ced7;
    background:#fff8fa;
    padding:14px;
    border-radius:12px;
    margin-top:14px;
    display:grid;
    gap:9px;
    overflow-wrap:anywhere;
}
.tish-transfer-panel h4{
    margin:0;
    font-size:16px;
    color:#881337;
}
.tish-transfer-proof{
    display:block;
    width:100%;
    max-height:180px;
    object-fit:contain;
    background:white;
    border:1px solid #ead0d9;
    border-radius:9px;
}
.tish-transfer-proof.expanded{
    max-height:none;
}
.tish-transfer-proof[hidden]{
    display:none!important;
}
.tish-transfer-enlarge,
.tish-transfer-reject{
    min-height:38px;
    border:1px solid #881337;
    border-radius:8px;
    background:white;
    color:#881337;
    cursor:pointer;
    font-weight:700;
}
.tish-transfer-status{
    padding:7px;
    border-radius:7px;
    background:#fef3c7;
    color:#92400e;
}
.tish-transfer-consent{
    display:flex;
    align-items:center;
    gap:8px;
    font-size:13px;
    font-weight:700;
}
.tish-transfer-consent input{
    width:19px;
    height:19px;
    flex-shrink:0;
}
.tish-transfer-reject:disabled{
    opacity:.5;
    cursor:default;
}


#tishLiveAlerts{
    position:fixed!important;
    z-index:2147483000!important;
    pointer-events:none;
}
#tishLiveAlerts .tish-live-toast{
    position:relative;
    pointer-events:auto!important;
}

</style>

<div id="tishLiveAlerts"
     role="status"
     aria-live="polite"></div>

<script>
(function(){
    'use strict';

    function init(){
        const qrButton=document.getElementById('rbQrOrdersBtn');
        const ordersButton=document.getElementById('rbV6OrdersBtn');
        const alerts=document.getElementById('tishLiveAlerts');

        if(!qrButton||!ordersButton||!alerts)return;
        if(alerts.dataset.initialized)return;

        alerts.dataset.initialized='1';
        document.body.appendChild(alerts);
        alerts.style.zIndex='2147483000';


        const endpoint=@json(route('restaurant.pos.qr-orders'));
        const branch=@json($location->id);

        let cursor=null;
        const qrCursorKey='tish-qr-cursor-v291:'+String(branch)+':'+String(@json(auth()->id()));
        try {
            const saved=sessionStorage.getItem(qrCursorKey);
            if(saved!==null && /^\d+$/.test(saved) && Number.isSafeInteger(Number(saved))) cursor=Number(saved);
        } catch (_) {}
        let pending=false;
        let failures=0;
        let timer=null;
        let stopped=false;

        function badge(button,label){
            const element=document.createElement('span');
            element.className='tish-live-count';
            element.hidden=true;
            button.appendChild(element);

            return function(value){
                const number=Math.max(0,Number(value)||0);

                element.textContent=number>99?'99+':String(number);
                element.hidden=number===0;

                button.setAttribute('aria-label',label+' — '+number);
                button.title=label+' ('+number+')';
            };
        }

        const setQrCount=badge(qrButton,'طلبات QR خلال آخر 10 دقائق');
        const setOrderCount=()=>{};

        // TISH-PAYMENT-RETRY-WORKFLOW-V283

        const retrySeen = new Set();

        let retryAlertBusy = false;
        let retryAudioContext = null;

        function unlockRetryAudio() {

            try {

                const AudioContext =
                    window.AudioContext
                    || window.webkitAudioContext;

                if (!AudioContext) return;

                retryAudioContext =
                    retryAudioContext || new AudioContext();

                if (retryAudioContext.state === 'suspended') {
                    retryAudioContext.resume().catch(() => {});
                }

            } catch (_) {}
        }

        document.addEventListener(
            'pointerdown',
            unlockRetryAudio,
            {passive:true}
        );

        document.addEventListener(
            'keydown',
            unlockRetryAudio
        );

        function playRetryBell() {

            if (
                !retryAudioContext
                || retryAudioContext.state !== 'running'
            ) {
                return false;
            }

            try {

                const ctx = retryAudioContext;

                const notes = [740, 980, 1240];

                notes.forEach((frequency,index) => {

                    const oscillator = ctx.createOscillator();
                    const gain = ctx.createGain();

                    const start =
                        ctx.currentTime + index * .16;

                    oscillator.type = 'sine';
                    oscillator.frequency.value = frequency;

                    gain.gain.setValueAtTime(.001,start);

                    gain.gain.exponentialRampToValueAtTime(
                        .16,start + .025
                    );

                    gain.gain.exponentialRampToValueAtTime(
                        .001,start + .15
                    );

                    oscillator.connect(gain);
                    gain.connect(ctx.destination);

                    oscillator.start(start);
                    oscillator.stop(start + .17);
                });

                return true;

            } catch (_) {
                return false;
            }
        }

        // The customer paid after the order arrived: show it again, now ready to accept.
        const walletSeen = new Set();
        async function handleWalletPaid(events) {
            for (const event of (Array.isArray(events) ? events : []).filter(item => !walletSeen.has(item.id)).slice(0,3)) {
                const url = new URL(endpoint,location.origin);
                url.searchParams.set('location_id',branch);
                url.searchParams.set('live_alerts','1');
                url.searchParams.set('detail_id',String(event.order_id));
                const response = await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
                if (!response.ok) continue;
                const data = await response.json();
                const order = (data.incoming || []).find(item => Number(item.id) === Number(event.order_id));
                if (walletSeen.has(event.id)) continue;
                walletSeen.add(event.id);
                if (!order || order.status !== 'draft') continue;
                document.querySelectorAll(`.tish-live-toast[data-order-id="${Number(order.id)}"]`).forEach(item => item.remove());
                order.wallet_just_paid = true;
                playRetryBell();
                notify([order]);
            }
        }

        async function handleRetryAlerts(events) {

            if (retryAlertBusy || !Array.isArray(events)) {
                return;
            }

            const queue = events.filter(event =>

                Number(event.payment_id) > 0
                && Number(event.order_id) > 0
                && !retrySeen.has(String(event.payment_id))
            );

            if (!queue.length) return;

            retryAlertBusy = true;

            try {

                // A bounded number of detail requests per poll.
                for (const event of queue.slice(0,3)) {

                    const id = String(event.payment_id);

                    const requestController =
                        new AbortController();

                    const timeout = setTimeout(
                        () => requestController.abort(),
                        6000
                    );

                    try {

                        const url =
                            new URL(endpoint,location.origin);

                        url.searchParams.set(
                            'location_id',
                            branch
                        );

                        url.searchParams.set(
                            'live_alerts',
                            '1'
                        );

                        url.searchParams.set(
                            'detail_id',
                            String(event.order_id)
                        );

                        const response = await fetch(url,{
                            credentials:'same-origin',
                            cache:'no-store',
                            headers:{Accept:'application/json'},
                            signal:requestController.signal
                        });

                        if (!response.ok) continue;

                        const data = await response.json();

                        if (
                            !data.ok
                            || Number(data.location_id)
                                !== Number(branch)
                        ) {
                            continue;
                        }

                        const order = (data.incoming || [])
                            .find(item =>
                                Number(item.id)
                                === Number(event.order_id)
                            );

                        if (!order) {
                            retrySeen.add(id);
                            continue;
                        }

                        const payment = (order.transfers || [])
                            .find(item =>
                                Number(item.id)
                                    === Number(event.payment_id)

                                && item.status
                                    === 'pending_verification'

                                && Number(item.retry_attempt) === 2

                                && item.can_verify
                            );

                        // Another authorized employee may have
                        // already processed this attempt.

                        if (!payment) {
                            retrySeen.add(id);
                            continue;
                        }

                        notify([order],true);

                        retrySeen.add(id);

                    } catch (error) {

                        console.warn(
                            'TISH retry notification:',
                            error
                        );

                    } finally {
                        clearTimeout(timeout);
                    }
                }

            } finally {
                retryAlertBusy = false;
            }
        }


        // TISH-QR-ACK-ALARM-V291
        const qrAlarm = (() => {
            const Audio = window.AudioContext || window.webkitAudioContext;
            const key = 'tish-qr-alarm-v291:' + String(branch) + ':' + String(@json(auth()->id()));
            // TISH-POS-PERSISTENT-AUDIO-V29125
            const preferenceKey = key + ':enabled';
            let enabled = true;
            try { enabled = localStorage.getItem(preferenceKey) !== 'off'; } catch (_) {}
            function saveEnabled(value) {
                enabled = value;
                try { localStorage.setItem(preferenceKey, value ? 'on' : 'off'); } catch (_) {}
            }
            const pendingIds = new Set();
            try {
                const saved = JSON.parse(sessionStorage.getItem(key) || '[]');
                if (Array.isArray(saved)) saved.forEach(id => {
                    if (/^[1-9]\d*$/.test(String(id))) pendingIds.add(String(id));
                });
            } catch (_) {}
            let audio = null, output = null, loop = null, lastTone = -Infinity, unlocking = false;
            const control = document.createElement('button');
            control.type = 'button';
            control.className = 'rb-btn rb-btn-light tish-qr-alarm-control';
            control.style.cssText = 'font-size:12px;min-height:36px;white-space:normal;line-height:1.3';
            control.setAttribute('aria-live', 'polite');
            // A side tool, except while it rings: then it stands beside the QR button.
            const tools = document.querySelector('.rb-pos-more-tools-items');
            function place(){
                if (pendingIds.size || !tools) {
                    if (qrButton.nextElementSibling !== control) qrButton.insertAdjacentElement('afterend', control);
                } else if (control.parentNode !== tools) tools.append(control);
            }
            function save(){
                try { sessionStorage.setItem(key, JSON.stringify([...pendingIds])); } catch (_) {}
            }
            function render(){
                const ready = audio?.state === 'running';
                control.hidden = false;
                place();
                control.setAttribute('aria-pressed', String(enabled));
                control.style.setProperty('display', control.hidden ? 'none' : 'inline-flex', 'important');
                control.textContent = !Audio ? 'الصوت غير مدعوم' :
                    !enabled ? 'تشغيل صوت QR' :
                    !ready ? 'صوت QR مفعّل — السماح بالصوت' + (pendingIds.size ? ' (' + pendingIds.size + ')' : '') :
                    pendingIds.size ? 'إيقاف التنبيه الحالي (' + pendingIds.size + ')' : 'صوت QR مفعّل ✓';
                control.disabled = !Audio;
                control.title = !enabled ? 'تشغيل تنبيهات QR' :
                    !ready ? 'التفعيل محفوظ؛ المتصفح قد يحتاج ضغطة للسماح بالصوت' :
                    pendingIds.size ? 'إيقاف التنبيهات الحالية فقط؛ الطلبات الجديدة ستنبه مجددًا' : 'تنبيهات الطلبات الجديدة مفعلة';
            }
            function ring(force=false){
                if (!enabled || !pendingIds.size || audio?.state !== 'running' || !output) return;
                const now = audio.currentTime;
                if (!force && now - lastTone < 1) return;
                lastTone = now;
                output.gain.cancelScheduledValues(now);
                output.gain.setValueAtTime(.28, now);
                [880, 1175, 880].forEach((hz, i) => {
                    const t = now + i * .24;
                    const osc = audio.createOscillator(), envelope = audio.createGain();
                    osc.type = 'sine'; osc.frequency.value = hz;
                    envelope.gain.setValueAtTime(.001, t);
                    envelope.gain.exponentialRampToValueAtTime(.8, t + .025);
                    envelope.gain.exponentialRampToValueAtTime(.001, t + .18);
                    osc.connect(envelope); envelope.connect(output);
                    osc.start(t); osc.stop(t + .20);
                    osc.onended = () => { osc.disconnect(); envelope.disconnect(); };
                });
            }
            function sync(immediate=false){
                if (!enabled || !pendingIds.size) {
                    if (loop !== null) clearInterval(loop);
                    loop = null;
                    if (output && audio) {
                        output.gain.cancelScheduledValues(audio.currentTime);
                        output.gain.setValueAtTime(0, audio.currentTime);
                    }
                } else if (audio?.state === 'running') {
                    if (loop === null) loop = setInterval(() => ring(), 4000);
                    if (immediate) ring();
                }
                render();
            }
            async function unlock(trusted=false){
                if (!enabled || !Audio || (!trusted && unlocking) || audio?.state === 'running') return;
                unlocking = true;
                try {
                    if (!audio || audio.state === 'closed') {
                        audio = new Audio();
                        output = audio.createGain();
                        output.gain.value = 0;
                        output.connect(audio.destination);
                        audio.addEventListener('statechange', () => sync(audio.state === 'running'));
                    }
                    await audio.resume();
                } catch (_) {} finally {
                    unlocking = false;
                    sync(true);
                }
            }
            function ack(id){
                if (pendingIds.delete(String(id))) { save(); sync(); }
            }
            control.addEventListener('click', (e) => {
                if (!e.isTrusted) return;
                if (!enabled || audio?.state !== 'running') { saveEnabled(true); void unlock(true); render(); return; }
                if (pendingIds.size) { pendingIds.clear(); save(); sync(); }
            });
            // A real cashier interaction unlocks the browser audio policy.
            document.addEventListener('click', e => {
                if (!e.isTrusted) return;
                if (!control.contains(e.target)) void unlock(true);
                const row = e.target.closest?.('[data-qr-order-id]');
                if (row && (e.target.closest('summary') || e.target.closest('button,a'))) {
                    ack(row.dataset.qrOrderId);
                }
            }, true);
            document.addEventListener('keydown', e => {
                if (e.isTrusted && !e.repeat) void unlock(true);
            }, true);
            render();
            if(enabled) { saveEnabled(true); void unlock(); }
            window.addEventListener('pageshow',()=>{if(enabled)void unlock();});
            return {
                arrive(orders, previousCursor) {
                    let added = false;
                    for (const order of orders) {
                        const id = Number(order.id);
                        if (!Number.isSafeInteger(id) || id <= Number(previousCursor) || order.status === 'cancelled') continue;
                        if (!pendingIds.has(String(id))) { pendingIds.add(String(id)); added = true; }
                    }
                    if (added) { save(); sync(true); }
                },
                decorate(toast, order) {
                    // Only actual cashier interactions acknowledge this order.
                    // Programmatic toast replacement or removal never acknowledges.
                    toast.addEventListener('click', e => { if (e.isTrusted) ack(order.id); }, true);
                }
            };
        })();

        function notify(orders,retryAlert=false){
            if(!orders.length)return;

            for(const latest of orders){

            const toast=document.createElement('article');
            toast.className='tish-live-toast';
            toast.dataset.orderId=String(latest.id);
            qrAlarm.decorate(toast, latest);

            const head=document.createElement('div');
            head.className='tish-live-head';

            const title=document.createElement('h3');

            const hasRetry = (latest.transfers || [])
                .some(payment =>
                    Number(payment.retry_attempt) === 2
                    && payment.status === 'pending_verification'
                );

            title.textContent = latest.wallet_just_paid
                ? '✓ وصل الدفع من المحفظة'
                : retryAlert || hasRetry

                ? '🔔 إعادة تقديم حوالة مالية'

                : '🔔 طلب QR جديد!';

            const retrySoundPlayed =
                retryAlert ? playRetryBell() : false;

            const close=document.createElement('button');
            close.type='button';
            close.className='tish-live-close';
            close.textContent='×';
            close.setAttribute('aria-label','إغلاق التنبيه');
            close.onclick=()=>toast.remove();

            head.append(title,close);

            const detail=document.createElement('div');
            detail.className='tish-live-detail';


            function node(tag,cls,value){
                const el=document.createElement(tag);
                if(cls)el.className=cls;
                if(value!==undefined)el.textContent=value;
                return el;
            }

            const money=value=>{
                const amount=Number(value);
                return Number.isFinite(amount)
                    ? amount.toFixed(2)+' ₪'
                    : '—';
            };

            detail.appendChild(
                node('strong','','#'+latest.number)
            );

            const status=node(
                'div',
                'tish-live-status',
                latest.status_label||latest.status||'—'
            );

            status.dataset.status=latest.status;
            detail.appendChild(status);

            if (retryAlert) {

                detail.appendChild(
                    node('strong','tish-retry-live-heading',
                        'أعاد الزبون تقديم إثبات الحوالة — المحاولة الأخيرة.')
                );

                if (!retrySoundPlayed) {

                    detail.appendChild(
                        node('small','',
                            'اضغط داخل شاشة الكاشير لتفعيل صوت التنبيهات القادمة.')
                    );
                }
            }

            const paymentLabels={
                unpaid:'غير مدفوع',
                paid:'مدفوع',
                partial:'مدفوع جزئيًا',
                partially_paid:'مدفوع جزئيًا',
                pending_verification:'بانتظار التحقق',
                pending_payment_verification:'بانتظار التحقق من الحوالة',
                payment_pending:'بانتظار الدفع',
                refunded:'مسترد'
            };

            const summary=node('div','tish-live-order-summary');

            function field(label,value){
                const field=node('div','tish-live-field');
                field.append(
                    node('small','',label),
                    node('strong','',value||'—')
                );
                summary.appendChild(field);
            }

            field('الزبون',latest.customer);
            field('نوع الطلب',latest.service);
            field('الطاولة',latest.table);

            field(
                'حالة الدفع',
                paymentLabels[latest.payment_status]
                    ||latest.payment_status
            );

            detail.appendChild(summary);

            const items=node('div','tish-live-items');

            items.appendChild(
                node('strong','','تفاصيل الطلب')
            );

            
            // TISH-UI-UNIFIED-V6

            const receiptHead = node(
                'div',
                'tish-live-receipt-row tish-live-receipt-head'
            );

            receiptHead.append(
                node('span','','الصنف'),
                node('span','','الكمية'),
                node('span','','السعر')
            );

            items.appendChild(receiptHead);

            const formatReceiptQty = value =>
                Number(Number(value || 0).toFixed(3)).toString();

            const receiptAmount = value =>
                Math.round(Number(value || 0) * 100) / 100;

            for(const item of latest.items || []) {

                const qty = Number(item.quantity || 0);

                const addons = Array.isArray(item.modifiers)
                    ? item.modifiers
                    : [];

                const addonTotal = receiptAmount(
                    addons.reduce(
                        (sum, addon) =>
                            sum + Number(addon.total || 0),
                        0
                    ) * qty
                );

                const baseTotal = receiptAmount(
                    Number(item.price || 0) - addonTotal
                );

                const row = node(
                    'div',
                    'tish-live-receipt-row tish-live-receipt-main'
                );

                const name = node(
                    'div',
                    'tish-live-receipt-name',
                    item.name || 'منتج'
                );

                if(item.variant) {
                    name.appendChild(
                        node('small','',item.variant)
                    );
                }

                if(item.notes) {
                    name.appendChild(
                        node('small','',item.notes)
                    );
                }

                row.append(
                    name,
                    node(
                        'span',
                        'tish-live-receipt-qty',
                        formatReceiptQty(qty)
                    ),
                    node(
                        'strong',
                        'tish-live-receipt-price',
                        money(baseTotal)
                    )
                );

                items.appendChild(row);

                for(const addon of addons) {

                    const addonRow = node(
                        'div',
                        'tish-live-receipt-row tish-live-receipt-addon'
                    );

                    const totalQty =
                        Number(addon.quantity || 0) * qty;

                    const totalPrice = receiptAmount(
                        Number(addon.total || 0) * qty
                    );

                    addonRow.append(
                        node(
                            'span',
                            'tish-live-receipt-name',
                            '+ ' + (addon.name || 'إضافة')
                        ),
                        node(
                            'span',
                            'tish-live-receipt-qty',
                            formatReceiptQty(totalQty)
                        ),
                        node(
                            'strong',
                            'tish-live-receipt-price',
                            money(totalPrice)
                        )
                    );

                    items.appendChild(addonRow);
                }
            }

            detail.appendChild(items);

            if(latest.notes){
                detail.appendChild(
                    node('div','tish-live-notes',latest.notes)
                );
            }

            const total=node('div','tish-live-total');

            total.append(
                node('span','','إجمالي الطلب'),
                node('strong','',money(latest.total))
            );

            detail.appendChild(total);


            const open=document.createElement('button');
            open.type='button';
            open.className='tish-live-open';
            open.textContent='عرض طلبات QR';

            open.onclick=()=>{
                toast.remove();
                qrButton.click();
            };

            
            // TISH-QR-APPROVAL-UI-V3
            const approval=document.createElement('button');

            approval.type='button';
            approval.className='tish-live-approve';

            const feedback=document.createElement('div');
            feedback.className='tish-live-feedback';
            feedback.setAttribute('role','status');

            if(latest.status==='draft'){
                approval.textContent='اعتماد الطلب';
                approval.disabled=!latest.can_confirm;

                if(latest.awaiting_wallet){
                    approval.textContent='بانتظار دفع الزبون';
                    feedback.textContent='الزبون يدفع الآن من محفظته. يصلك تنبيه عند وصول المبلغ.';
                }else if(latest.payment_pending){
                    approval.textContent='بانتظار اعتماد الدفعة';
                }else if(!latest.can_confirm){
                    feedback.textContent=
                        'تحقق من صلاحيات الاعتماد أو حالة الدفع.';
                }

            }else{
                approval.disabled=true;

                approval.textContent={
                    confirmed:'✓ تم اعتماد الطلب',
                    completed:'✓ الطلب مكتمل',
                    cancelled:'الطلب ملغى'
                }[latest.status]||'الاعتماد غير متاح';
            }

            approval.onclick=async()=>{
                if(approval.disabled||!latest.can_confirm)return;

                if(!await window.tishPosAsk(
                    'هل تريد اعتماد الطلب '+latest.number+'؟'
                ))return;

                // The order may have changed while the question was open.
                if(approval.disabled||!latest.can_confirm)return;

                approval.disabled=true;
                approval.textContent='جاري اعتماد الطلب...';
                feedback.textContent='';

                try{
                    const response=await fetch(latest.confirm_url,{
                        method:'POST',
                        credentials:'same-origin',
                        headers:{
                            'Accept':'application/json',
                            'Content-Type':'application/json',
                            'X-CSRF-TOKEN':@json(csrf_token())
                        },
                        body:JSON.stringify({action:'confirm'})
                    });

                    const result=await response.json();

                    if(!response.ok||!result.ok){
                        throw new Error(
                            Object.values(result.errors||{}).flat()[0]
                            ||result.message
                            ||'تعذر اعتماد الطلب.'
                        );
                    }

                    latest.status=result.status;
                    latest.can_confirm=false;

                    status.dataset.status=result.status;

                    status.textContent=
                        result.status_label||result.status;

                    approval.textContent='✓ تم اعتماد الطلب';

                    feedback.textContent='تم اعتماد الطلب بنجاح.';

                    feedback.style.color='#166534';

                    window.dispatchEvent(new CustomEvent('tish:order-accepted',{
                        detail:{urls:result.print_urls}
                    }));

                    if(!pending)schedule(0);

                }catch(error){
                    feedback.style.color='#991b1b';

                    feedback.textContent=
                        (error.message||'تعذر تأكيد نتيجة الاعتماد.')
                        +' تحقق من حالة الطلب قبل إعادة المحاولة.';

                    approval.textContent='تحقق من حالة الطلب';
                    approval.disabled=true;
                }
            };

            
            // TISH-QR-TRANSFER-UI-V4

            for(const payment of latest.transfers||[]){

                const panel=node('section','tish-transfer-panel');

                const attempt = node(
                    'div',
                    'tish-payment-attempt',
                    Number(payment.retry_attempt) === 2
                        ? 'المحاولة الثانية والأخيرة — 2 من 2'
                        : 'المحاولة الأولى — 1 من 2'
                );

                attempt.dataset.attempt =
                    String(payment.retry_attempt || 1);

                panel.appendChild(attempt);

                panel.append(
                    node('h4','','التحويل المالي'),
                    node('strong','',payment.method||'تحويل خارجي'),
                    node('div','','المبلغ: '+money(payment.amount)),
                    node('div','','اسم المحوّل: '+(payment.sender_name||'—')),

                    node('div','','آخر 4 أرقام: '+(
                        payment.sender_last4 || 'غير مرفقة'
                    )),

                    node('div','','وقت التحويل المصرح به: '+(
                        payment.claimed_transfer_at || 'غير محدد'
                    )),

                    node('small','','بيانات مقدمة من العميل وليست تأكيدًا بنكيًا.'),
                    node('div','','رقم المرجع: '+(payment.reference||'—')),
                    node('div','tish-transfer-status',
                        payment.status_label||payment.status)
                );


                // TISH-TRANSFER-LINK-V2710

                let selectedTransferId = null;

                if (payment.incoming_bank_transfer_id) {

                    panel.appendChild(
                        node('div','tish-live-feedback',
                            'مرتبطة بالحوالة الواردة #'
                            + payment.incoming_bank_transfer_id)
                    );
                }

                // TISH-TRANSFER-MATCHING-V2792

                if (Array.isArray(payment.matching_candidates)) {

                    const matching = node(
                        'section',
                        'tish-transfer-matching'
                    );

                    matching.style.cssText =
                        'display:grid;gap:9px;padding:12px;'
                        +'border:1px solid #d9c8b8;'
                        +'border-radius:9px;margin:12px 0;'
                        +'background:#fffaf4';

                    matching.appendChild(
                        node('strong','','الحوالات المرشحة للمطابقة')
                    );

                    matching.appendChild(
                        node('small','',
                            'اقتراحات للمراجعة فقط. لم يتم ربط أي حوالة.')
                    );

                    if (!payment.matching_candidates.length) {

                        matching.appendChild(
                            node('small','',
                                'لا توجد حوالات واردة مطابقة ضمن نطاق البحث.')
                        );

                    } else {

                        for (const candidate of payment.matching_candidates) {

                            const row = node('div','');

                            row.style.cssText =
                                'display:grid;gap:5px;'
                                +'padding:10px;'
                                +'border:1px solid #d9c8b8;'
                                +'border-radius:7px';

                            row.append(

                                node('strong','',
                                    candidate.internal_reference
                                    || 'حوالة واردة'
                                ),

                                node('div','',
                                    'المبلغ: '+money(candidate.amount)
                                ),

                                node('div','',
                                    'اسم المحوّل: '+(
                                        candidate.sender_name || '—'
                                    )
                                ),

                                node('div','',
                                    'رقم العملية: '+(
                                        candidate.bank_reference || '—'
                                    )
                                ),

                                node('div','',
                                    'آخر 4 أرقام: '+(
                                        candidate.sender_last4 || '—'
                                    )
                                ),

                                node('div','',
                                    'وقت الوصول: '+(
                                        candidate.received_at || '—'
                                    )
                                )
                            );

                            const signals =
                                candidate.signals || [];

                            for (const signal of signals) {
                                row.appendChild(
                                    node('small','',signal)
                                );
                            }

                            if (!signals.length) {
                                row.appendChild(
                                    node('small','',
                                        'تشابه المبلغ والحساب فقط؛ لا يكفي لاعتماد الحوالة.')
                                );
                            }

                            matching.appendChild(row);
                        }
                    }

                    if (payment.matching_candidates.length) {

                        const label = node(
                            'label','',
                            'اختر الحوالة المستلمة فعليًا'
                        );

                        const selector = document.createElement('select');

                        selector.style.cssText =
                            'width:100%;min-height:44px;'
                            +'padding:8px;border:1px solid #d9c8b8;'
                            +'border-radius:7px;background:white;';

                        const manual = document.createElement('option');

                        manual.value = '';
                        manual.textContent =
                            'اعتماد يدوي دون ربط';

                        selector.appendChild(manual);

                        for (const candidate of payment.matching_candidates) {

                            const option = document.createElement('option');

                            option.value = String(candidate.id);

                            option.textContent =
                                candidate.internal_reference
                                +' — '
                                +(candidate.bank_reference || '—');

                            selector.appendChild(option);
                        }

                        selector.addEventListener('change', () => {

                            selectedTransferId = selector.value
                                ? Number(selector.value)
                                : null;
                        });

                        label.appendChild(selector);
                        matching.appendChild(label);
                    }

                    panel.appendChild(matching);
                }

                // TISH-QR-FLEX-TRANSFER-V272
                if(payment.proof_url){

                    const proof=document.createElement('img');
                    proof.className='tish-transfer-proof';
                    proof.alt='إشعار التحويل المرفق';
                    proof.loading='lazy';
                    proof.src=payment.proof_url;

                    const enlarge=node('button','tish-transfer-enlarge',
                        'تكبير إشعار التحويل');

                    enlarge.type='button';

                    enlarge.onclick=()=>{
                        proof.classList.toggle('expanded');

                        enlarge.textContent=
                            proof.classList.contains('expanded')
                            ?'تصغير الإشعار'
                            :'تكبير إشعار التحويل';
                    };

                    proof.onerror=()=>{
                        proof.hidden=true;
                        enlarge.hidden=true;

                        panel.appendChild(node(
                            'small','','تعذر معاينة صورة إشعار التحويل.'
                        ));
                    };

                    panel.append(proof,enlarge);

                    const openProof=node(
                        'a','tish-transfer-enlarge',
                        'فتح ملف إثبات الدفع'
                    );

                    openProof.href=payment.proof_url;
                    openProof.target='_blank';
                    openProof.rel='noopener noreferrer';

                    panel.appendChild(openProof);

                }else{

                    const noProof=node(
                        'div','tish-live-feedback',
                        'لم يرفق الزبون صورة إثبات. تحقق من وصول الحوالة باستخدام البيانات أعلاه.'
                    );

                    panel.appendChild(noProof);
                }


                // TISH-QR-PAYMENT-UI-V37.6

                
function tishPaymentActionsV376(payment){

    const values=[
        payment.status_value,
        payment.status_code,
        payment.status,
        payment.status_label
    ].map(value=>String(
        value?.value ?? value ?? ''
    ).trim().toLowerCase());

    const pending=values.includes('pending_verification')
        || values.includes('بانتظار التحقق');

    const terminal=values.some(value=>[
        'confirmed',
        'corrected',
        'rejected',
        'refunded',
        'مؤكد',
        'معتمد',
        'مرفوض',
        'مُصحَّح',
        'مُسترجع',
        'مسترد',
        'مدفوع'
    ].includes(value));

    const allowed=value=>
        value===true ||
        value===1 ||
        value==='1' ||
        value==='true';

    return {
        verify:pending && !terminal
            && allowed(payment.can_verify),

        reject:pending && !terminal
            && allowed(payment.can_reject)
    };
}


                const paymentActions=tishPaymentActionsV376(payment);

                if(paymentActions.verify||paymentActions.reject){

                    const consent=node('label','tish-transfer-consent');
                    const checkbox=document.createElement('input');

                    checkbox.type='checkbox';

                    consent.append(
                        checkbox,
                        document.createTextNode(
                            ' أؤكد وصول مبلغ التحويل فعليًا'
                        )
                    );

                    const approve=node(
                        'button','tish-live-approve',
                        'اعتماد التحويل المالي'
                    );

                    approve.type='button';
                    approve.disabled=true;
                    approve.hidden=!paymentActions.verify;

                    const reject=node(
                        'button','tish-transfer-reject',
                        Number(payment.retry_attempt) === 2
                            ? 'رفض نهائي'
                            : 'رفض التحويل'
                    );

                    reject.type='button';
                    reject.hidden=!paymentActions.reject;

                    const resultBox=node(
                        'div','tish-live-feedback'
                    );

                    checkbox.onchange=()=>{
                        approve.disabled=
                            !checkbox.checked||!paymentActions.verify;
                    };

                    async function processPayment(action,reason){

                        approve.disabled=true;
                        reject.disabled=true;
                        checkbox.disabled=true;

                        resultBox.textContent='جاري معالجة التحويل...';

                        try{

                            const response=await fetch(latest.confirm_url,{
                                method:'POST',
                                credentials:'same-origin',
                                headers:{
                                    'Accept':'application/json',
                                    'Content-Type':'application/json',
                                    'X-CSRF-TOKEN':@json(csrf_token())
                                },
                                body:JSON.stringify({
                                    action,
                                    payment_id:payment.id,

                                    incoming_transfer_id:
                                        action === 'approve_qr_transfer'
                                            ? selectedTransferId
                                            : null,

                                    received:checkbox.checked,
                                    reason
                                })
                            });

                            const result=await response.json();

                            if(!response.ok||!result.ok){

                                throw new Error(
                                    Object.values(result.errors||{}).flat()[0]
                                    ||'تعذر معالجة التحويل.'
                                );
                            }

                            resultBox.textContent=
                                action==='approve_qr_transfer'
                                ?'✓ تم اعتماد التحويل المالي'
                                :'تم رفض التحويل المالي';

                            resultBox.style.color='#166534';

                            // Remove completed payment actions immediately.
                            // Keep the proof and successful result visible.

                            consent.remove();
                            approve.remove();
                            reject.remove();

                            const url=new URL(endpoint,location.origin);

                            url.searchParams.set('location_id',branch);
                            url.searchParams.set('live_alerts','1');
                            url.searchParams.set('detail_id',latest.id);

                            const fresh=await fetch(url,{
                                credentials:'same-origin',
                                cache:'no-store',
                                headers:{Accept:'application/json'}
                            });

                            if(!fresh.ok)throw new Error(
                                'تمت المعالجة؛ تعذر تحديث البطاقة.'
                            );

                            const data=await fresh.json();

                            if(!data.ok||!data.incoming?.length){
                                throw new Error(
                                    'تمت المعالجة؛ افتح التفاصيل مجددًا.'
                                );
                            }

                            toast.remove();
                            notify(data.incoming);

                            if(!pending)schedule(0);

                        }catch(error){

                            resultBox.textContent=
                                error.message+
                                ' تحقق من الحالة قبل إعادة المحاولة.';

                            resultBox.style.color='#991b1b';

                            approve.disabled=true;
                            reject.disabled=true;
                        }
                    }

                    approve.onclick=async()=>{

                        if(!paymentActions.verify||
                           !checkbox.checked||
                           approve.disabled)return;

                        if(!await window.tishPosAsk(
                            'تأكيد وصول واعتماد مبلغ '+money(payment.amount)
                        ))return;

                        if(!checkbox.checked||approve.disabled)return;

                        processPayment('approve_qr_transfer');
                    };

                    reject.onclick=async()=>{

                        if(!paymentActions.reject||
                           reject.disabled)return;

                        const reason=await window.tishPosAskReason({
                            title:'سبب رفض التحويل',
                            accept:'رفض التحويل',
                            min:8,
                            max:500
                        });

                        if(reason===null||reject.disabled)return;

                        processPayment('reject_qr_transfer',reason);
                    };

                    if(paymentActions.verify){
                        panel.append(consent,approve);
                    }

                    if(paymentActions.reject){
                        panel.append(reject);
                    }

                    panel.appendChild(resultBox);
                }

                detail.appendChild(panel);
            }


toast.append(head,detail,approval,feedback,open);


            while(alerts.children.length>=3){
                alerts.firstElementChild.remove();
            }

            // A paid order is ready to accept: above those still waiting.
            if (latest.wallet_just_paid) alerts.prepend(toast);
            else alerts.appendChild(toast);

            
            // Keep the notification until dismissed or opened.
            }

        }

        
        // TISH-QR-DETAIL-OPEN-V3
        document.addEventListener('click',async event=>{
            
            // TISH-QR-CLICK-FIX-V6
            const button=event.target.closest('[data-tish-qr-detail]');


            if(!button||button.disabled)return;


            event.preventDefault();
            event.stopPropagation();

            button.disabled=true;


            const original=button.textContent;
            button.textContent='جاري التحميل...';

            try{
                const url=new URL(endpoint,location.origin);

                url.searchParams.set('location_id',branch);
                url.searchParams.set('live_alerts','1');

                url.searchParams.set(
                    'detail_id',
                    button.dataset.tishQrDetail
                );

                const response=await fetch(url,{
                    credentials:'same-origin',
                    cache:'no-store',
                    headers:{Accept:'application/json'}
                });

                if(!response.ok)throw new Error();

                const data=await response.json();

                if(!data.ok||!data.incoming?.length){
                    throw new Error();
                }

                notify(data.incoming);

            }catch(_){

                console.error('TISH QR details failed', _);
                window.tishPosNotice('تعذر تحميل تفاصيل الطلب. حاول مجددًا.');
            }finally
{
                button.disabled=false;
                button.textContent=original;
            }
        });

        function schedule(delay){

            clearTimeout(timer);
            if(!stopped)timer=setTimeout(poll,delay);
        }

        async function poll(){
            if(pending||stopped)return;
            pending=true;

            const controller=new AbortController();
            const timeout=setTimeout(()=>controller.abort(),8000);

            try{
                const url=new URL(endpoint,location.origin);

                url.searchParams.set('location_id',branch);
                url.searchParams.set('live_alerts','1');

                if(cursor!==null){
                    url.searchParams.set('after_id',String(cursor));
                }

                const response=await (window.tishPulse?.fetch || fetch)(url,{
                    headers:{Accept:'application/json'},
                    credentials:'same-origin',
                    cache:'no-store',
                    signal:controller.signal
                });

                if(response.status===401||response.status===403){
                    stopped=true;
                    return;
                }

                if(!response.ok)throw new Error('HTTP '+response.status);

                const data=await response.json();

                if(!data.ok||Number(data.location_id)!==Number(branch)){
                    throw new Error('Invalid response');
                }

                /* TISH-QR-RECENT-BADGE-V2893 */
                setQrCount(data.recent_qr_count);
                setOrderCount(data.open_orders_count);

                // TISH-QR-LIVE-DRAWER-V274
                document.dispatchEvent(
                    new CustomEvent('tish:qr-live-refresh')
                );

                if(cursor!==null && Array.isArray(data.incoming)){
                    qrAlarm.arrive(data.incoming, cursor);
                    notify(data.incoming);
                }

                cursor=Number(data.next_cursor)||0;
                try { sessionStorage.setItem(qrCursorKey,String(cursor)); } catch (_) {}

                // This does not create another polling timer.

                handleWalletPaid(data.wallet_paid)
                    .catch(error => console.warn('TISH wallet alert:', error));

                handleRetryAlerts(data.retry_alerts)
                    .catch(error => {
                        console.warn(
                            'TISH retry queue error',
                            error
                        );
                    });
                failures=0;

                alerts.dataset.connection='online';

            }catch(error){
                failures++;
                alerts.dataset.connection='offline';

                if(failures===1){
                    console.warn('POS live alerts connection interrupted');
                }

            }finally{
                pending=false;
                clearTimeout(timeout);

                // TISH-QR-POLL-3SEC-V1
                schedule(failures
                    ?Math.min(60000,10000*failures)
                    :3000);
            }
        }

        window.addEventListener('online',()=>{
            if(!pending)schedule(0);
        });

        document.addEventListener('visibilitychange',()=>{
            if(!document.hidden&&!pending)schedule(0);
        });

        schedule(0);
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',init,{once:true});
    }else{
        init();
    }
})();
</script>

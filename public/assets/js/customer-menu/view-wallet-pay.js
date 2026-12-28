/* Paying an order from a wallet. The server decides every step; this page only shows it. */
(() => {
    const data = {
        state: window.TishMenuData.wallet.state, status: window.TishMenuData.wallet.statusUrl,
        code: window.TishMenuData.wallet.codeUrl, charge: window.TishMenuData.wallet.chargeUrl,
        pickup: window.TishMenuData.wallet.pickupUrl, track: window.TishMenuData.wallet.trackUrl,
        currency: window.TishMenuData.wallet.currency,
    };
    const $ = id => document.getElementById(id);
    const t = text => window.CustomerMenuI18n.t(text);
    const latin = value => value.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
    const clock = seconds => Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    const sheet = $('walletSheet');
    let state = {}, shownAt = 0, busy = false, polling = 0, changingPhone = false, lastPhone = '';

    function say(message) {
        $('walletMessage').textContent = message ? t(message) : '';
        $('walletMessage').hidden = !message;
    }

    function show(next, focus = true) {
        if (next.step === 'closed') { window.location.replace(data.track); return; }
        const moved = state.step !== next.step || state.attempt !== next.attempt;
        state = next;
        shownAt = Date.now();
        if (next.step !== 'code') changingPhone = false;
        const step = changingPhone ? 'phone' : next.step;
        sheet.dataset.step = step;
        document.querySelectorAll('.wallet-step').forEach(part => { part.hidden = part.dataset.step !== step; });
        document.querySelectorAll('[data-phone-hint]').forEach(part => { part.textContent = next.phone_hint || ''; });
        $('walletAmount').textContent = Number(next.amount).toFixed(2) + ' ' + data.currency;
        $('walletPickup').hidden = !next.can_pay_on_pickup;
        say(next.message);
        if (moved && next.step === 'code') $('walletCode').value = '';
        tick();
        clearTimeout(polling);
        if (next.step === 'checking') polling = setTimeout(poll, 4000);
        if (focus && moved) {
            const part = document.querySelector(`.wallet-step[data-step="${step}"]`);
            (part.querySelector('.wallet-field') || part.querySelector('h2')).focus({preventScroll: true});
            sheet.scrollIntoView({block: 'nearest'});
        }
    }

    function tick() {
        if (state.step !== 'code') return;
        const passed = Math.floor((Date.now() - shownAt) / 1000);
        const left = Math.max(0, state.code_seconds - passed);
        const wait = Math.max(0, state.resend_seconds - passed);
        $('walletCodeLeft').textContent = clock(left);
        $('walletResendLeft').textContent = wait ? clock(wait) : '';
        $('walletResend').disabled = busy || wait > 0;
        if (!left && !busy) { state.step = 'expired'; poll(); }
    }

    async function ask(url, body) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 60000);
        try {
            const response = await fetch(url, {
                method: body ? 'POST' : 'GET', credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
                headers: {
                    Accept: 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: body ? JSON.stringify(body) : undefined,
            });
            const result = await response.json();
            if (!response.ok || !result.ok) throw Object.assign(new Error(result.message || ''), {status: response.status});
            return result;
        } finally {
            clearTimeout(timer);
        }
    }

    async function poll() {
        try { show(await ask(data.status)); }
        catch (_) { clearTimeout(polling); polling = setTimeout(poll, 6000); }
    }

    async function send(button, url, body) {
        if (busy) return null;
        busy = true;
        button.setAttribute('aria-busy', 'true');
        document.querySelectorAll('.wallet-step button').forEach(item => { item.disabled = true; });
        say('');
        let result = null, failure = null;
        try { result = await ask(url, body); } catch (error) { failure = error; }
        busy = false;
        button.removeAttribute('aria-busy');
        document.querySelectorAll('.wallet-step button').forEach(item => { item.disabled = false; });
        if (result) return result;

        // The answer is lost, not the request: look at what the server knows before anything else.
        try { show(await ask(data.status)); } catch (_) {}
        if (['phone', 'code'].includes(state.step)) say(failure.status === 419 ? 'انتهت صلاحية الصفحة. حدّث الصفحة وحاول مرة أخرى.'
            : failure.status === 429 ? 'محاولات كثيرة. انتظر دقيقة ثم جرّب.' : 'تعذر الاتصال. تأكد من الإنترنت وجرّب مرة ثانية.');
        tick();
        return null;
    }

    async function requestCode(button, phone) {
        const result = await send(button, data.code, {phone});
        if (!result) return;
        // A refused new number leaves the customer where they typed it.
        if (!result.refused) { changingPhone = false; lastPhone = phone; }
        show(result);
        if (result.refused) $('walletMessage').focus({preventScroll: true});
    }

    $('walletPhoneForm').addEventListener('submit', event => {
        event.preventDefault();
        const phone = latin($('walletPhone').value).replace(/[^\d+]/g, '');
        if (!/^(?:(?:\+|00)?97[02]0?|0)5\d{8}$/.test(phone)) {
            say('اكتب رقم جوال صحيح يبدأ بـ 05.');
            $('walletPhone').focus();
            return;
        }
        void requestCode(event.submitter || event.target.querySelector('[type=submit]'), phone);
    });

    $('walletCode').addEventListener('input', event => {
        const clean = latin(event.target.value).replace(/\D/g, '').slice(0, 8);
        if (clean !== event.target.value) event.target.value = clean;
    });

    $('walletCodeForm').addEventListener('submit', async event => {
        event.preventDefault();
        const code = $('walletCode').value;
        if (!/^\d{4,8}$/.test(code)) {
            say('اكتب الكود كما وصلك في الرسالة.');
            $('walletCode').focus();
            return;
        }
        const result = await send(event.submitter || event.target.querySelector('[type=submit]'), data.charge, {attempt: state.attempt, code});
        if (!result) return;
        show(result);
        if (result.refused) { $('walletCode').value = ''; $('walletCode').focus(); }
    });

    $('walletResend').addEventListener('click', event => {
        if (lastPhone) void requestCode(event.currentTarget, lastPhone);
        else changePhone();
    });

    function changePhone() {
        changingPhone = true;
        show(state, false);
        $('walletPhone').focus();
    }
    $('walletOtherPhone').addEventListener('click', changePhone);

    $('walletPickup').addEventListener('click', async event => {
        const result = await send(event.currentTarget, data.pickup, {});
        if (!result) return;
        if (result.changed) window.location.assign(data.track);
        else show(result);
    });

    setInterval(tick, 1000);
    // Coming back from the messages app, or by the back button: show what is true now.
    document.addEventListener('visibilitychange', () => { if (!document.hidden && !busy && state.step !== 'paid' && !changingPhone) poll(); });
    window.addEventListener('pageshow', event => { if (event.persisted) poll(); });
    show(data.state, false);
})();

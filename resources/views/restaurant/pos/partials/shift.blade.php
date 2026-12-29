{{-- Attendance and the cash shift, on one button. --}}
@php
    $shiftService = app(\App\Services\Restaurant\PosShiftService::class);
    $shift = $shiftService->state(auth()->user());
    $spends = $shiftService->maySpend(auth()->user()) ? $shiftService->spendingKinds() : collect();
@endphp
@if($shift['available'])
<button type="button" class="rb-btn rb-btn-light" id="rbShiftBtn" data-working="{{ $shift['working'] ? 1 : 0 }}"
    aria-haspopup="dialog">{{ $shift['working'] ? 'تسجيل انصراف' : 'تسجيل حضور' }}</button>

@if($spends->isNotEmpty())
<button type="button" class="rb-btn rb-btn-light" id="rbSpendBtn" aria-haspopup="dialog" @if(! $shift['may_spend']) hidden @endif>مصروف من الدرج</button>
<dialog id="rbSpend" class="rb-shift" dir="rtl" aria-labelledby="rbSpendTitle">
    <form method="dialog" data-confirm-bypass="1" novalidate>
        <header><h2 id="rbSpendTitle">مصروف من الدرج</h2><button type="button" data-spend-close aria-label="إغلاق">×</button></header>
        <p data-spend-text role="status" aria-live="polite"></p>
        <label><span>المبلغ</span><input type="number" name="amount" inputmode="decimal" min="0.01" step="0.01" autocomplete="off"></label>
        <label><span>نوع المصروف</span><select name="expense_category_id"><option value="">اختر</option>
            @foreach($spends as $kind)<option value="{{ $kind->id }}">{{ $kind->name }}</option>@endforeach
        </select></label>
        <label><span>ملاحظة (اختياري)</span><input type="text" name="description" maxlength="500" autocomplete="off"></label>
        <p data-spend-error role="alert" hidden></p>
        <button type="submit" data-spend-submit>تسجيل وخصم من الدرج</button>
    </form>
</dialog>
@endif

<dialog id="rbShift" class="rb-shift" dir="rtl" aria-labelledby="rbShiftTitle"
    data-url="{{ route('restaurant.pos.shift', [], false) }}"
    data-location="{{ $location->id }}" data-csrf="{{ csrf_token() }}">
    <form method="dialog" data-confirm-bypass="1" novalidate>
        <header><h2 id="rbShiftTitle"></h2><button type="button" data-shift-close aria-label="إغلاق">×</button></header>
        <p data-shift-text role="status" aria-live="polite"></p>
        <div data-shift-result hidden></div>
        <section data-shift-unpaid hidden>
            <strong></strong>
            <ul></ul>
            @if(\App\Support\PosPermissions::allows(auth()->user(), 'receipts.search'))
                <button type="button" data-shift-unpaid-open>عرض الفواتير وتحصيلها</button>
            @endif
        </section>
        <label data-shift-cash hidden><span></span>
            <input type="number" inputmode="decimal" min="0" step="0.01" autocomplete="off"></label>
        <label data-shift-note hidden><span>سبب الفرق في الصندوق</span>
            <textarea rows="2" maxlength="1000"></textarea></label>
        <p data-shift-error role="alert" hidden></p>
        <button type="submit" data-shift-submit></button>
    </form>
    @if(\App\Support\TishCashierMode::applies(auth()->user()))
        <form method="POST" action="{{ route('logout') }}" data-shift-logout data-confirm-bypass="1" hidden>
            @csrf
            <button type="submit">تسجيل الخروج ليدخل الكاشير التالي</button>
        </form>
    @endif
</dialog>

<style>
#rbShiftBtn[data-working="0"]{background:#16803c!important;border-color:#16803c!important;color:#fff!important}
.rb-shift{width:min(440px,94vw);max-height:92vh;margin:auto;padding:0;border:0;border-radius:16px;background:#fff;color:#2b1119;overflow:auto;box-shadow:0 24px 80px #0006}
.rb-shift::backdrop{background:rgba(27,14,24,.55)}
.rb-shift form{display:grid;gap:12px;padding:18px}
.rb-shift [hidden]{display:none!important}
.rb-shift header{display:flex;align-items:center;justify-content:space-between}
.rb-shift h2{margin:0;font-size:19px}
.rb-shift p{margin:0;font-size:13px;line-height:1.7}
.rb-shift header button{width:42px;height:42px;border:1px solid #e6d3da;border-radius:10px;background:#fff;color:inherit;font-size:22px;cursor:pointer}
.rb-shift label{display:grid;gap:6px;font-size:13px;font-weight:800}
.rb-shift input,.rb-shift select,.rb-shift textarea{width:100%;min-height:48px;padding:10px 12px;border:1px solid #d9bfc9;border-radius:10px;background:#fff;color:inherit;font:inherit;font-size:17px}
.rb-shift textarea{font-size:14px}
.rb-shift section{display:grid;gap:8px;padding:12px;border:1px solid #f0cf9a;border-radius:12px;background:#fff7e8;font-size:13px}
.rb-shift ul{display:grid;gap:6px;max-height:190px;margin:0;padding:0;overflow:auto;list-style:none}
.rb-shift li{display:flex;justify-content:space-between;gap:10px}
.rb-shift li b{white-space:nowrap}
.rb-shift li small{display:block;color:#7c5b66}
.rb-shift [data-shift-result]{display:grid;gap:4px;padding:12px;border-radius:12px;background:#eef8f0;font-size:14px;font-weight:800}
.rb-shift [data-shift-error],.rb-shift [data-spend-error]{color:#b42336;font-weight:800}
.rb-shift section button,.rb-shift [data-shift-logout] button{min-height:44px;border:1px solid #d9bfc9;border-radius:10px;background:#fff;color:#8c1238;font:inherit;font-weight:800;cursor:pointer}
.rb-shift [data-shift-submit],.rb-shift [data-spend-submit]{min-height:50px;border:0;border-radius:12px;background:#16803c;color:#fff;font:inherit;font-size:16px;font-weight:900;cursor:pointer}
.rb-shift [data-shift-submit][data-ends]{background:#b5173f}
.rb-shift button:disabled{opacity:.55;cursor:wait}
.rb-shift [data-shift-logout]{padding-top:0}
</style>

<script>
(() => {
    const button = document.getElementById('rbShiftBtn');
    const dialog = document.getElementById('rbShift');
    // Out of the tools bar, which hides and moves its children on small screens.
    document.body.append(dialog);
    const $ = name => dialog.querySelector(`[data-shift-${name}]`);
    const form = dialog.querySelector('form');
    const cash = $('cash').querySelector('input');
    const note = $('note').querySelector('textarea');
    const money = value => `₪${Number(value).toFixed(2)}`;
    const spendButton = document.getElementById('rbSpendBtn');
    let state = null, unpaid = null, busy = false, finished = false;

    async function ask(path = '', body = null) {
        const url = new URL(dialog.dataset.url + path, location.origin);
        if (!body) url.searchParams.set('location_id', dialog.dataset.location);
        const response = await fetch(url, {
            method: body ? 'POST' : 'GET', credentials: 'same-origin', cache: 'no-store',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': dialog.dataset.csrf},
            body: body && JSON.stringify({location_id: Number(dialog.dataset.location), ...body}),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const problem = new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر الاتصال. حاول مرة أخرى.');
            problem.fields = data.errors || {};
            throw problem;
        }
        state = data.state;
        unpaid = data.unpaid;
        button.dataset.working = state.working ? 1 : 0;
        button.textContent = state.working ? 'تسجيل انصراف' : 'تسجيل حضور';
        if (spendButton) spendButton.hidden = !state.may_spend;
        return data;
    }

    function fail(message) {
        $('error').textContent = message;
        $('error').hidden = !message;
    }

    function showUnpaid() {
        $('unpaid').hidden = !unpaid.count;
        $('unpaid').querySelector('strong').textContent =
            `فواتير غير مدفوعة في الفرع: ${unpaid.count} — ${money(unpaid.total)}`;
        $('unpaid').querySelector('ul').replaceChildren(...unpaid.orders.map(order => {
            const row = document.createElement('li'), name = document.createElement('span'),
                by = document.createElement('small'), left = document.createElement('b');
            name.textContent = `${order.number} · ${order.name}`;
            by.textContent = `الكاشير: ${order.cashier || '—'}`;
            left.textContent = money(order.remaining);
            name.append(by);
            row.append(name, left);
            return row;
        }));
        if (unpaid.count > unpaid.orders.length) {
            const more = document.createElement('li');
            more.textContent = `و${unpaid.count - unpaid.orders.length} فاتورة أقدم`;
            $('unpaid').querySelector('ul').append(more);
        }
    }

    function draw() {
        const ends = state.working;
        dialog.querySelector('h2').textContent = ends ? 'تسجيل انصراف' : 'تسجيل حضور';
        $('text').textContent = ends
            ? `بدأ دوامك ${state.since}.${unpaid.count ? ' الفواتير غير المدفوعة تنتقل للكاشير التالي.' : ''}${state.spent > 0 ? ` خرجت من درجك مصروفات بقيمة ${money(state.spent)}، وهي محسوبة.` : ''}`
            : 'يُسجَّل وقت حضورك الآن وتبدأ ورديتك.';
        const asks = ends ? state.asks_closing : state.asks_opening;
        $('cash').hidden = !asks;
        $('cash').querySelector('span').textContent = ends ? 'النقد الموجود في الصندوق الآن' : 'النقد في الصندوق عند البداية';
        $('submit').hidden = false;
        $('submit').textContent = ends ? 'تسليم وتسجيل الانصراف' : 'تسجيل الحضور';
        $('submit').toggleAttribute('data-ends', ends);
        showUnpaid();
        if (asks) cash.focus();
    }

    async function openShift() {
        if (dialog.open) return;
        finished = false;
        cash.value = note.value = '';
        fail('');
        for (const name of ['cash', 'note', 'unpaid', 'result', 'submit']) $(name).hidden = true;
        if ($('logout')) $('logout').hidden = true;
        dialog.querySelector('h2').textContent = button.textContent;
        $('text').textContent = 'جار التحميل...';
        dialog.showModal();
        try { await ask(); draw(); } catch (error) { $('text').textContent = ''; fail(error.message); }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !state || finished) return;
        const ends = state.working;
        if (!$('cash').hidden && cash.value === '') { fail('اكتب المبلغ، أو 0.'); cash.focus(); return; }
        busy = $('submit').disabled = true;
        fail('');
        try {
            const data = await ask(ends ? '/end' : '/start', ends
                ? {actual_cash: $('cash').hidden ? null : cash.value, closing_note: note.value, unpaid_seen: unpaid.count}
                : {opening_balance: $('cash').hidden ? null : cash.value});
            finished = true;
            for (const name of ['cash', 'note', 'submit']) $(name).hidden = true;
            $('text').textContent = '';
            const lines = [...data.messages];
            if (data.closed) {
                if (data.closed.expenses > 0) lines.push(`مصروفات من الدرج ${money(data.closed.expenses)}`);
                lines.push(`المتوقع ${money(data.closed.expected)} — الموجود ${money(data.closed.actual)}`);
                if (Math.abs(data.closed.variance) > 0.004)
                    lines.push(`${data.closed.variance > 0 ? 'زيادة' : 'عجز'} ${money(Math.abs(data.closed.variance))}`);
            }
            $('result').replaceChildren(...lines.map(text => Object.assign(document.createElement('span'), {textContent: text})));
            $('result').hidden = false;
            showUnpaid();
            if (ends && $('logout')) $('logout').hidden = false;
        } catch (error) {
            if (error.fields?.closing_note) { $('note').hidden = false; note.focus(); }
            if (error.fields?.unpaid) await ask().then(showUnpaid).catch(() => {});
            fail(error.message);
        } finally {
            busy = $('submit').disabled = false;
        }
    });

    // Cashier shortcuts and the barcode scanner stay out of this window.
    dialog.addEventListener('keydown', event => event.stopPropagation());
    dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    $('close').addEventListener('click', () => { if (!busy) dialog.close(); });
    $('unpaid-open')?.addEventListener('click', () => {
        dialog.close();
        window.dispatchEvent(new CustomEvent('tish:show-unpaid'));
    });
    button.addEventListener('click', openShift);

    if (!spendButton) return;
    const spend = document.getElementById('rbSpend');
    document.body.append(spend);
    const spendForm = spend.querySelector('form'), field = name => spendForm.elements.namedItem(name);
    const say = message => {
        const line = spend.querySelector('[data-spend-error]');
        line.textContent = message;
        line.hidden = !message;
    };
    // The same key until it is saved, so a repeated press or a lost answer takes the money out once.
    let key = null;
    const newKey = () => crypto.randomUUID ? crypto.randomUUID()
        : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c => (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16));

    spendButton.addEventListener('click', () => {
        if (spend.open) return;
        spendForm.reset();
        key = newKey();
        say('');
        spend.querySelector('[data-spend-text]').textContent = 'يُخصم من ورديتك، ويُرسل إلى المدير.';
        spend.showModal();
        field('amount').focus();
    });
    spendForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        if (!(Number(field('amount').value) > 0)) { say('اكتب المبلغ.'); field('amount').focus(); return; }
        if (!field('expense_category_id').value) { say('اختر نوع المصروف.'); field('expense_category_id').focus(); return; }
        const send = spend.querySelector('[data-spend-submit]');
        busy = send.disabled = true;
        say('');
        try {
            const data = await ask('/expense', {amount: field('amount').value, expense_category_id: Number(field('expense_category_id').value),
                description: field('description').value, request_key: key});
            spendForm.reset();
            key = newKey();
            spend.querySelector('[data-spend-text]').textContent = `${data.message} مجموع مصروفات ورديتك ${money(state.spent)}.`;
        } catch (error) {
            say(error.message);
        } finally {
            busy = send.disabled = false;
        }
    });
    spendForm.addEventListener('input', () => say(''));
    spend.addEventListener('keydown', event => event.stopPropagation());
    spend.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    spend.querySelector('[data-spend-close]').addEventListener('click', () => { if (!busy) spend.close(); });
})();
</script>
@endif

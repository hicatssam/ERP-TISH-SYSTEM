{{-- A manager corrects an invoice the customer already paid. Opened by [data-correct-url]. --}}
@if(\App\Services\Restaurant\PaidInvoiceCorrectionService::allows(auth()->user()))
<dialog id="rbCorrect" class="rb-correct" dir="rtl" aria-labelledby="rbCorrectTitle"
    data-location="{{ $location->id }}" data-csrf="{{ csrf_token() }}"
    data-catalog="{{ route('restaurant.pos.catalog', [], false) }}">
    <form method="dialog" data-confirm-bypass="1" novalidate>
        <header>
            <div><h2 id="rbCorrectTitle">تصحيح الفاتورة</h2><small data-c="about"></small></div>
            <button type="button" data-c="close" aria-label="إغلاق">×</button>
        </header>
        <p data-c="status" role="status" aria-live="polite"></p>

        <div data-c="body" class="rb-correct-body" hidden>
            <section>
                <h3>الأصناف</h3>
                <ul data-c="items"></ul>
                <input type="search" data-c="search" placeholder="أضف صنفًا ناقصًا: اكتب اسمه" autocomplete="off" aria-label="البحث عن صنف لإضافته">
                <div data-c="found" class="rb-correct-found" hidden></div>
                <div data-c="options" class="rb-correct-options" hidden></div>
                <fieldset data-c="made" hidden>
                    <legend>الكمية المحذوفة</legend>
                    <label><input type="radio" name="rbCorrectMade" value="1"> سُجّلت بالخطأ ولم تُحضّر — ترجع موادها للمخزون</label>
                    <label><input type="radio" name="rbCorrectMade" value="0"> حُضّرت فعلًا — تبقى موادها مستهلكة</label>
                </fieldset>
            </section>

            <section data-c="discountBox">
                <h3>الخصم</h3>
                <div class="rb-correct-pair">
                    <select data-c="discountType" aria-label="نوع الخصم">
                        <option value="none">بدون خصم</option>
                        <option value="fixed">مبلغ ₪</option>
                        <option value="percentage">نسبة %</option>
                    </select>
                    <input type="number" data-c="discountValue" min="0" step="0.01" inputmode="decimal" aria-label="قيمة الخصم">
                </div>
            </section>

            <section>
                <h3>كيف دفع الزبون فعلًا؟</h3>
                <div data-c="payments" class="rb-correct-lines"></div>
            </section>

            <section class="rb-correct-result" data-c="result" data-kind="same">
                <div><span>كانت <b data-c="before"></b></span><span>أصبحت <b data-c="after"></b></span></div>
                <strong data-c="difference"></strong>
                <fieldset data-c="settle" hidden>
                    <label><input type="radio" name="rbCorrectSettle" value="collect"> دفع الفرق الآن</label>
                    <label><input type="radio" name="rbCorrectSettle" value="leave"> غادر الزبون — يبقى غير مدفوع</label>
                </fieldset>
                <label data-c="settleVia" hidden><span></span><select></select></label>
            </section>

            <label data-c="drawer" hidden><span>النقد من أي صندوق؟</span><select></select></label>

            <section>
                <h3>سبب التصحيح</h3>
                <div class="rb-correct-chips" data-c="chips">
                    @foreach(['خطأ في الكمية', 'صنف مسجّل بالخطأ', 'صنف ناقص', 'طريقة الدفع خاطئة', 'خصم منسي'] as $why)
                        <button type="button">{{ $why }}</button>
                    @endforeach
                </div>
                <input type="text" data-c="reason" maxlength="400" autocomplete="off" aria-label="سبب التصحيح" placeholder="اختر سببًا أو اكتبه">
            </section>

            <details data-c="log" hidden><summary>تصحيحات سابقة</summary><ul></ul></details>
        </div>

        <div data-c="done" class="rb-correct-done" hidden></div>
        <footer>
            <p data-c="error" role="alert" hidden></p>
            <button type="submit" data-c="save" hidden>احفظ التصحيح</button>
        </footer>
    </form>
</dialog>

<style>
.rb-correct{width:min(620px,96vw);max-height:94vh;margin:auto;padding:0;border:0;border-radius:16px;background:#fff;color:#2b1119;overflow:auto;box-shadow:0 24px 80px #0006}
.rb-correct::backdrop{background:rgba(27,14,24,.55)}
.rb-correct [hidden]{display:none!important}
.rb-correct form{display:grid;gap:12px;padding:16px}
.rb-correct header{display:flex;align-items:center;justify-content:space-between;gap:10px}
.rb-correct h2{margin:0;font-size:19px}
.rb-correct h3{margin:0;font-size:14px}
.rb-correct small{color:#7c5b66;font-size:12px}
.rb-correct p{margin:0;font-size:13px}
.rb-correct-body{display:grid;gap:12px}
.rb-correct section{display:grid;gap:8px;padding:12px;border:1px solid #ecdde3;border-radius:12px}
.rb-correct ul{display:grid;gap:8px;margin:0;padding:0;list-style:none}
.rb-correct li{display:flex;align-items:center;gap:8px}
.rb-correct li>div:first-child{flex:1;min-width:0;font-size:14px;font-weight:700;overflow-wrap:anywhere}
.rb-correct li small{display:block;font-weight:400}
.rb-correct li[data-gone] >div:first-child{color:#9b8790;text-decoration:line-through}
.rb-correct li[data-new] >div:first-child{color:#16803c}
.rb-correct button{min-height:44px;border:1px solid #d9bfc9;border-radius:10px;background:#fff;color:inherit;font:inherit;font-weight:800;cursor:pointer}
.rb-correct header button,.rb-correct-step button{width:44px;font-size:20px}
.rb-correct-step{display:flex;align-items:center;gap:4px}
.rb-correct-step output{min-width:38px;font-weight:900;text-align:center}
.rb-correct input:not([type=radio]):not([type=checkbox]),.rb-correct select{width:100%;min-width:0;min-height:44px;padding:8px 10px;border:1px solid #d9bfc9;border-radius:10px;background:#fff;color:inherit;font:inherit;font-size:16px}
.rb-correct-pair{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.rb-correct-lines,.rb-correct-found{display:grid;gap:8px}
.rb-correct-lines label{display:grid;grid-template-columns:auto 1fr;align-items:center;gap:10px;font-weight:800}
.rb-correct-found{max-height:220px;overflow:auto}
.rb-correct-found button{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 12px;text-align:start}
.rb-correct-options{display:grid;gap:8px;padding:10px;border-radius:10px;background:#faf5f6}
.rb-correct fieldset{display:grid;gap:4px;min-width:0;margin:0;padding:8px 10px;border:1px solid #f0cf9a;border-radius:10px;background:#fff7e8}
.rb-correct legend{font-size:12px;font-weight:800}
.rb-correct fieldset label{display:flex;align-items:center;gap:8px;min-height:36px;font-size:13px}
.rb-correct [type=radio],.rb-correct [type=checkbox]{flex:none;width:20px;height:20px;margin:0}
.rb-correct [data-c=settleVia],.rb-correct [data-c=drawer]{display:grid;gap:6px;font-size:13px;font-weight:800}
.rb-correct-result{background:#f6f3f4}
.rb-correct-result>div{display:flex;justify-content:space-between;gap:10px;font-size:13px}
.rb-correct-result strong{font-size:20px;text-align:center}
.rb-correct-result[data-kind=back]{border-color:#e7b0b0;background:#fdf1f1}
.rb-correct-result[data-kind=short]{border-color:#f0cf9a;background:#fff7e8}
.rb-correct-chips{display:flex;flex-wrap:wrap;gap:6px}
.rb-correct-chips button{min-height:38px;padding:4px 12px;border-radius:99px;font-size:12px}
.rb-correct details{font-size:12px}
.rb-correct details li{display:block;margin-top:6px}
.rb-correct-done{display:grid;gap:8px;padding:14px;border-radius:12px;background:#eef8f0;font-size:15px;font-weight:800}
.rb-correct-done a{display:grid;place-items:center;min-height:46px;border-radius:10px;background:#8c1238;color:#fff;text-decoration:none}
.rb-correct footer{position:sticky;bottom:0;display:grid;gap:8px;margin:0 -16px -16px;padding:10px 16px 16px;background:#fff}
.rb-correct [data-c=error]{color:#b42336;font-weight:800}
.rb-correct [data-c=save]{min-height:50px;border:0;border-radius:12px;background:#16803c;color:#fff;font-size:16px}
.rb-correct button:disabled{opacity:.55;cursor:not-allowed}
</style>

<script>
(() => {
    const dialog = document.getElementById('rbCorrect');
    const $ = Object.fromEntries([...dialog.querySelectorAll('[data-c]')].map(node => [node.dataset.c, node]));
    const picked = name => dialog.querySelector(`[name="${name}"]:checked`)?.value ?? null;
    const money = value => `₪${Number(value).toFixed(2)}`;
    const make = (tag, props = {}, ...children) => {
        const node = Object.assign(document.createElement(tag), props);
        node.append(...children);
        return node;
    };
    let url = '', invoice = null, lines = [], totals = null, busy = false, checking = false;
    let checkRun = 0, checkTimer = 0, searchRun = 0, searchTimer = 0, attempt = {body: '', key: ''};

    async function ask(target, body = null) {
        const response = await fetch(target, {
            method: body ? 'POST' : 'GET', credentials: 'same-origin', cache: 'no-store',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': dialog.dataset.csrf},
            body: body && JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر الاتصال. حاول مرة أخرى.');
        return data;
    }

    function fail(message = '') {
        $.error.textContent = message;
        $.error.hidden = !message;
    }

    const lowered = () => lines.some(line => line.id && line.quantity < line.was);
    const movedPayments = () => [...$.payments.querySelectorAll('select')]
        .filter(select => select.value !== select.dataset.was)
        .map(select => ({id: Number(select.dataset.id), via: select.value}));

    /** Only what differs from the saved invoice. */
    function changes() {
        const body = {revision: invoice.revision};
        const items = lines.filter(line => line.id && line.quantity !== line.was).map(({id, quantity}) => ({id, quantity}));
        const add = lines.filter(line => !line.id && line.quantity > 0).map(line => ({...line.product, quantity: line.quantity}));
        const type = $.discountType.value;
        const value = type === 'none' ? 0 : Number($.discountValue.value || 0);
        if (items.length) body.items = items;
        if (add.length) body.add = add;
        if (type !== invoice.discount.type || value !== invoice.discount.value) body.discount = {type, value};
        return body;
    }

    function drawItems() {
        $.items.replaceChildren(...lines.map(line => {
            const output = make('output', {textContent: String(line.quantity)});
            const step = by => {
                line.quantity = Math.max(0, Math.round((line.quantity + by) * 1000) / 1000);
                if (!line.id && !line.quantity) lines.splice(lines.indexOf(line), 1);
                drawItems();
                check();
            };
            const button = (text, label, by) => {
                const node = make('button', {type: 'button', textContent: text});
                node.setAttribute('aria-label', `${label} ${line.name}`);
                node.addEventListener('click', () => step(by));
                return node;
            };
            const row = make('li', {},
                make('div', {}, line.name, make('small', {textContent: [line.extras, money(line.price)].filter(Boolean).join(' · ')})),
                make('div', {className: 'rb-correct-step'}, button('−', 'إنقاص', -1), output, button('+', 'زيادة', 1)));
            row.toggleAttribute('data-gone', line.quantity === 0);
            row.toggleAttribute('data-new', !line.id);
            return row;
        }));
        $.made.hidden = !lowered();
    }

    function options(select, list, chosen) {
        select.replaceChildren(...list.map(row => make('option', {value: row.via ?? row.id, textContent: row.name})));
        if (chosen !== undefined && list.some(row => String(row.via ?? row.id) === String(chosen))) select.value = chosen;
    }

    function drawResult() {
        const back = totals?.give_back > 0, short = totals?.short > 0;
        $.before.textContent = money(invoice.total);
        $.after.textContent = totals ? money(totals.total) : '…';
        $.result.dataset.kind = back ? 'back' : short ? 'short' : 'same';
        $.difference.textContent = back ? `أعِد إلى الزبون ${money(totals.give_back)}`
            : short ? `ناقص ${money(totals.short)}` : totals ? 'لا فرق في المبلغ' : 'جار الحساب…';
        $.settle.hidden = !short;
        const collects = short && picked('rbCorrectSettle') === 'collect';
        $.settleVia.hidden = !back && !collects;
        const via = $.settleVia.querySelector('select');
        const list = invoice.methods.filter(method => !back || method.pays_out);
        const kind = back ? 'back' : 'collect';
        if (via.dataset.kind !== kind) {
            via.dataset.kind = kind;
            options(via, list, (list.find(method => method.via === invoice.payments[0]?.via) || list.find(method => method.cash) || {}).via);
        }
        $.settleVia.querySelector('span').textContent = back ? 'كيف أُعيد المبلغ؟' : 'كيف دفع الفرق؟';

        const cash = key => invoice.methods.some(method => method.via === key && method.cash);
        const usesCash = (!$.settleVia.hidden && cash(via.value)) || movedPayments().some(row =>
            cash(row.via) || cash(invoice.payments.find(payment => payment.id === row.id).via));
        $.drawer.hidden = !usesCash || invoice.drawers.length < 2;

        const changed = Object.keys(changes()).length > 1 || movedPayments().length > 0;
        $.save.disabled = busy || checking || !totals || !changed;
        $.save.textContent = changed && (back || short) ? `احفظ — ${$.difference.textContent}` : 'احفظ التصحيح';
    }

    /** The server works out the new total with the same code that saves it. */
    function check() {
        clearTimeout(checkTimer);
        const run = ++checkRun;
        fail();
        if (Object.keys(changes()).length === 1) {
            checking = false;
            totals = {total: invoice.total, paid: invoice.paid, give_back: 0,
                short: Math.max(0, Math.round((invoice.total - invoice.paid) * 100) / 100)};
            return drawResult();
        }
        totals = null;
        checking = true;
        drawResult();
        checkTimer = setTimeout(async () => {
            try {
                const data = await ask(url, {...changes(), preview: true});
                if (run !== checkRun) return;
                totals = data;
            } catch (error) {
                if (run !== checkRun) return;
                $.difference.textContent = '';
                fail(error.message);
            }
            checking = false;
            if (totals) drawResult();
        }, 250);
    }

    async function open(target) {
        if (dialog.open) return;
        url = new URL(target, location.origin);
        invoice = totals = null;
        lines = [];
        attempt = {body: '', key: ''};
        fail();
        for (const node of [$.body, $.done, $.save, $.found, $.options]) node.hidden = true;
        $.about.textContent = $.search.value = $.reason.value = '';
        dialog.querySelectorAll('[type=radio]').forEach(input => { input.checked = false; });
        $.status.textContent = 'جار التحميل...';
        dialog.showModal();
        try {
            invoice = await ask(url);
        } catch (error) {
            fail(error.message);
            return;
        } finally {
            $.status.textContent = '';
        }
        lines = invoice.items.map(item => ({...item, was: item.quantity}));
        $.about.textContent = [invoice.number, invoice.customer, invoice.issued_at].filter(Boolean).join(' · ');
        $.discountBox.hidden = !invoice.can_discount;
        $.discountType.value = invoice.discount.value > 0 ? invoice.discount.type : 'none';
        invoice.discount.type = $.discountType.value;
        $.discountValue.value = invoice.discount.value || '';
        $.discountValue.disabled = invoice.discount.type === 'none';
        $.payments.replaceChildren(...invoice.payments.map(payment => {
            const select = make('select');
            // A method that was switched off later is still what this payment says.
            const known = invoice.methods.some(method => method.via === payment.via);
            options(select, known ? invoice.methods : [{via: payment.via, name: payment.name}, ...invoice.methods], payment.via);
            Object.assign(select.dataset, {id: payment.id, was: payment.via});
            select.addEventListener('change', drawResult);
            return make('label', {}, make('span', {textContent: money(payment.amount)}), select);
        }));
        $.settleVia.querySelector('select').dataset.kind = '';
        options($.drawer.querySelector('select'), invoice.drawers, invoice.drawer);
        $.log.hidden = !invoice.log.length;
        $.log.querySelector('ul').replaceChildren(...invoice.log.map(row => make('li', {
            textContent: `${row.at} — ${row.by || ''}: ${money(row.before)} ← ${money(row.after)} — ${row.reason}`})));
        $.body.hidden = $.save.hidden = false;
        drawItems();
        check();
    }

    function addLine(product, variant = null, modifiers = []) {
        const price = Number(variant ? variant.price : product.price)
            + modifiers.reduce((sum, modifier) => sum + Number(modifier.price_delta), 0);
        lines.push({
            name: variant ? `${product.name} — ${variant.name}` : product.name,
            extras: modifiers.map(modifier => modifier.name).join('، '), price, quantity: 1,
            product: {product_id: product.id, product_variant_id: variant?.id ?? null,
                modifiers: modifiers.map(modifier => ({modifier_id: modifier.id, quantity: 1}))},
        });
        $.search.value = '';
        $.found.hidden = $.options.hidden = true;
        drawItems();
        check();
    }

    function chooseOptions(product) {
        $.found.hidden = true;
        const variantId = () => Number($.options.querySelector('[name="rbCorrectVariant"]:checked')?.value) || null;
        const groupsBox = make('div', {className: 'rb-correct-lines'});
        const groups = () => product.modifier_groups.filter(group => !group.product_variant_id || group.product_variant_id === variantId());
        const pick = (type, name, value, text, price, checked) => make('label', {},
            make('input', {type, name, value, checked}), `${text}${price ? ` (${money(price)})` : ''}`);
        const drawGroups = () => groupsBox.replaceChildren(...groups().map(group => {
            const box = make('fieldset', {}, make('legend', {textContent: group.name + (group.is_required ? ' *' : '')}),
                ...group.modifiers.map(modifier => pick(group.selection_type === 'single' ? 'radio' : 'checkbox',
                    `rbCorrectGroup${group.id}`, modifier.id, modifier.name, modifier.price_delta, modifier.is_default)));
            box.dataset.group = group.id;
            return box;
        }));
        const variants = product.requires_variant ? [make('fieldset', {}, make('legend', {textContent: 'الحجم *'}),
            ...product.variants.map(variant => pick('radio', 'rbCorrectVariant', variant.id, variant.name, variant.price, variant.is_default)))] : [];
        variants[0]?.addEventListener('change', drawGroups);
        const add = make('button', {type: 'button', textContent: 'إضافة للفاتورة'});
        add.addEventListener('click', () => {
            const variant = product.variants.find(row => row.id === variantId()) || null;
            if (product.requires_variant && !variant) return fail('اختر الحجم أولًا.');
            const modifiers = [];
            for (const group of groups()) {
                const ids = [...groupsBox.querySelectorAll(`[data-group="${group.id}"] :checked`)].map(input => Number(input.value));
                const least = Math.max(Number(group.min_selections || 0), group.is_required ? 1 : 0);
                const most = group.selection_type === 'single' ? 1 : group.max_selections ?? Infinity;
                if (ids.length < least || ids.length > most) return fail(`راجع خيارات ${group.name}.`);
                modifiers.push(...group.modifiers.filter(modifier => ids.includes(modifier.id)));
            }
            addLine(product, variant, modifiers);
        });
        $.options.replaceChildren(make('strong', {textContent: product.name}), ...variants, groupsBox, add);
        $.options.hidden = false;
        drawGroups();
    }

    $.search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        const run = ++searchRun, term = $.search.value.trim();
        $.options.hidden = true;
        if (term.length < 2) { $.found.hidden = true; return; }
        searchTimer = setTimeout(async () => {
            const target = new URL(dialog.dataset.catalog, location.origin);
            target.searchParams.set('location_id', dialog.dataset.location);
            target.searchParams.set('q', term);
            let products = [];
            try { products = (await ask(target)).products; } catch (error) { fail(error.message); }
            if (run !== searchRun) return;
            $.found.replaceChildren(...products.slice(0, 12).map(product => {
                const button = make('button', {type: 'button'}, make('span', {textContent: product.name}), make('b', {textContent: money(product.price)}));
                button.addEventListener('click', () => product.requires_variant || product.modifier_groups.length
                    ? chooseOptions(product) : addLine(product));
                return button;
            }));
            if (!products.length) $.found.textContent = 'لا يوجد صنف بهذا الاسم.';
            $.found.hidden = false;
        }, 250);
    });

    $.discountType.addEventListener('change', () => {
        $.discountValue.disabled = $.discountType.value === 'none';
        if ($.discountValue.disabled) $.discountValue.value = '';
        else $.discountValue.focus();
        check();
    });
    $.discountValue.addEventListener('input', check);
    $.settle.addEventListener('change', drawResult);
    $.settleVia.addEventListener('change', drawResult);
    $.chips.addEventListener('click', event => {
        const chip = event.target.closest('button');
        if (chip) $.reason.value = chip.textContent.trim();
    });

    dialog.querySelector('form').addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || checking || !totals || $.save.hidden || $.save.disabled) return;
        const problem = lowered() && picked('rbCorrectMade') === null ? 'حدد: هل الكمية المحذوفة حُضّرت أم سُجّلت بالخطأ؟'
            : totals.short > 0 && !picked('rbCorrectSettle') ? 'حدد: هل دفع الزبون الفرق أم يبقى غير مدفوع؟'
            : $.reason.value.trim().length < 5 ? 'اكتب سبب التصحيح.' : '';
        fail(problem);
        if (problem) return;

        const body = {
            ...changes(), payments: movedPayments(), reason: $.reason.value.trim(),
            restock: lowered() ? picked('rbCorrectMade') === '1' : false, expected_total: totals.total,
            settle: totals.short > 0 ? picked('rbCorrectSettle') : null,
            settle_via: $.settleVia.hidden ? null : $.settleVia.querySelector('select').value,
            drawer: $.drawer.hidden ? null : Number($.drawer.querySelector('select').value),
        };
        // The same attempt keeps its key, so a lost answer never corrects twice.
        const text = JSON.stringify(body);
        if (attempt.body !== text) attempt = {body: text, key: crypto.randomUUID()};
        busy = $.save.disabled = true;
        try {
            const data = await ask(url, {...body, key: attempt.key});
            $.body.hidden = $.save.hidden = true;
            const say = [`تم تصحيح الفاتورة. الإجمالي ${money(data.total)}`];
            if (data.refunded > 0) say.push(`أعِد إلى الزبون ${money(data.refunded)}`);
            if (data.collected > 0) say.push(`استلم من الزبون ${money(data.collected)}`);
            if (data.remaining > 0) say.push(`يبقى غير مدفوع ${money(data.remaining)}`);
            const print = make('a', {href: data.print_url, textContent: 'طباعة الفاتورة المصححة'});
            print.dataset.posPrint = '1';
            $.done.replaceChildren(...say.map(line => make('span', {textContent: line})), print);
            $.done.hidden = false;
            window.dispatchEvent(new CustomEvent('tish:order-collected', {detail: {}}));
        } catch (error) {
            fail(error.message);
        } finally {
            busy = $.save.disabled = false;
        }
    });

    // Cashier shortcuts and the barcode scanner stay out of this window.
    dialog.addEventListener('keydown', event => {
        event.stopPropagation();
        if (event.key === 'Enter' && event.target.matches('input')) event.preventDefault();
    });
    dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
    $.close.addEventListener('click', () => { if (!busy) dialog.close(); });
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-correct-url]');
        if (button) open(button.dataset.correctUrl);
    });
})();
</script>
@endif

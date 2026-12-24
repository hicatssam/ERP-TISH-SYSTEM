
(function () {
    'use strict';

    function boot() {
        const root = document.getElementById('tishPosTableStripV1');
        const select = document.getElementById('rbTableSelect');
        const shortcuts = document.querySelector('.rb-v6-shortcuts');

        if (!root || !select) return;

        const list = root.querySelector('[data-strip-list]');
        const status = root.querySelector('[data-strip-status]');
        const refresh = root.querySelector('[data-strip-refresh]');
        const locationId = Number(root.dataset.location);

        let loading = false;
        let busy = false;

        async function feed(id = null, withItems = false) {
            const url = new URL(root.dataset.feed, location.href);

            if (id !== null) {
                url.searchParams.set('table_id', String(id));
            }

            if (withItems) {
                url.searchParams.set('with_items', '1');
            }

            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 12000);

            try {
                const response = await fetch(url, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: controller.signal,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error('تعذر تحميل الطاولات');
                }

                const data = await response.json();

                if (Number(data.location_id) !== locationId ||
                    !Array.isArray(data.tables)) {
                    throw new Error('بيانات الفرع غير متطابقة');
                }

                return data.tables;
            } finally {
                clearTimeout(timeout);
            }
        }

        function markSelected() {
            list.querySelectorAll('[data-table-id]').forEach(button => {
                const selected =
                    String(button.dataset.tableId) === (viewedTable || String(select.value));

                button.classList.toggle('selected', selected);
                button.setAttribute('aria-pressed', String(selected));
            });
        }


        let viewedTable = null;
        let viewedAccount = null;
        let routingProduct = false;


        // TISH-V12-PRODUCT-SYNC

        const tishV12Events = new Map();


        // TISH-V12-INVOICE-TARGET

        let tishV12SelectedInvoice = null;

        function tishV12InvoicePath(order) {
            if (!order?.append_url) return null;

            const url = new URL(order.append_url, location.href);

            return url.origin === location.origin
                ? url.pathname : null;
        }

        function tishV12SameTarget(a,b) {

            if (!a || !b) return !a && !b;

            return a.tableId === b.tableId &&
                   a.sessionId === b.sessionId &&
                   a.orderId === b.orderId &&
                   a.path === b.path;
        }

        function tishV12PaintInvoiceButton(button) {

            const selected =
                tishV12SelectedInvoice?.path ===
                    button.dataset.tishV12InvoicePath;

            button.setAttribute(
                'aria-pressed', String(selected)
            );

            button.textContent = selected
                ? '✓ الإضافات تُسجل على هذا الطلب'
                : 'اختيار هذا الطلب للإضافات';
        }

        function tishV12PaintInvoices() {

            for (const button of document.querySelectorAll(
                '#tishSavedAccountV41 [data-tish-v12-invoice-path]'
            )) {
                tishV12PaintInvoiceButton(button);
            }
        }

        function tishV12ChooseInvoice(table, order) {

            const path = tishV12InvoicePath(order);

            if (!path || !viewedAccount ||
                table.session_id == null ||
                String(table.id) !== String(viewedAccount.id) ||
                String(table.session_id) !==
                    String(viewedAccount.session_id)) {

                return false;
            }

            if (!(viewedAccount.orders || []).some(o =>
                tishV12InvoicePath(o) === path
            )) return false;

            tishV12SelectedInvoice = {
                tableId:String(table.id),
                sessionId:String(table.session_id),
                orderId:String(order.id),
                path:path
            };

            tishV12PaintInvoices();

            return true;
        }

        function tishV12PrepareInvoice(table) {

            const eligible = (table.orders || [])
                .filter(order => tishV12InvoicePath(order));

            if (tishV12SelectedInvoice &&
                eligible.some(order =>
                    tishV12InvoicePath(order) ===
                        tishV12SelectedInvoice.path &&
                    String(order.id) ===
                        tishV12SelectedInvoice.orderId
                )) return;

            tishV12SelectedInvoice = null;

            if (eligible.length === 1) {
                tishV12ChooseInvoice(table, eligible[0]);
            }
        }

        // Selecting an existing draft also selects its invoice.

        document.addEventListener('click', event => {

            const button = event.target.closest?.(
                '#tishSavedAccountV41 [data-tish-append-url]'
            );

            if (!button || !viewedAccount ||
                routingProduct || busy) return;

            const url = new URL(
                button.dataset.tishAppendUrl,
                location.href
            );

            if (url.origin !== location.origin) return;

            const order = (viewedAccount.orders || []).find(o =>
                tishV12InvoicePath(o) === url.pathname
            );

            if (order) {
                tishV12ChooseInvoice(viewedAccount, order);
            }

        }, true);



        function tishV12Add(map, item) {
            const id = Number(item.product_id);
            const qty = Number(item.quantity);

            if (!Number.isInteger(id) || id <= 0 ||
                !Number.isFinite(qty) || qty <= 0) return;

            map.set(String(id), (map.get(String(id)) || 0) + qty);
        }

        function tishV12Format(value) {
            return String(Math.round(value * 1000) / 1000);
        }

        function tishV12RefreshCards() {

            try {
                const saved = new Map();
                const fresh = new Map();
                const pending = new Map();

                if (viewedAccount) {
                    for (const order of viewedAccount.orders || []) {

                        for (const item of order.items || []) {
                            tishV12Add(saved, item);
                        }

                        if (!order.append_url) continue;

                        const url = new URL(
                            order.append_url, location.href
                        );

                        if (url.origin !== location.origin) continue;

                        const draft =
                            tishV12Events.get(url.pathname) ||
                            window.tishDraftSummaryV97?.(url.href);

                        if (!draft || draft.completed) continue;

                        for (const item of draft.items || []) {
                            tishV12Add(
                                draft.pending || draft.conflict
                                    ? pending : fresh,
                                item
                            );
                        }
                    }
                }

                for (const card of document.querySelectorAll(
                    '#rbPosRoot .rb-product-card[data-product-id]'
                )) {

                    const id = card.dataset.productId;
                    const oldQty = saved.get(id) || 0;
                    const newQty = fresh.get(id) || 0;
                    const waitingQty = pending.get(id) || 0;

                    card.classList.toggle(
                        'tish-v12-account-card', !!viewedAccount
                    );

                    card.classList.toggle(
                        'tish-v12-saved', oldQty > 0
                    );

                    card.classList.toggle(
                        'tish-v12-new', newQty > 0
                    );

                    card.classList.toggle(
                        'tish-v12-pending', waitingQty > 0
                    );

                    let badge = card.querySelector(
                        '.tish-v12-card-label'
                    );

                    const parts = [];

                    if (oldQty) parts.push(
                        'محفوظ × ' + tishV12Format(oldQty)
                    );

                    if (newQty) parts.push(
                        'جديد × ' + tishV12Format(newQty)
                    );

                    if (waitingQty) parts.push(
                        'معلق × ' + tishV12Format(waitingQty)
                    );

                    if (!parts.length) {
                        badge?.remove();
                        continue;
                    }

                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'tish-v12-card-label';
                        card.appendChild(badge);
                    }

                    // TISH-V124-UNIFIED-QUANTITY
                    const label = tishV12Format(
                        oldQty + newQty + waitingQty
                    );

                    badge.title = parts.join(' | ');
                    badge.setAttribute(
                        'aria-label', parts.join(' | ')
                    );

                    if (badge.textContent !== label) {
                        badge.textContent = label;
                    }
                }

            } catch (error) {
                console.warn('TISH V12 card sync:', error);
            }
        }

        document.addEventListener('tish:inline-batch', event => {

            const detail = event.detail;

            if (!viewedAccount || !detail) return;

            const belongs = (viewedAccount.orders || []).some(order => {
                if (!order.append_url) return false;

                const url = new URL(order.append_url, location.href);

                return url.origin === location.origin &&
                       url.pathname === detail.orderPath;
            });

            if (!belongs) return;

            tishV12Events.set(detail.orderPath, detail);

            tishV12RefreshCards();
        });

        const tishV12Root = document.getElementById('rbPosRoot');

        if (tishV12Root) {
            new MutationObserver(records => {

                const changed = records.some(record =>
                    Array.from(record.addedNodes).some(node =>
                        node.nodeType === 1 && (
                            node.matches?.('.rb-product-card') ||
                            node.querySelector?.('.rb-product-card')
                        )
                    )
                );

                if (changed) tishV12RefreshCards();

            }).observe(tishV12Root, {
                childList:true,
                subtree:true
            });
        }




        // TISH-V122-FAST-SELECTION
        let tishV122Validated = null;
        let tishV122Job = null;

        window.tishRouteSavedProductV44 = function(productId) {
            if (busy) return true;
            if (!viewedAccount) return false;

            const account = viewedAccount;
            const invoiceAtClick = tishV12SelectedInvoice
                ? {...tishV12SelectedInvoice} : null;

            if (routingProduct) {

                if (tishV122Job &&
                    tishV122Job.account === account &&
                    tishV12SameTarget(
                        tishV122Job.target, invoiceAtClick
                    )) {

                    if (tishV122Job.queue.length < 100) {
                        tishV122Job.queue.push(productId);
                    } else {
                        window.tishPosNotice('انتظر قليلاً حتى تكتمل الإضافات.');
                    }
                }

                return true;
            }

            if (!document.getElementById('ta36Dialog')) {
                window.tishPosNotice('نافذة الإضافة غير متاحة.');
                return true;
            }

            if (document.querySelector('dialog[open]')) {
                return true;
            }


            if (typeof window.tishOpenAppendProductV122 !== 'function' ||
                typeof window.tishTryFastAppendV122 !== 'function') {
                window.tishPosNotice('حدّث صفحة الكاشير لإكمال التحديث.');
                return true;
            }

            const knownOrder = invoiceAtClick &&
                (account.orders || []).find(o =>
                    tishV12InvoicePath(o) === invoiceAtClick.path &&
                    String(o.id) === invoiceAtClick.orderId
                );

            if (knownOrder &&
                invoiceAtClick.tableId === String(account.id) &&
                invoiceAtClick.sessionId === String(account.session_id) &&
                tishV12SameTarget(
                    tishV122Validated, invoiceAtClick
                ) &&
                window.tishTryFastAppendV122(
                    knownOrder.append_url, productId
                )) {
                return true;
            }

            routingProduct = true;

            const job = {
                account: account,
                target: invoiceAtClick,
                queue: [productId]
            };

            tishV122Job = job;


            (async () => {
                try {
                    const rows = await feed(account.id, true);

                    const current = rows.find(
                        t => Number(t.id) === Number(account.id)
                    );

                    if (viewedAccount !== account ||
                        !current ||
                        !current.occupied ||
                        current.session_id !== account.session_id) {
                        throw Error('تغيرت حالة الطاولة. أعد اختيارها.');
                    }

                    const eligible = (current.orders || [])
                        .filter(o => o.append_url);

                    if (!eligible.length) {
                        throw Error('لا توجد فاتورة تسمح بإضافة الأصناف.');
                    }

                    
let order = null;

                    if (!tishV12SameTarget(
                        invoiceAtClick,
                        tishV12SelectedInvoice
                    )) {
                        throw Error(
                            'تغيرت الفاتورة المحددة. اختر المنتج مجدداً.'
                        );
                    }

                    if (invoiceAtClick) {

                        order = eligible.find(o =>
                            tishV12InvoicePath(o) ===
                                invoiceAtClick.path &&
                            String(o.id) ===
                                invoiceAtClick.orderId
                        );

                        if (!order) {
                            tishV12SelectedInvoice = null;
                            tishV12PaintInvoices();

                            throw Error(
                                'الفاتورة المحددة لم تعد متاحة للإضافة.'
                            );
                        }

                    } else if (eligible.length === 1) {

                        order = eligible[0];

                    } else {

                        window.tishPosNotice(
                            'اختر الفاتورة المطلوبة من السلة الجانبية أولاً.'
                        );
                        return;
                    }

                    if (!tishV12ChooseInvoice(current, order)) {
                        throw Error('تعذر تحديد الفاتورة بأمان.');
                    }

                    const url = new URL(
                        order.append_url, location.href
                    );

                    if (url.origin !== location.origin) {
                        throw Error('رابط الفاتورة غير صالح.');
                    }


                    job.target = {...tishV12SelectedInvoice};
                    tishV122Validated = null;

                    while (job.queue.length) {

                        if (viewedAccount !== account ||
                            !tishV12SameTarget(
                                job.target, tishV12SelectedInvoice
                            )) {
                            throw Error(
                                'تغيرت الفاتورة. توقف إضافة الأصناف التالية.'
                            );
                        }

                        const nextProduct = job.queue.shift();

                        if (tishV12SameTarget(
                                tishV122Validated, job.target
                            ) &&
                            window.tishTryFastAppendV122(
                                url.href, nextProduct
                            )) {
                            continue;
                        }

                        const result =
                            await window.tishOpenAppendProductV122(
                                url.href, nextProduct
                            );

                        if (result === 'added') {
                            tishV122Validated = {...job.target};
                            continue;
                        }

                        if (result === 'blocked') {
                            throw Error(
                                'تعذر إضافة المنتج حالياً. حاول مجدداً.'
                            );
                        }

                        if (job.queue.length) {
                            window.tishPosNotice(
                                'أكمل خيارات المنتج الحالي، ثم اختر المنتجات المتبقية.'
                            );
                        }

                        break;
                    }

                } catch(error) {
                    window.tishPosNotice(error.message || 'تعذر فتح الإضافة.');
                } finally {
                    tishV122Job = null;
                    routingProduct = false;
                }
            })();

            return true;
        };

        
        // TISH-INLINE-RENDER-V86

        document.addEventListener('tish:inline-batch', event => {

            const d = event.detail;
            const host = document.getElementById(
                'tishInlineBatchHostV82'
            );

            if(!host || !viewedAccount || !d)return;

            const belongs = (viewedAccount.orders || [])
                .some(order => {
                    if(!order.append_url)return false;

                    const u = new URL(
                        order.append_url, location.href
                    );

                    return u.origin === location.origin &&
                           u.pathname === d.orderPath;
                });

            if(!belongs)return;

            // TISH-V126-CARD-ACTIONS
            host.__tishDraft126 = d;

            host.replaceChildren();

            host.hidden =
                !d.items.length && !d.pending && !d.conflict;

            if(host.hidden)return;

            const title = document.createElement('strong');
            title.textContent = '⚡ أصناف جديدة — بانتظار الإرسال';
            title.style.color = '#946200';
            host.appendChild(title);

            if(d.conflict){

                const warning=document.createElement('p');

                warning.style.color='#b91c1c';

                warning.textContent=
                    'تغير الحساب المحفوظ. راجع المسودة أو تجاهلها قبل المتابعة.';

                host.appendChild(warning);
            }

            let total = 0;

            for(const [index,line] of d.items.entries()){

                const amount =
                    line.quantity * line.unitPrice;

                total += amount;

                const row = document.createElement('div');

                row.style.cssText =
                    'display:flex;justify-content:space-between;'+
                    'gap:8px;padding:9px 0;'+
                    'border-bottom:1px solid #eee;';

                const name = document.createElement('span');
                name.textContent =
                    line.name + ' × ' + line.quantity;

                const price = document.createElement('strong');
                price.textContent = '₪' + amount.toFixed(2);

                
                // TISH-INLINE-CONTROLS-V87

                const controls=document.createElement('div');

                controls.style.cssText=
                    'display:flex;align-items:center;gap:5px;';

                for(const [label,action] of [
                    ['+','plus'],
                    ['−','minus'],
                    ['×','remove']
                ]){
                    const btn=document.createElement('button');

                    btn.type='button';
                    btn.textContent=label;
                    btn.disabled=d.busy||d.pending||d.completed||d.conflict;

                    btn.style.cssText=
                        'width:30px;height:30px;'+
                        'border:1px solid #ddd;'+
                        'border-radius:6px;background:#fff;'+
                        'color:#861238;font-weight:bold;';

                    btn.addEventListener('click',()=>{
                        document.dispatchEvent(
                            new CustomEvent(
                                'tish:inline-batch-change',{
                                    detail:{
                                        orderPath:d.orderPath,
                                        index:index,
                                        action:action
                                    }
                                }
                            )
                        );
                    });

                    controls.appendChild(btn);
                }

                row.style.flexWrap='wrap';
                row.style.alignItems='center';


                row.dataset.draftIndex = String(index);
                row.dataset.productId = String(line.product_id);

                if(line.kitchen_notes){
                    const note = document.createElement('small');
                    note.textContent = line.kitchen_notes;
                    note.style.cssText =
                        'width:100%;color:#64748b;font-size:11px';
                    row.append(name,controls,price,note);
                }else{
                    row.append(name,controls,price);
                }


                host.appendChild(row);
            }

            const summary = document.createElement('div');

            summary.style.cssText =
                'padding-top:10px;font-weight:bold;';

            summary.textContent =
                'قيمة الإضافات قبل الخصم: ₪' +
                total.toFixed(2);

            
            host.appendChild(summary);

            const expected=document.createElement('div');

            expected.style.cssText=
                'display:flex;justify-content:space-between;'+
                'padding:12px 0;margin-top:8px;'+
                'border-top:1px solid #ddd;'+
                'font-weight:bold;font-size:18px;'+
                'color:#861238;';

            const expectedLabel=document.createElement('span');

            expectedLabel.textContent=
                'إجمالي الفاتورة المتوقع';

            const expectedValue=document.createElement('span');

            expectedValue.textContent=
                '₪'+(Number(d.savedTotal)+total).toFixed(2);

            expected.append(expectedLabel,expectedValue);

            host.appendChild(expected);

            const hint=document.createElement('small');

            hint.textContent=
                'قبل أي تعديلات على الخصومات والضرائب.';

            host.appendChild(hint);


            // TISH-INLINE-SAVE-V89

            const saveButton=document.createElement('button');

            saveButton.type='button';

            saveButton.textContent=d.pending
                ? 'استكمال محاولة الحفظ'
                : 'حفظ وإرسال الإضافات للمطبخ';

            saveButton.disabled=
                d.busy || d.completed || d.conflict ||
                (!d.pending && !d.items.length);

            saveButton.style.cssText=
                'width:100%;padding:12px;'+
                'margin-top:12px;border:0;'+
                'border-radius:8px;background:#861238;'+
                'color:#fff;font-weight:bold;cursor:pointer;';

            saveButton.addEventListener('click',()=>{
                document.dispatchEvent(
                    new CustomEvent('tish:inline-batch-save',{
                        detail:{
                            orderPath:d.orderPath
                        }
                    })
                );
            });

            
            host.appendChild(saveButton);

            // TISH-DRAFT-DISCARD-V92

            if(!d.pending && !d.completed){

                const discard=document.createElement('button');

                discard.type='button';
                discard.textContent='إلغاء الأصناف الجديدة';
                discard.disabled=d.busy;

                discard.style.cssText=
                    'width:100%;padding:9px;'+
                    'margin-top:7px;border:1px solid #ddd;'+
                    'border-radius:8px;background:#fff;'+
                    'color:#b91c1c;font-weight:bold;';

                discard.addEventListener('click',()=>{
                    document.dispatchEvent(
                        new CustomEvent(
                            'tish:inline-batch-discard',{
                                detail:{
                                    orderPath:d.orderPath
                                }
                            }
                        )
                    );
                });

                host.appendChild(discard);
            }



            if(d.pending){

                const warning = document.createElement('div');

                warning.style.cssText =
                    'color:#92400e;padding-top:8px;';

                warning.textContent =
                    'توجد عملية حفظ بانتظار التأكيد.';

                host.appendChild(warning);
            }
        });


        // TISH-ACCOUNT-REFRESH-V96

        let refreshingAccountV96=false;

        document.addEventListener(
            'tish:account-refresh',
            async event=>{

                const account=viewedAccount;
                const path=event.detail?.orderPath;

                if(!account || !path ||
                   refreshingAccountV96)return;

                const belongs=(account.orders||[]).some(o=>{

                    const id = Number(o.id);

                    if (Number.isSafeInteger(id) && id > 0 &&
                        path === '/restaurant/pos/orders/' +
                            id + '/append-item') {
                        return true;
                    }

                    if (!o.append_url) return false;

                    try {
                        const target = new URL(
                            o.append_url, location.href
                        );

                        return target.origin === location.origin
                            && target.pathname === path;

                    } catch (_) {
                        return false;
                    }
                });

                if(!belongs)return;

                refreshingAccountV96=true;

                try{

                    const rows=await feed(account.id,true);

                    if(viewedAccount!==account)return;

                    const current=rows.find(t=>
                        Number(t.id)===Number(account.id)
                    );

                    if(!current ||
                       !current.occupied ||
                       current.session_id!==account.session_id){

                        closeSavedAccount();

                    }else{

                        showSavedAccount(current);
                    }

                    await load();

                }catch(error){

                    window.tishPosNotice(
                        'تعذر تحديث عرض الحساب. أعد اختيار الطاولة قبل متابعة العمل.'
                    );

                    if(viewedAccount===account){
                        closeSavedAccount();
                    }

                }finally{

                    refreshingAccountV96=false;
                }
            }
        );

        function closeSavedAccount() {


            window.tishSavedAccountActiveV51 = false;
            document.querySelector('.rb-order-panel')
                ?.classList.remove('tish-saved-mode-v51');

            viewedAccount = null;
            viewedTable = null;
            tishV12SelectedInvoice = null;
            tishV12Events.clear();
            tishV12RefreshCards();
            document.getElementById('tishSavedAccountV41')?.remove();
            markSelected();
        }

        
    function showSavedAccount(table) {
            const aside = document.querySelector('.rb-order-panel');

            if (!aside) {
                throw new Error('Order panel not found');
            }

            let panel = document.getElementById('tishSavedAccountV41');

            if (!panel) {
                panel = document.createElement('section');
                panel.id = 'tishSavedAccountV41';
                panel.dir = 'rtl';
                aside.prepend(panel);
            }

            if (!viewedAccount ||
                String(viewedAccount.id) !== String(table.id) ||
                String(viewedAccount.session_id) !== String(table.session_id)) {
                tishV12Events.clear();
                tishV12SelectedInvoice = null;
            }

            viewedAccount = table;
            viewedTable = String(table.id);
            tishV12PrepareInvoice(table);
            tishV12RefreshCards();

            const fragment = document.createDocumentFragment();

            function el(tag, text, cls) {
                const node = document.createElement(tag);
                if (text !== undefined) node.textContent = text;
                if (cls) node.className = cls;
                return node;
            }

            function action(text, fn) {
                const button = el('button', text);
                button.type = 'button';
                button.addEventListener('click', fn);
                return button;
            }

            const money = n =>
                '₪' + (Number(n || 0) / 100).toFixed(2);


            // TISH-HOSPITALITY-ACTIONS-V1

            // TISH-HOSPITALITY-RECOVERY-V2

            function hospitalityAppendUrl(order) {

                const id = Number(order.id);

                if (!Number.isSafeInteger(id) || id <= 0) {
                    throw Error('Invalid order identity');
                }

                const path =
                    '/restaurant/pos/orders/' +
                    id + '/append-item';

                const target = new URL(
                    order.append_url || path,
                    location.href
                );

                if (target.origin !== location.origin ||
                    target.pathname !== path) {
                    throw Error('Invalid recovery URL');
                }

                return target;
            }

            function hospitalityKey(order) {
                return 'tish-hospitality-v1:'
                    + hospitalityAppendUrl(order).pathname;
            }

            function hospitalityPending(order) {
                return JSON.parse(
                    sessionStorage.getItem(
                        hospitalityKey(order)
                    ) || 'null'
                );
            }

            function hospitalityDialog(order, mode, item = null) {

                if (busy || routingProduct ||
                    document.querySelector('dialog[open]')) return;

                let appendUrl;

                try {
                    appendUrl = hospitalityAppendUrl(order);
                } catch (_) {
                    window.tishPosNotice('تعذر التحقق من مسار استعادة الطلب.');
                    return;
                }

                if (appendUrl.origin !== location.origin) return;

                let previous;

                try {
                    previous = hospitalityPending(order);
                } catch (_) {
                    window.tishPosNotice('تعذر قراءة سجل العملية المعلقة.');
                    return;
                }

                if (!previous &&
                    window.tishDraftSummaryV97?.(appendUrl.href)) {
                    window.tishPosNotice('احفظ مسودة الإضافات أولاً.');
                    return;
                }

                if (!previous && !order.hospitality_url) return;

                const endpoint = new URL(
                    previous?.endpoint || order.hospitality_url,
                    location.href
                );

                const expectedPath = appendUrl.pathname.replace(
                    /\/append-item$/, '/hospitality'
                );

                if (endpoint.origin !== location.origin ||
                    endpoint.pathname !== expectedPath) return;

                const dialog = document.createElement('dialog');

                dialog.dir = 'rtl';
                dialog.style.cssText =
                    'width:min(440px,92vw);border:1px solid #ddd;' +
                    'border-radius:14px;padding:20px';

                const title = el('h3',
                    previous
                    ? 'استعادة عملية ضيافة معلقة'
                    : mode === 'convert_order'
                        ? 'تحويل الحساب إلى ضيافة'
                        : 'تحويل صنف إلى ضيافة'
                );

                const description = el('p',
                    previous
                    ? 'سيتم استخدام رمز العملية السابق دون تكرارها.'
                    : item
                        ? item.name + ' — ' + money(item.total_cents)
                        : order.number + ' — ' + money(order.total_cents)
                );

                const reason = document.createElement('textarea');

                reason.placeholder = 'سبب اعتماد الضيافة';
                reason.required = true;
                reason.minLength = 3;
                reason.maxLength = 300;
                reason.rows = 3;
                reason.style.cssText =
                    'width:100%;box-sizing:border-box;padding:10px';

                if (previous) {
                    reason.value = previous.payload.reason;
                    reason.disabled = true;
                }

                const message = el('p', '');
                message.setAttribute('role', 'status');

                const buttons = el('div');

                buttons.style.cssText =
                    'display:flex;gap:8px;margin-top:12px';

                let sending = false;

                const close = action('إغلاق', () => {
                    if (!sending) dialog.close();
                });

                const submit = action(
                    previous ? 'استعادة العملية' : 'اعتماد الضيافة',
                    async () => {

                        if (sending || busy || routingProduct) return;

                        if (!previous &&
                            reason.value.trim().length < 3) {
                            message.textContent =
                                'أدخل سبب الضيافة.';
                            return;
                        }

                        const csrf = document.querySelector(
                            'meta[name="csrf-token"]'
                        )?.content || document.querySelector(
                            'input[name="_token"]'
                        )?.value;

                        if (!csrf) {
                            message.textContent =
                                'حدّث جلسة الكاشير.';
                            return;
                        }

                        try {
                            if (!previous) {

                                const payload = {
                                    mode,
                                    operation_token: crypto.randomUUID(),
                                    reason: reason.value.trim(),
                                    expected_total_cents:
                                        Number(order.total_cents)
                                };

                                if (mode === 'convert_item') {
                                    payload.order_item_id =
                                        Number(item.order_item_id);
                                }

                                const record = {
                                    endpoint: endpoint.href,
                                    payload
                                };

                                sessionStorage.setItem(
                                    hospitalityKey(order),
                                    JSON.stringify(record)
                                );

                                previous = record;
                            }

                            sending = true;
                            submit.disabled = true;
                            close.disabled = true;
                            reason.disabled = true;

                            message.textContent =
                                'جاري اعتماد الضيافة...';

                            const response = await fetch(endpoint, {
                                method: 'POST',
                                credentials: 'same-origin',
                                cache: 'no-store',
                                headers: {
                                    Accept: 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': csrf
                                },
                                body: JSON.stringify(previous.payload)
                            });

                            const result = await response.json();

                            if (!response.ok || !result.ok) {

                                message.textContent =
                                    Object.values(result.errors || {})
                                        .flat()[0] ||
                                    result.message ||
                                    'تعذر تأكيد العملية.';

                                return;
                            }

                            if (result.operation_token !==
                                    previous.payload.operation_token ||
                                Number(result.order_id) !==
                                    Number(order.id) ||
                                result.mode !==
                                    previous.payload.mode) {

                                throw Error(
                                    'تعذر مطابقة نتيجة العملية.'
                                );
                            }

                            sessionStorage.removeItem(
                                hospitalityKey(order)
                            );

                            previous = null;

                            dialog.close();

                            document.dispatchEvent(
                                new CustomEvent(
                                    'tish:account-refresh',
                                    {
                                        detail: {
                                            orderPath: appendUrl.pathname
                                        }
                                    }
                                )
                            );

                        } catch (error) {

                            message.textContent =
                                'لم يتم تأكيد النتيجة. ' +
                                'استعد العملية نفسها قبل المتابعة. ' +
                                error.message;

                        } finally {

                            sending = false;
                            submit.disabled = false;
                            close.disabled = false;
                            reason.disabled = !!previous;

                            if (previous) {
                                submit.textContent =
                                    'استعادة العملية';

                                if (!statusButton.isConnected) {
                                    buttons.append(
                                        statusButton,
                                        cancelButton
                                    );
                                }
                            }
                        }
                    }
                );

                // TISH-HOSPITALITY-RECOVERY-UI-V3

                async function resolvePendingHospitality(cancel) {

                    if (!previous || sending || busy ||
                        routingProduct) return;

                    const record = previous;

                    const csrf = document.querySelector(
                        'meta[name="csrf-token"]'
                    )?.content || document.querySelector(
                        'input[name="_token"]'
                    )?.value;

                    if (cancel && !csrf) {
                        message.textContent =
                            'حدّث جلسة الكاشير أولاً.';
                        return;
                    }

                    if (cancel && !await window.tishPosAsk(
                        'إلغاء المحاولة غير المنفذة؟ ' +
                        'إذا كانت معتمدة بالفعل فلن يتم عكسها.'
                    )) return;

                    if (previous !== record || sending || busy ||
                        routingProduct) return;

                    const recoveryUrl = new URL(
                        endpoint.href
                    );

                    recoveryUrl.pathname =
                        endpoint.pathname.replace(
                            /\/hospitality$/,
                            '/hospitality-recovery'
                        );

                    recoveryUrl.search = '';
                    recoveryUrl.hash = '';

                    if (
                        recoveryUrl.origin !== location.origin ||
                        recoveryUrl.pathname === endpoint.pathname
                    ) return;

                    const payload = {
                        operation_token:
                            record.payload.operation_token,
                        action: cancel ? 'cancel' : 'status'
                    };

                    const options = {
                        method: cancel ? 'POST' : 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: {
                            Accept: 'application/json'
                        }
                    };

                    if (cancel) {
                        options.headers['Content-Type'] =
                            'application/json';

                        options.headers['X-CSRF-TOKEN'] = csrf;

                        options.body = JSON.stringify(payload);
                    } else {
                        recoveryUrl.search =
                            new URLSearchParams(payload).toString();
                    }

                    sending = true;

                    submit.disabled = true;
                    close.disabled = true;
                    statusButton.disabled = true;
                    cancelButton.disabled = true;

                    message.textContent =
                        'جاري التحقق من نتيجة العملية...';

                    try {

                        const response = await fetch(
                            recoveryUrl, options
                        );

                        const result = await response.json();

                        if (!response.ok || !result.ok) {
                            throw Error(
                                result.message ||
                                'تعذر التحقق من السيرفر.'
                            );
                        }

                        if (
                            Number(result.order_id) !==
                                Number(order.id) ||
                            result.operation_token !==
                                record.payload.operation_token
                        ) {
                            throw Error(
                                'تعذر مطابقة هوية العملية.'
                            );
                        }

                        if (result.state === 'not_found') {

                            message.textContent =
                                'لم تسجل العملية حتى الآن. ' +
                                'يمكن إعادة المحاولة أو إلغاؤها نهائياً.';

                            return;
                        }

                        if (![
                            'committed', 'cancelled'
                        ].includes(result.state)) {
                            throw Error('حالة العملية غير معروفة.');
                        }

                        if (result.state === 'committed' &&
                            result.mode !== record.payload.mode) {
                            throw Error('نوع العملية غير مطابق.');
                        }

                        const current = hospitalityPending(order);

                        if (
                            current?.payload?.operation_token !==
                                record.payload.operation_token
                        ) {
                            throw Error(
                                'تغير سجل المحاولة المحلية.'
                            );
                        }

                        // Clear only after authoritative confirmation.

                        sessionStorage.removeItem(
                            hospitalityKey(order)
                        );

                        previous = null;

                        dialog.close();

                        document.dispatchEvent(
                            new CustomEvent(
                                'tish:account-refresh',
                                {
                                    detail: {
                                        orderPath: appendUrl.pathname
                                    }
                                }
                            )
                        );

                        window.tishPosNotice(
                            result.state === 'committed'
                                ? 'الضيافة معتمدة بالفعل. تم استعادة نتيجتها.'
                                : 'تم إلغاء المحاولة غير المنفذة بأمان.'
                        );

                    } catch (error) {

                        message.textContent =
                            error.message +
                            ' — تم الاحتفاظ بالمحاولة المعلقة.';

                    } finally {

                        sending = false;

                        submit.disabled = false;
                        close.disabled = false;
                        statusButton.disabled = false;
                        cancelButton.disabled = false;
                    }
                }

                const statusButton = action(
                    'التحقق من حالة العملية',
                    () => resolvePendingHospitality(false)
                );

                const cancelButton = action(
                    'إلغاء المحاولة المعلقة',
                    () => resolvePendingHospitality(true)
                );

                cancelButton.style.color = '#b91c1c';

                submit.style.cssText =
                    'background:#15803d;color:white;' +
                    'padding:10px;border:0;border-radius:8px';

                dialog.addEventListener('cancel', event => {
                    if (sending) event.preventDefault();
                });

                dialog.addEventListener('close', () => {
                    dialog.remove();
                });

                buttons.style.flexWrap = 'wrap';

                buttons.append(submit, close);

                if (previous) {
                    buttons.append(statusButton, cancelButton);
                }

                dialog.append(
                    title, description, reason, message, buttons
                );

                document.body.append(dialog);
                dialog.showModal();
            }

            const orders = table.orders || [];
            const appendable = orders.filter(order => tishV12InvoicePath(order));
            const inCart = orders.filter(order => order.unified_edit_url
                && !table.requires_review && !table.pending_payment);
            const kitchenLabels = {
                queued: 'بانتظار التحضير',
                preparing: 'قيد التحضير',
                ready: 'جاهز',
                served: 'تم التقديم',
                cancelled: 'ملغى'
            };
            const statusLabels = {
                draft: 'مسودة',
                confirmed: 'مؤكد',
                completed: 'مكتمل',
                cancelled: 'ملغى'
            };

            function button(text, fn, cls) {
                const node = action(text, fn);
                node.className = cls;
                return node;
            }

            async function openInCart(order) {
                if (busy || routingProduct) return;
                if (hasDrafts(table) || hasPendingHospitality(table)) {
                    window.tishPosNotice('احفظ الإضافات أو عالج العملية المعلقة أولاً.');
                    return;
                }
                closeSavedAccount();
                await window.tishOpenOrderInCart(
                    order.unified_edit_url, order.id,
                    {id: table.id, name: table.name}
                );
            }

            async function returnItem(order, item) {
                if (busy || routingProduct) return;
                if (hasDrafts(table) || hasPendingHospitality(table)) {
                    window.tishPosNotice('احفظ الإضافات أو عالج العملية المعلقة أولاً.');
                    return;
                }
                if (!await window.tishReturnItem(order.number, order.return, {
                    id: item.order_item_id,
                    name: item.name,
                    quantity: item.quantity,
                    total: item.total_cents / 100
                })) return;

                await window.tishShowTableAccount(table.id);
                await load();
            }

            function itemRow(order, item) {
                const row = el('div', undefined, 'tsa-item');
                const label = el('span', undefined, 'tsa-item-name');
                const tools = el('span', undefined, 'tsa-item-tools');

                label.append(
                    el('b', String(Number(item.quantity)) + '×'),
                    ' ' + item.name
                );

                if (item.is_complimentary === true) {
                    label.append(el('small', 'ضيافة'));
                }

                if (order.return && item.is_complimentary !== true) {
                    tools.append(button(
                        'إرجاع', () => returnItem(order, item), 'tsa-chip'
                    ));
                }

                if (order.hospitality_url &&
                    order.can_convert_hospitality_item &&
                    item.can_convert_hospitality) {
                    tools.append(button(
                        'ضيافة',
                        () => hospitalityDialog(order, 'convert_item', item),
                        'tsa-chip'
                    ));
                }

                const price = el('b', money(item.is_complimentary === true
                    ? 0 : item.total_cents), 'tsa-item-price');

                if (item.is_complimentary === true) {
                    price.prepend(el('del', money(item.gross_cents)), ' ');
                }

                row.append(label, tools, price);
                return row;
            }

            function orderCard(order) {
                const card = el('section', undefined, 'tsa-order');
                const head = el('div', undefined, 'tsa-order-head');
                const kitchen = [...new Set(order.kitchen_statuses || [])]
                    .map(status => kitchenLabels[status] || status).join('، ');

                head.append(
                    el('strong', order.number),
                    el('small', [
                        statusLabels[order.status] || order.status,
                        kitchen && 'المطبخ: ' + kitchen,
                        order.cashier_name
                    ].filter(Boolean).join(' • '))
                );
                card.append(head);

                // Unfinished work stays in sight; everything rare is folded.
                let recovery = null;
                try { recovery = order.id && hospitalityPending(order); } catch (_) {}
                if (recovery) {
                    card.append(button(
                        'استعادة عملية ضيافة معلقة',
                        () => hospitalityDialog(order, null), 'tsa-attention'
                    ));
                }

                if (tishV12InvoicePath(order)) {
                    if (appendable.length > 1) {
                        const pick = button('', () => {
                            if (busy || routingProduct) return;
                            if (tishV12ChooseInvoice(table, order)) tishV12RefreshCards();
                        }, 'tsa-pick');
                        pick.dataset.tishV12InvoicePath = tishV12InvoicePath(order);
                        tishV12PaintInvoiceButton(pick);
                        card.append(pick);
                    }

                    const draft = window.tishDraftSummaryV97?.(
                        new URL(order.append_url, location.href).href
                    );
                    if (draft) {
                        const resume = el('button', draft.pending
                            ? 'استعادة محاولة حفظ معلقة'
                            : 'متابعة إضافات غير محفوظة (' + draft.count +
                              ') — ₪' + draft.total.toFixed(2), 'tsa-attention');
                        resume.type = 'button';
                        resume.dataset.tishAppendUrl =
                            new URL(order.append_url, location.href).href;
                        card.append(resume);
                    }
                }

                if (Array.isArray(order.items)) {
                    order.items.forEach(item => card.append(itemRow(order, item)));
                } else {
                    card.append(el('small', 'تفاصيل الأصناف غير متاحة'));
                }

                if (Number(order.hospitality_cents) > 0) {
                    card.append(el('small',
                        'قيمة الضيافة: ' + money(order.hospitality_cents)));
                }

                const tools = [];

                if (order.unified_edit_url && inCart.includes(order) && inCart.length > 1) {
                    tools.push(button('تعديل في السلة',
                        () => openInCart(order), 'tsa-chip'));
                }

                if (order.can_cancel_line && !order.unified_edit_url
                    && (order.kitchen_statuses || []).includes('queued')
                    && order.items?.length > 1
                    && typeof window.tishOpenQueuedCancelV43 === 'function') {
                    tools.push(button('إلغاء صنف لم يُحضَّر',
                        () => window.tishOpenQueuedCancelV43(order.id), 'tsa-chip'));
                }

                if (order.append_url && order.hospitality_url
                    && order.can_append_hospitality) {
                    const gift = el('button', 'إضافة صنف ضيافة', 'tsa-chip');
                    gift.type = 'button';
                    gift.dataset.tishAppendUrl = order.append_url;
                    gift.dataset.tishHospitalityUrl = order.hospitality_url;
                    tools.push(gift);
                }

                if (!recovery && order.hospitality_url
                    && order.can_convert_hospitality_order) {
                    tools.push(button('الحساب كله ضيافة',
                        () => hospitalityDialog(order, 'convert_order'), 'tsa-chip'));
                }

                for (const [label, url, tab] of [
                    ['تسجيل على حساب عميل', order.settlement_url, true],
                    ['سجل التعديلات والتسليم', order.amend_url],
                    ['تفاصيل الطلب والدفعات', order.details_url]
                ]) {
                    const target = url && new URL(url, location.href);
                    if (!target || target.origin !== location.origin) continue;

                    const link = el('a', label, 'tsa-chip');
                    link.href = target.href;
                    if (tab) {
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                    }
                    tools.push(link);
                }

                if (tools.length) {
                    const more = el('details', undefined, 'tsa-more');
                    const list = el('div');
                    list.append(...tools);
                    more.append(el('summary', 'خيارات الطلب'), list);
                    card.append(more);
                }

                return card;
            }

            const header = el('div', undefined, 'tsa-head');
            const heading = el('strong', table.name);
            const about = el('small');
            const duration = el('span', '', 'tish126-duration');

            if (table.opened_at) duration.dataset.openedAt = table.opened_at;
            about.append(
                table.guests ? table.guests + ' ضيوف • ' : '', duration
            );
            heading.append(about);
            header.append(heading, button('إغلاق ×', closeSavedAccount, 'tsa-chip'));

            const content = el('div', undefined, 'tish11-content');
            content.append(...orders.map(orderCard));
            if (!orders.length) content.append(el('p', 'لا توجد طلبات محفوظة'));
            else if (appendable.length) {
                content.append(el('p', 'لإضافة صنف اضغط عليه من قائمة المنتجات.', 'tsa-hint'));
            }

            const footer = el('div', undefined, 'tish11-footer');
            const totals = el('div', undefined, 'tsa-totals');

            for (const [label, value] of [
                ['الإجمالي', table.total_cents],
                ['المدفوع', table.paid_cents],
                ['المتبقي', table.due_cents]
            ]) {
                const cell = el('div', label);
                cell.append(el('b', money(value)));
                totals.append(cell);
            }

            footer.append(totals);
            fragment.append(header, content, footer);

            const manager = button('خيارات الطاولة', () => {
                window.tishOpenTableAccountV4033(
                    new URL(table.account_url, location.href),
                    manager
                );
            }, 'tsa-secondary');


            // TISH-SIDE-ACTIONS-V100

            function hasDrafts(account){

                return (account.orders||[]).some(order=>{

                    if(!order.append_url)return false;

                    const draft=window.tishDraftSummaryV97?.(
                        order.append_url
                    );

                    return !!draft;
                });
            }


            // TISH-HOSPITALITY-PAYMENT-GUARD-V1

            function hasPendingHospitality(account) {

                try {

                    for (const order of account.orders || []) {

                        if (!Number.isSafeInteger(Number(order.id))
                            || Number(order.id) <= 0) {
                            return true;
                        }

                        const key =
                            'tish-hospitality-v1:' +
                            '/restaurant/pos/orders/' +
                            Number(order.id) +
                            '/append-item';

                        if (sessionStorage.getItem(key)) {
                            return true;
                        }

                        if (order.append_url) {

                            const path = new URL(
                                order.append_url,
                                location.href
                            ).pathname;

                            if (sessionStorage.getItem(
                                'tish-hospitality-v1:' + path
                            )) {
                                return true;
                            }
                        }
                    }

                    return false;

                } catch (_) {

                    // Fail closed if recovery storage is unavailable.
                    return true;
                }
            }

            async function runTableAction(kind){

                if(busy || routingProduct ||
                   viewedAccount!==table)return;

                if(document.querySelector('dialog[open]'))return;

                if(hasPendingHospitality(table)){

                    window.tishPosNotice(
                        'توجد عملية ضيافة معلقة. استعدها قبل الدفع أو إغلاق الطاولة.'
                    );

                    return;
                }

                if(hasDrafts(table)){

                    window.tishPosNotice(
                        'احفظ الإضافات أو عالج محاولة الحفظ المعلقة أولاً.'
                    );

                    return;
                }

                busy=true;

                try{

                    const rows=await feed(table.id,true);

                    const current=rows.find(t=>
                        Number(t.id)===Number(table.id)
                    );

                    if(viewedAccount!==table ||
                       !current ||
                       !current.occupied ||
                       current.session_id!==table.session_id){

                        throw Error(
                            'تغيرت جلسة الطاولة. أعد اختيارها.'
                        );
                    }

                    if(hasPendingHospitality(current)){

                        throw Error(
                            'يجب معالجة عملية الضيافة المعلقة أولاً.'
                        );
                    }

                    if(hasDrafts(current)){

                        throw Error(
                            'توجد إضافات غير محفوظة.'
                        );
                    }

                    // TISH-V123-CHECKOUT
                    if (kind === 'checkout') {

                        const due = Number(current.due_cents);

                        if (current.due_cents == null ||
                            !Number.isFinite(due) || due < 0) {
                            throw Error(
                                'تعذر التحقق من قيمة الحساب.'
                            );
                        }

                        kind = due > 0 ? 'pay' : 'close';
                    }

                    if(kind==='print'){

                        if(typeof window.tishPrintTableV100
                            !=='function'){

                            throw Error(
                                'وظيفة الطباعة غير متاحة.'
                            );
                        }

                        await window.tishPrintTableV100(
                            current
                        );

                    }else if(kind==='pay'){

                        const eligible=(current.orders||[])
                            .filter(o=>o.collect_url);

                        if(eligible.length===1){

                            const endpoint=new URL(
                                eligible[0].collect_url,
                                location.href
                            );

                            if(endpoint.origin!==location.origin){

                                throw Error(
                                    'رابط التحصيل غير صالح.'
                                );
                            }

                            const trigger=el('button');

                            trigger.type='button';
                            trigger.hidden=true;

                            trigger.dataset.tishTransfer=
                                endpoint.href;

                            trigger.dataset.location=
                                String(locationId);

                            document.body.append(trigger);

                            try{
                                trigger.click();
                            }finally{
                                trigger.remove();
                            }

                        }else{

                            window.tishOpenTableAccountV4033(
                                new URL(
                                    current.account_url,
                                    location.href
                                ),
                                manager
                            );
                        }

                    
}else if(kind==='cancel-order'){

    // TISH-V130-INLINE-CANCEL

    const eligible=(current.orders||[])
        .filter(o=>!!o.cancel_details_url);

    if(!eligible.length){
        throw Error('لا يوجد طلب متاح للإلغاء.');
    }

    const result=await window.tishCancelOrderV130(
        current,
        eligible,
        async function(order){
            const rows=await feed(table.id,true);
            const latest=rows.find(t=>
                Number(t.id)===Number(table.id)
            );

            if(
                viewedAccount!==table ||
                !latest ||
                !latest.occupied ||
                latest.session_id!==current.session_id ||
                hasDrafts(latest)
            ){
                throw Error('تغير حساب الطاولة. أعد فتح النافذة.');
            }

            const freshOrder=(latest.orders||[])
                .find(o=>Number(o.id)===Number(order.id));

            if(
                !freshOrder ||
                !freshOrder.cancel_details_url ||
                freshOrder.status!==order.status ||
                Number(freshOrder.total_cents)!==Number(order.total_cents) ||
                JSON.stringify(freshOrder.items)!==JSON.stringify(order.items) ||
                JSON.stringify(freshOrder.kitchen_statuses)!==
                    JSON.stringify(order.kitchen_statuses)
            ){
                throw Error('تغير الطلب. أغلق النافذة وافتحها مجدداً.');
            }
        }
    );

    if(result && result.ok){

        try{
            let rows=await feed(table.id,true);
            let fresh=rows.find(t=>
                Number(t.id)===Number(table.id)
            );

            if(
                result.departed &&
                fresh &&
                fresh.occupied &&
                fresh.session_id===current.session_id &&
                fresh.close_url &&
                !hasDrafts(fresh) &&
                typeof window.tishCloseTableV131==='function'
            ){
                await window.tishCloseTableV131(fresh, true);

                rows=await feed(table.id,true);
                fresh=rows.find(t=>
                    Number(t.id)===Number(table.id)
                );
            }

            if(viewedAccount===table){
                if(
                    !fresh ||
                    !fresh.occupied ||
                    fresh.session_id!==current.session_id
                ){
                    closeSavedAccount();
                }else{
                    showSavedAccount(fresh);
                }
            }

            window.tishPosNotice(
                result.departed && fresh &&
                fresh.occupied &&
                fresh.session_id===current.session_id
                ? 'تم إلغاء الطلب. الطاولة ما زالت مشغولة.'
                : 'تم إلغاء الطلب بنجاح.'
            );

        }catch(error){
            window.tishPosNotice('تم إلغاء الطلب، لكن تعذر تحديث الحساب. حدّث الواجهة.');
        }
    }

}else if(kind==='close'){

                        if(!current.close_url){

                            throw Error(
                                'الحساب غير جاهز للإغلاق أو الصلاحية غير متاحة.'
                            );
                        }

                        if(typeof window.tishCloseTableV131
                            !=='function'){

                            throw Error(
                                'وظيفة الإغلاق غير متاحة.'
                            );
                        }

                        await window.tishCloseTableV131(
                            current, false
                        );

                        const updated=await feed(table.id,true);

                        const fresh=updated.find(t=>
                            Number(t.id)===Number(table.id)
                        );

                        if(viewedAccount===table){

                            if(!fresh || !fresh.occupied ||
                               fresh.session_id!==table.session_id){

                                closeSavedAccount();

                            }else{

                                showSavedAccount(fresh);
                            }
                        }
                    }

                }catch(error){

                    window.tishPosNotice(
                        error.message ||
                        'تعذر تنفيذ العملية.'
                    );

                }finally{

                    busy=false;
                    await load();
                }
            }

            const due = table.due_cents == null
                ? NaN : Number(table.due_cents);
            const primary = button(
                due === 0 ? 'إخلاء الطاولة'
                    : 'تحصيل' + (due > 0 ? ' ' + money(due) : ''),
                () => runTableAction('checkout'), 'tsa-primary'
            );
            primary.disabled = !Number.isFinite(due)
                || (due === 0 && !table.close_url);
            footer.append(primary);

            if (due === 0 && !table.close_url) {
                footer.append(el('p',
                    table.pending_payment
                        ? 'توجد دفعة بانتظار التحقق قبل الإخلاء.'
                        : table.requires_review
                            ? 'الحساب يحتاج مراجعة قبل الإخلاء.'
                            : Number(table.open_orders) > 0
                                ? 'أكمل الطلبات المفتوحة في المطبخ قبل الإخلاء.'
                                : 'الطاولة غير جاهزة للإخلاء حالياً.',
                    'tsa-hint'));
            }

            const actions = el('div', undefined, 'tsa-actions');

            if (inCart.length === 1) {
                actions.append(button('تعديل / خصم / عميل',
                    () => openInCart(inCart[0]), 'tsa-secondary'));
            } else if (!appendable.length) {
                actions.append(button('+ طلب جديد للطاولة', async () => {
                    if (busy || routingProduct) return;
                    closeSavedAccount();
                    await window.tishStartTableOrderV510576?.(table.id);
                }, 'tsa-secondary'));
            }

            actions.append(button(due === 0 ? 'طباعة الحساب' : 'فاتورة مؤقتة',
                () => runTableAction('print'), 'tsa-secondary'));

            // Money still owed but already settled on a customer account.
            if (due > 0 && table.close_url) {
                actions.append(button('إخلاء الطاولة',
                    () => runTableAction('close'), 'tsa-secondary'));
            }

            actions.append(manager);

            if (orders.some(order => !!order.cancel_details_url)) {
                actions.append(button('إلغاء الطلب',
                    () => runTableAction('cancel-order'), 'tsa-secondary tsa-danger'));
            }

            footer.append(actions);

            // TISH-INLINE-BATCH-V82
            panel.replaceChildren(fragment);

            const batchHost = document.createElement('section');

            batchHost.id = 'tishInlineBatchHostV82';
            batchHost.hidden = true;

            batchHost.dataset.tableId = String(table.id);

            batchHost.style.cssText =
                'margin:10px 0;padding:12px;'+
                'border:1px solid #ddd;border-radius:10px;'+
                'background:#fff;';

            
    content.appendChild(batchHost);

    panel.classList.add('tish11-panel');
    const dueV26 = Number(table.due_cents);
    panel.dataset.paymentState =
        table.due_cents == null || !Number.isFinite(dueV26)
            ? 'unknown'
            : dueV26 === 0 ? 'settled'
            : dueV26 > 0 ? 'due' : 'unknown';

            window.tishSavedAccountActiveV51 = true;
            const firstAccountView =
                !aside.classList.contains('tish-saved-mode-v51');

            aside.classList.add('tish-saved-mode-v51');

            if (firstAccountView) aside.scrollTop = 0;

            markSelected();
        }

        // Paid in full from this panel: straight to the account, ready to free.
        window.addEventListener('tish:order-collected', ({detail}) => {
            const account = viewedAccount;
            const url = detail.trigger?.dataset.tishTransfer;
            if (!account || !detail.settled || !url
                || !(account.orders || []).some(order => order.collect_url
                    && new URL(order.collect_url, location.href).pathname
                        === new URL(url, location.href).pathname)) return;

            document.getElementById('tishTransferModal')?.close();
            void window.tishShowTableAccount(account.id);
        });

        // The rest of a table's tools: move, split, cancel, hospitality, close.
        window.tishShowTableAccount = async id => {
            const table = (await feed(id)).find(t => Number(t.id) === Number(id));
            // The strip may be refreshing after the same change.
            while (loading) await new Promise(resolve => setTimeout(resolve, 50));
            if (table) await choose(table, null, true);
        };

        async function choose(table, button, accountOnly = false) {
            if (busy || loading || routingProduct) return;

            busy = true;
            list.querySelectorAll('button').forEach(b => b.disabled = true);

            try {
                const rows = await feed(table.id, true);
                const current = rows.find(t => Number(t.id) === Number(table.id));

                // A table that filled up since the strip was drawn just opens.
                if (!current || (table.occupied &&
                    (current.session_id !== table.session_id ||
                    current.occupied !== table.occupied))) {
                    throw new Error('تغيرت حالة الطاولة. حاول مرة أخرى.');
                }

                if (current.occupied) {
                    if (!current.account_url ||
                        typeof window.tishOpenTableAccountV4033 !== 'function') {
                        throw new Error('استخدم إدارة الصالة لعرض الحساب.');
                    }

                    // One unpaid order: straight into the cart. Paid, split or
                    // reviewed accounts keep the account panel.
                    const orders = current.orders || [];

                    if (!accountOnly && orders.length === 1
                        && orders[0].unified_edit_url
                        && !current.requires_review
                        && !current.pending_payment
                        && typeof window.tishOpenOrderInCart === 'function') {

                        closeSavedAccount();
                        await window.tishOpenOrderInCart(
                            orders[0].unified_edit_url,
                            orders[0].id,
                            {id: current.id, name: current.name}
                        );
                        return;
                    }

                    if (
                        typeof window.tishCanViewSavedAccountV51 !== 'function'
                        || !window.tishCanViewSavedAccountV51()
                    ) return;

                    showSavedAccount(current);


                } else {
                    if (typeof window.tishStartTableOrderV510576 !== 'function') {
                        throw new Error('حدّث صفحة الكاشير.');
                    }

                    closeSavedAccount();
                    await window.tishStartTableOrderV510576(current.id);
                }

                markSelected();

            } catch (error) {
                window.tishPosNotice(error.message || 'تعذر اختيار الطاولة.');
            } finally {
                busy = false;
                await load();
            }
        }

        function render(tables) {
            list.replaceChildren();

            tables.forEach(table => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'tpts-table';
                button.dataset.tableId = table.id;

                const name = document.createElement('strong');
                name.textContent = table.name;

                const detail = document.createElement('small');

                if (table.requires_review || table.pending_payment) {
                    button.classList.add('review');
                    detail.textContent = 'بحاجة مراجعة';
                } else if (!table.occupied) {
                    detail.textContent = 'متاحة';
                } else if (table.due_cents > 0 || table.open_orders > 0) {
                    button.classList.add('busy');
                    detail.textContent =
                        '₪' + (Number(table.due_cents || 0) / 100).toFixed(2);
                } else {
                    button.classList.add('settled');
                    detail.textContent = 'الحساب مسوّى';
                }

                button.append(name, detail);
                button.addEventListener('click', () => choose(table, button));
                list.appendChild(button);
            });

            markSelected();
        }

        let reload = false;

        async function load() {
            // Asked while another answer is on its way: that one may be too old.
            if (loading || busy) { reload = loading; return; }

            reload = false;
            loading = true;
            refresh.disabled = true;

            try {
                const tables = await feed();

                if (!tables.length) {
                    root.hidden = true;
                    if (shortcuts) shortcuts.hidden = false;
                    return;
                }

                render(tables);
                root.hidden = false;
                if (shortcuts) shortcuts.hidden = true;

                status.textContent =
                    tables.filter(t => t.occupied).length +
                    ' مشغولة / ' + tables.length;

            } catch (_) {
                root.hidden = true;
                if (shortcuts) shortcuts.hidden = false;
            } finally {
                loading = false;
                refresh.disabled = false;
                list.querySelectorAll('button').forEach(b => b.disabled = false);
                if (reload) void load();
            }
        }

        refresh.addEventListener('click', load);
        select.addEventListener('change', markSelected);

        load();

        // The cashier's own sales and payments show on the strip at once.
        window.addEventListener('tish:account-refresh', () => void load());

        setInterval(() => {
            if (!document.hidden &&
                !document.querySelector('dialog[open]')) {
                load();
            }
        }, 30000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, {once:true});
    } else {
        boot();
    }
})();




// TISH-V126-PROFESSIONAL

(() => {
    'use strict';

    function init126() {

        const root = document.getElementById('rbPosRoot');
        if (!root) return;

        let scheduled = false;

        function updateClock() {

            root.querySelectorAll(
                '.tish126-duration[data-opened-at]'
            ).forEach(node => {

                const opened = Date.parse(node.dataset.openedAt);

                if (!Number.isFinite(opened)) return;

                const minutes = Math.max(
                    0,
                    Math.floor((Date.now() - opened) / 60000)
                );

                const hours = Math.floor(minutes / 60);
                const rest = minutes % 60;

                const text = 'منذ ' +
                    (hours ? hours + ' س ' : '') +
                    rest + ' د';

                if (node.textContent !== text) {
                    node.textContent = text;
                }
            });
        }

        function enhance() {

            scheduled = false;

            const panel = root.querySelector(
                '#tishSavedAccountV41.tish11-panel'
            );

            if (!panel) return;

            panel.classList.remove(
                'tish-v123-overflow-fallback'
            );

            const host = panel.querySelector(
                '#tishInlineBatchHostV82'
            );

            if (host) {

                for (const row of host.children) {

                    if (
                        row.querySelector(':scope > span') &&
                        row.querySelector('button') &&
                        row.querySelector(':scope > strong')
                    ) {

                        row.classList.add('tish-v123-draft-row');

                        for (const btn of row.querySelectorAll('button')) {

                            const t = btn.textContent.trim();

                            if (['+', '＋'].includes(t)) {
                                btn.classList.add('tish-v123-plus');
                                btn.setAttribute(
                                    'aria-label', 'زيادة الكمية'
                                );
                            }

                            if (['-', '−'].includes(t)) {
                                btn.classList.add('tish-v123-minus');
                                btn.setAttribute(
                                    'aria-label', 'تقليل الكمية'
                                );
                            }

                            if (['×', '✕', 'x'].includes(t)) {
                                btn.classList.add('tish-v123-remove');
                                btn.setAttribute(
                                    'aria-label', 'حذف الصنف'
                                );
                            }
                        }
                    }
                }
            }

            updateClock();
        }

        function schedule() {

            if (scheduled) return;

            scheduled = true;
            requestAnimationFrame(enhance);
        }

        const observer = new MutationObserver(records => {

            if (records.some(record => {

                const node = record.target.nodeType === 1
                    ? record.target
                    : record.target.parentElement;

                if (node?.closest('.tish126-meta')) return false;

                return !!node?.closest('#tishSavedAccountV41')
                    || Array.from(record.addedNodes).some(n =>
                        n.nodeType === 1 &&
                        (
                            n.matches?.('#tishSavedAccountV41') ||
                            n.querySelector?.('#tishSavedAccountV41')
                        )
                    );
            })) schedule();
        });

        observer.observe(root, {
            childList: true,
            subtree: true
        });

        setInterval(updateClock, 30000);

        schedule();
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded', init126, {once:true}
        );
    } else {
        init126();
    }

})();



// TISH-V126-CARD-ACTIONS-UI

(() => {
    'use strict';

    function init(){
        const root = document.getElementById('rbPosRoot');
        const grid = document.getElementById('rbProductGrid');

        if(!root || !grid)return;

        function current(){
            const host = root.querySelector(
                '#tishInlineBatchHostV82'
            );

            if(!host || host.hidden)return null;

            const d = host.__tishDraft126;

            if(!d || d.busy || d.pending ||
               d.completed || d.conflict)return null;

            return d;
        }

        function matches(card,d){
            if(!d)return [];

            return d.items.map((line,index)=>({
                line,index
            })).filter(x =>
                Number(x.line.product_id) ===
                Number(card.dataset.productId)
            );
        }

        function sync(){
            const d = current();

            for(const card of grid.querySelectorAll(
                '.rb-product-card[data-product-id]'
            )){
                let bar = card.querySelector(
                    '.tish126-card-actions'
                );

                const visible =
                    card.classList.contains(
                        'tish-v12-account-card'
                    ) &&
                    card.classList.contains(
                        'tish-v12-new'
                    ) &&
                    matches(card,d).length > 0;

                if(!visible){
                    if(bar)bar.remove();
                    continue;
                }

                if(bar)continue;

                bar = document.createElement('span');
                bar.className = 'tish126-card-actions';

                for(const [action,label,title] of [
                    ['minus','−','إنقاص الإضافات الجديدة'],
                    ['note','✎','ملاحظة للمطبخ']
                ]){
                    const control =
                        document.createElement('span');

                    control.className =
                        'tish126-card-action tish126-'+action;

                    control.dataset.action = action;
                    control.textContent = label;
                    control.title = title;
                    control.setAttribute('aria-label',title);

                    bar.appendChild(control);
                }

                const image =
                    card.querySelector('.rb-product-image');

                (image || card).appendChild(bar);
            }
        }

        grid.addEventListener('click',async event=>{
            const btn = event.target.closest(
                '.tish126-card-action'
            );

            if(!btn)return;

            event.preventDefault();
            event.stopImmediatePropagation();

            const card = btn.closest(
                '.rb-product-card[data-product-id]'
            );

            if(!card)return;

            const d = current();
            const rows = matches(card,d);

            if(!rows.length)return;

            let selected = rows[0];

            if(rows.length > 1){
                const choice = await window.tishPosAskChoice({
                    title:'اختر الإضافة المطلوبة',
                    choices:rows.map(r=>
                        r.line.name+
                        ' × '+r.line.quantity+
                        (r.line.kitchen_notes
                            ? ' — '+r.line.kitchen_notes : '')
                    )
                });

                if(choice===null)return;

                selected = rows[choice];
            }

            const detail = {
                orderPath:d.orderPath,
                index:selected.index,
                product_id:selected.line.product_id,
                action:btn.dataset.action
            };

            if(detail.action==='note'){
                const note = await window.tishPosAskText({
                    title:'ملاحظة للمطبخ',
                    accept:'حفظ الملاحظة',
                    value:selected.line.kitchen_notes || '',
                    max:500
                });

                if(note===null)return;

                detail.note = note;
            }

            // The account may refresh while a question is open: change the
            // line only if the same one is still at the same place.
            const latest = current();

            if(latest!==d &&
               (latest?.orderPath!==d.orderPath ||
                !matches(card,latest).some(r=>
                    r.index===selected.index &&
                    r.line.product_id===selected.line.product_id &&
                    r.line.quantity===selected.line.quantity))){
                window.tishPosNotice('تغيرت الإضافات. أعد المحاولة.');
                return;
            }

            document.dispatchEvent(
                new CustomEvent(
                    'tish:inline-batch-change',
                    {detail}
                )
            );

            schedule();

        },true);

        let scheduled = false;

        function schedule(){
            if(scheduled)return;

            scheduled = true;

            requestAnimationFrame(()=>{
                scheduled = false;
                sync();
            });
        }

        document.addEventListener(
            'tish:inline-batch',schedule
        );

        const observer = new MutationObserver(schedule);

        observer.observe(grid,{
            childList:true,
            subtree:true,
            attributes:true,
            attributeFilter:['class']
        });

        schedule();
    }

    if(document.readyState==='loading'){
        document.addEventListener(
            'DOMContentLoaded',init,{once:true}
        );
    }else{
        init();
    }
})();



// TISH-V126-FIXED-SAVE

(() => {

    function init(){

        const root = document.getElementById('rbPosRoot');
        if(!root)return;

        let scheduled = false;

        function update(){

            scheduled = false;

            const panel = root.querySelector(
                '#tishSavedAccountV41'
            );

            if(!panel)return;

            const host = panel.querySelector(
                '#tishInlineBatchHostV82'
            );

            const footer = panel.querySelector(
                '.tish11-footer'
            );

            if(!host || !footer)return;

            let fixed = panel.querySelector(
                '.tish126-fixed-save'
            );

            if(!fixed){

                fixed = document.createElement('div');
                fixed.className = 'tish126-fixed-save';

                footer.parentNode.insertBefore(
                    fixed,footer
                );
            }

            if(host.hidden){
                if(fixed.childNodes.length){
                    fixed.replaceChildren();
                }
                fixed.hidden = true;
                return;
            }

            const d = host.__tishDraft126;

            if(!d)return;

            if(fixed.__draft === d)return;

            const buttons = Array.from(
                host.querySelectorAll(':scope > button')
            ).filter(btn =>
                btn.textContent.includes('حفظ') ||
                btn.textContent.includes('إرسال') ||
                btn.textContent.includes('إلغاء الأصناف')
            );

            if(!buttons.length)return;

            fixed.replaceChildren();

            for(const btn of buttons){

                const proxy = document.createElement('button');

                proxy.type = 'button';
                proxy.textContent = btn.textContent;
                proxy.disabled = btn.disabled;

                proxy.className =
                    btn.textContent.includes('إلغاء')
                    ? 'tish126-discard'
                    : 'tish126-save';

                proxy.addEventListener('click',()=>{

                    if(!btn.isConnected)return;
                    if(btn.disabled)return;
                    if(host.hidden)return;
                    if(host.__tishDraft126 !== d)return;

                    btn.click();
                });

                btn.classList.add(
                    'tish126-original-save'
                );

                fixed.appendChild(proxy);
            }

            fixed.__draft = d;
            fixed.hidden = false;
        }

        function schedule(){

            if(scheduled)return;

            scheduled = true;
            requestAnimationFrame(update);
        }

        document.addEventListener(
            'tish:inline-batch',schedule
        );

        new MutationObserver(schedule).observe(root,{
            childList:true,
            subtree:true
        });

        schedule();
    }

    if(document.readyState==='loading'){
        document.addEventListener(
            'DOMContentLoaded',init,{once:true}
        );
    }else{
        init();
    }

})();



// TISH-V130-INLINE-CANCEL-MODAL
(function(){

    'use strict';

    function make(tag,text,cls){
        const node=document.createElement(tag);
        if(text!=null)node.textContent=text;
        if(cls)node.className=cls;
        return node;
    }

    function money(cents){
        return '₪'+(Number(cents||0)/100).toFixed(2);
    }

    function safeUrl(value,base){
        const url=new URL(value,base||location.href);
        if(url.origin!==location.origin){
            throw Error('رابط العملية غير صالح.');
        }
        return url;
    }

    window.tishCancelOrderV130=function(table,orders,revalidate){

        return new Promise(resolve=>{

            const dialog=make('dialog',null,'tish130-dialog');
            dialog.dir='rtl';

            let sending=false;
            let loading=false;
            let blocked=false;
            let generation=0;
            let result=null;

            const header=make('div',null,'tish130-header');

            header.append(
                make('strong','إلغاء الطلب — '+(table.name||table.number))
            );

            const exit=make('button','×','tish130-exit');
            exit.type='button';
            header.append(exit);

            const body=make('div',null,'tish130-body');
            const footer=make('div',null,'tish130-footer');

            const back=make('button','تراجع','tish130-back');
            back.type='button';

            const submit=make(
                'button','تأكيد الإلغاء','tish130-submit'
            );
            submit.type='button';
            submit.disabled=true;

            footer.append(back,submit);
            dialog.append(header,body,footer);

            const picker=make('select');

            orders.forEach((order,index)=>{
                const option=make(
                    'option',
                    order.number+' / '+(order.invoice_number||'')
                );
                option.value=String(index);
                picker.append(option);
            });

            const info=make('div');
            const fields=make('div');
            const errorBox=make('div',null,'tish130-error');

            const departure=make('label',null,'tish130-departure');
            const departed=make('input');
            departed.type='checkbox';

            departure.append(
                departed,
                make('span','غادر الضيوف — محاولة إخلاء الطاولة بعد الإلغاء')
            );

            body.append(
                make('label','الطلب / الفاتورة'),
                picker,
                info,
                fields,
                departure,
                errorBox
            );

            let activeForm=null;

            function dismiss(){
                if(!sending)dialog.close();
            }

            back.onclick=dismiss;
            exit.onclick=dismiss;

            dialog.addEventListener('cancel',event=>{
                if(sending)event.preventDefault();
            });

            dialog.addEventListener('close',()=>{
                generation++;
                dialog.remove();
                resolve(result);
            },{once:true});

            function copySelect(source){
                const target=make('select');
                target.name=source.name;
                target.required=source.required;

                Array.from(source.options).forEach(item=>{
                    const option=make('option',item.textContent);
                    option.value=item.value;
                    option.disabled=item.disabled;
                    option.hidden=item.hidden;
                    target.append(option);
                });

                target.selectedIndex=-1;

                return target;
            }

            async function loadForm(){

                const revision=++generation;

                activeForm=null;
                loading=true;
                submit.disabled=true;
                errorBox.textContent='';
                fields.replaceChildren();
                info.replaceChildren();

                const order=orders[Number(picker.value)];

                info.append(
                    make('div',order.number,'tish130-number')
                );

                (order.items||[]).forEach(item=>{
                    const row=make('div',null,'tish130-item');

                    row.append(
                        make('span',item.name+' × '+item.quantity),
                        make('strong',money(item.total_cents))
                    );

                    info.append(row);
                });

                info.append(
                    make(
                        'div',
                        'إجمالي الطلب: '+money(order.total_cents),
                        'tish130-total'
                    )
                );

                fields.append(make('p','جاري تحميل نموذج الإلغاء...'));

                try{

                    const details=safeUrl(order.cancel_details_url);

                    const response=await fetch(details.href,{
                        credentials:'same-origin',
                        headers:{Accept:'text/html'},
                        cache:'no-store',
                        redirect:'error'
                    });

                    if(!response.ok){
                        throw Error('تعذر تحميل نموذج الإلغاء.');
                    }

                    const html=await response.text();

                    if(revision!==generation || !dialog.open)return;

                    const doc=new DOMParser()
                        .parseFromString(html,'text/html');

                    const forms=Array.from(doc.querySelectorAll('form'))
                        .filter(form=>
                            form.querySelector('[name="cancellation_reason"]')
                        );

                    if(forms.length!==1){
                        throw Error('نموذج الإلغاء غير متاح أو الصلاحية غير متاحة.');
                    }

                    const original=forms[0];

                    if(original.method.toUpperCase()!=='POST'){
                        throw Error('طريقة الإلغاء غير صالحة.');
                    }

                    const endpoint=safeUrl(
                        original.getAttribute('action'),
                        details.href
                    );

                    const token=original.querySelector('[name="_token"]');

                    if(!token || !token.value){
                        throw Error('رمز الحماية غير متاح.');
                    }

                    const form=make('form');
                    form.onsubmit=event=>event.preventDefault();

                    const reason=make('textarea');
                    reason.name='cancellation_reason';
                    reason.required=true;
                    reason.minLength=5;
                    reason.maxLength=500;
                    reason.rows=3;
                    reason.placeholder='اكتب سبب إلغاء الطلب...';

                    form.append(
                        make('label','سبب الإلغاء *'),
                        reason
                    );


                    // TISH-TABLE-AUTO-CANCEL-V1
                    let stock=null;

                    if(order.status==='confirmed'){
                        stock=make('input');
                        stock.type='hidden';
                        stock.name='stock_disposition';
                        stock.value='auto';
                        form.append(stock);

                        form.append(make(
                            'p',
                            'تتم معالجة المخزون تلقائياً حسب حالة التحضير.'
                        ));
                    }

                    fields.replaceChildren(form);

                    activeForm={
                        form,reason,stock,order,
                        endpoint,token:token.value
                    };

                    submit.disabled=false;

                }catch(error){

                    if(revision!==generation)return;

                    fields.replaceChildren();

                    errorBox.textContent=
                        error.message||'تعذر تحميل الخيارات.';

                }finally{
                    if(revision===generation)loading=false;
                }
            }

            picker.addEventListener('change',loadForm);

            submit.onclick=async function(){

                if(sending || loading || blocked || !activeForm)return;

                const data=activeForm;

                data.reason.value=data.reason.value.trim();

                if(!data.form.reportValidity())return;

                if(data.reason.value.length<5){
                    errorBox.textContent='سبب الإلغاء يجب ألا يقل عن 5 أحرف.';
                    return;
                }

                sending=true;
                submit.disabled=true;
                back.disabled=true;
                exit.disabled=true;
                picker.disabled=true;
                departed.disabled=true;
                errorBox.textContent='';
                submit.textContent='جاري تنفيذ الإلغاء...';

                let submitted=false;

                try{

                    await revalidate(data.order);

                    const payload=new FormData(data.form);
                    payload.set('_token',data.token);

                    submitted=true;

                    const response=await fetch(data.endpoint.href,{
                        method:'POST',
                        credentials:'same-origin',
                        redirect:'error',
                        headers:{
                            Accept:'application/json',
                            'X-Requested-With':'XMLHttpRequest'
                        },
                        body:payload
                    });

                    const json=await response.json();

                    if(!response.ok){

                        const messages=Object.values(
                            json.errors||{}
                        ).flat();

                        if(response.status===422){
                            submitted=false;
                        }

                        throw Error(
                            messages.join('\n') ||
                            json.message ||
                            'رفض السيرفر عملية الإلغاء.'
                        );
                    }

                    if(
                        json.ok!==true ||
                        Number(json.order_id)!==Number(data.order.id) ||
                        json.status!=='cancelled'
                    ){
                        throw Error('تعذر التحقق من نتيجة الإلغاء.');
                    }

                    result={
                        ok:true,
                        departed:departed.checked
                    };

                    dialog.close();

                }catch(error){

                    if(submitted){
                        blocked=true;
                        errorBox.textContent=
                            (error.message||'تعذر تأكيد النتيجة.')+
                            '\nأغلق النافذة وحدّث الحساب قبل أي محاولة جديدة.';
                    }else{
                        errorBox.textContent=error.message;
                    }

                }finally{

                    sending=false;

                    submit.disabled=blocked;
                    back.disabled=false;
                    exit.disabled=false;
                    picker.disabled=blocked;
                    departed.disabled=blocked;

                    submit.textContent='تأكيد الإلغاء';
                }
            };

            departed.addEventListener('change',()=>{
                if(!sending){
                    submit.textContent=departed.checked
                        ? 'إلغاء الطلب ومحاولة الإخلاء'
                        : 'تأكيد الإلغاء';
                }
            });

            document.body.append(dialog);
            dialog.showModal();

            loadForm();
        });
    };
})();


// TISH-V131-DIRECT-CLOSE
(function(){

    'use strict';

    const pending=new Set();

    window.tishCloseTableV131=async function(
        table,
        departureConfirmed=false
    ){

        if(!table || !table.close_url){
            throw Error(
                'الطاولة غير جاهزة للإخلاء أو الصلاحية غير متاحة.'
            );
        }

        const session=Number(table.session_id);

        if(!Number.isSafeInteger(session) || session<1){
            throw Error('رقم جلسة الطاولة غير صالح.');
        }

        if(!table.occupied){
            throw Error('الطاولة غير مشغولة.');
        }

        if(pending.has(session)){
            throw Error('جاري إخلاء الطاولة بالفعل.');
        }

        const endpoint=new URL(
            table.close_url,
            location.href
        );

        if(endpoint.origin!==location.origin){
            throw Error('رابط الإخلاء غير صالح.');
        }

        const token=
            document.querySelector(
                'meta[name="csrf-token"]'
            )?.content ||
            document.querySelector(
                'input[name="_token"]'
            )?.value;

        if(!token){
            throw Error(
                'رمز الحماية غير متاح. حدّث الصفحة.'
            );
        }

        if(!departureConfirmed){

            const accepted=await window.tishPosAsk(
                'هل تؤكد مغادرة الضيوف وإخلاء '+
                (table.name||'الطاولة')+'؟'
            );

            if(!accepted)return false;

            if(pending.has(session)){
                throw Error('جاري إخلاء الطاولة بالفعل.');
            }
        }

        pending.add(session);

        try{

            const response=await fetch(endpoint.href,{
                method:'POST',
                credentials:'same-origin',
                redirect:'error',
                headers:{
                    'Accept':'application/json',
                    'Content-Type':'application/json',
                    'X-CSRF-TOKEN':token,
                    'X-Requested-With':'XMLHttpRequest'
                },
                body:JSON.stringify({
                    expected_session_id:session,
                    guests_departed:true
                })
            });

            let result;

            try{
                result=await response.json();
            }catch(error){
                throw Error(
                    'تعذر التحقق من نتيجة الإخلاء. حدّث الحساب.'
                );
            }

            if(!response.ok || result.ok!==true){

                const messages=Object.values(
                    result.errors||{}
                ).flat();

                throw Error(
                    messages.join('\n') ||
                    result.message ||
                    'رفض السيرفر إخلاء الطاولة.'
                );
            }

            console.info(
                'TISH_V131_TABLE_CLOSED',
                {
                    table_id:table.id,
                    session_id:session
                }
            );

            return true;

        }finally{
            pending.delete(session);
        }
    };
})();



// One served item taken back: the bill goes down, its cost stays recorded.
window.tishReturnItem = (orderNumber, options, item) => new Promise(resolve => {
    if (!options || options.blocked) {
        window.tishPosNotice(options?.blocked || 'لا يمكن إرجاع هذا الصنف الآن.');
        resolve(false);
        return;
    }

    const quantity = Number(item.quantity);
    const step = Number.isInteger(quantity) ? 1 : 0.001;
    const round = value => Math.round((value + Number.EPSILON) * 100) / 100;
    const money = value => '₪' + value.toFixed(2);
    const key = crypto.randomUUID();
    const dialog = document.createElement('dialog');

    dialog.className = 'tish-pos-ask tish-order-details';
    dialog.dir = 'rtl';
    dialog.innerHTML = `
        <form>
            <h3></h3>
            <label>الكمية المُرجعة
                <input type="number" name="returned" min="${step}" max="${quantity}" step="${step}" value="${Math.min(1, quantity)}" inputmode="decimal" required>
            </label>
            <label>السبب
                <select name="preset">
                    <option>الزبون أرجع الصنف</option>
                    <option>الصنف لم يعجب الزبون</option>
                    <option>خطأ في تسجيل الطلب</option>
                    <option>الصنف لم يصل للزبون</option>
                    <option value="">سبب آخر</option>
                </select>
            </label>
            <label hidden>اكتب السبب<input name="reason" maxlength="500"></label>
            <p data-summary></p>
            <label class="tsa-check" hidden><input type="checkbox" name="refunded"> <span></span></label>
            <p data-note></p>
            <p role="alert" class="is-error"></p>
            <div class="tish-pos-ask-actions">
                <button type="submit">تأكيد الإرجاع</button>
                <button type="button" data-back>رجوع</button>
            </div>
        </form>`;

    const form = dialog.querySelector('form');
    const fields = form.elements;
    const submit = form.querySelector('[type=submit]');
    const back = form.querySelector('[data-back]');
    const problem = form.querySelector('[role=alert]');
    const refundBox = form.querySelector('.tsa-check');
    let sending = false;
    let done = false;
    let attempt = null;

    form.querySelector('h3').textContent = 'إرجاع صنف — ' + item.name;
    form.querySelector('[data-note]').textContent = 'تكلفة الصنف تبقى مسجلة لأنه تحضّر.'
        + (options.completes ? ' بعد الإرجاع يكتمل الطلب ' + orderNumber
            + '، وأي إضافة بعدها تكون بطلب جديد.' : '');

    const figures = () => {
        const left = Math.max(0, quantity - Number(fields.returned.value || 0));
        const total = round(options.total - round(item.total - round(item.total * left / quantity)));
        return {left: Math.round(left * 1000) / 1000, total, refund: round(Math.max(0, options.paid - total))};
    };
    const sync = () => {
        const {total, refund} = figures();
        form.querySelector('[data-summary]').textContent =
            'إجمالي الطلب: ' + money(options.total) + ' ← ' + money(total);
        refundBox.hidden = !(refund > 0);
        refundBox.querySelector('span').textContent = 'أعدت للزبون ' + money(refund) + ' نقداً';
        fields.reason.closest('label').hidden = fields.preset.value !== '';
        problem.textContent = refund > 0 && !options.can_refund
            ? 'الطلب مدفوع، ويلزم موظف لديه صلاحية الاسترداد.' : '';
        submit.disabled = sending || (refund > 0 && !options.can_refund);
    };

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    back.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => { if (sending) event.preventDefault(); });
    // Keep cashier shortcuts and scanners away from the open question.
    dialog.addEventListener('keydown', event => event.stopPropagation());
    dialog.addEventListener('close', () => { dialog.remove(); resolve(done); });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (sending) return;

        const {left, refund} = figures();
        const reason = (fields.preset.value || fields.reason.value).trim();

        if (!attempt && reason.length < 8) {
            problem.textContent = 'اكتب السبب (ثمانية أحرف على الأقل).';
            fields.reason.focus();
            return;
        }
        if (!attempt && refund > 0 && !fields.refunded.checked) {
            problem.textContent = 'أعد المبلغ للزبون ثم أكد ذلك.';
            return;
        }

        // The same attempt is repeated after a lost answer, never a second one.
        attempt ||= {
            operation: 'amend',
            amend_key: key,
            amend_item_id: item.id,
            new_quantity: left,
            expected_quantity: quantity,
            expected_total: options.total,
            amend_reason: reason,
            amend_preparation: 'prepared',
            amend_confirmed: true,
            complete_order: options.completes,
            refund_cash_confirmed: refund > 0,
            expected_refund: refund
        };
        sending = true;
        submit.disabled = back.disabled = true;
        problem.textContent = '';

        try {
            const response = await fetch(options.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('#rbPosForm [name="_token"], [name="_token"]').value
                },
                body: JSON.stringify(attempt)
            });
            const data = await response.json();

            if (!response.ok || data.ok !== true) {
                // Refused and nothing saved: the answer may be corrected.
                if (response.status < 500) attempt = null;
                throw Error(Object.values(data.errors || {}).flat()[0]
                    || data.message || 'تعذر إرجاع الصنف.');
            }
            done = true;
            dialog.close();
            window.dispatchEvent(new CustomEvent('tish:account-refresh'));
        } catch (error) {
            problem.textContent = attempt
                ? 'لم تصل نتيجة الحفظ. اضغط «إعادة المحاولة»، ولن يتكرر الإرجاع.' : error.message;
        } finally {
            sending = false;
            submit.disabled = back.disabled = false;
            submit.textContent = attempt && !done ? 'إعادة المحاولة' : 'تأكيد الإرجاع';
            for (const name of ['returned', 'preset', 'reason', 'refunded']) fields[name].disabled = !!attempt;
        }
    });

    document.body.append(dialog);
    sync();
    dialog.showModal();
    submit.focus();
});

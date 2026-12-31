(function () {
    'use strict';

    function boot() {

        const tpl = document.getElementById(
            'tishTableCenterTemplate4032'
        );

        if (!tpl || document.getElementById('tishTableCenter4032')) return;

        document.body.appendChild(tpl.content.cloneNode(true));

        const modal = document.getElementById('tishTableCenter4032');
        const grid = modal.querySelector('[data-grid]');
        const detail = modal.querySelector('[data-detail]');
        const feedback = modal.querySelector('[data-feedback]');
        const transferPicker = modal.querySelector('[data-transfer-order-picker]');

        const locationId = Number(modal.dataset.location);
        const csrf = modal.dataset.csrf;

        let tables = [];
        let selected = null;
        let busy = false;
        let refreshing = false;
        let lastSignature = '';
        let opener = null;
        let fromPicker = false;
        let stale = true;

        // TISH-FAST-TABLE-CENTER-V40.3.3

        let lastFetchedAt = null;
        let printFrame = null;

        // TISH-PRINT-V40.3.4

        let detailSnapshot = null;

        const money = cents =>
            '₪' + (Number(cents || 0) / 100).toFixed(2);

        function element(tag, text, cls) {
            const node = document.createElement(tag);
            if (text !== undefined) node.textContent = text;
            if (cls) node.className = cls;
            return node;
        }

        function button(text, fn, cls) {
            const node = element('button',text,cls);
            node.type = 'button';
            node.addEventListener('click',fn);
            return node;
        }

        function action(text,url) {
            const node = element('a',text,'t4032-action');
            node.href = url;
            return node;
        }

        function say(message) {
            feedback.textContent = message || '';
        }

        function currentSession(table) {
            return tables.find(t=>t.id===table.id && t.session_id===table.session_id
                && t.occupied===table.occupied);
        }

        function isReview(table) {
            return table.requires_review || table.pending_payment;
        }

        function state(table) {
            if (!table.occupied) return 'متاحة';
            if (isReview(table)) return 'بحاجة مراجعة';
            if (table.due_cents > 0) return 'غير مسوّاة';
            if (table.open_orders > 0) return 'طلب مفتوح';
            return 'الحساب مسوّى';
        }

        async function json(url, options = {}) {

            const response = await fetch(url,{
                credentials:'same-origin',
                cache:'no-store',
                ...options,
                headers:{
                    'Accept':'application/json',
                    'X-Requested-With':'XMLHttpRequest',
                    'X-CSRF-TOKEN':csrf,
                    ...(options.headers || {})
                }
            });

            let data;

            try { data = await response.json(); }
            catch (_) { throw new Error('تعذر قراءة رد السيرفر.'); }

            if (!response.ok) {
                const errors = Object.values(data.errors || {}).flat();
                throw new Error(
                    errors[0] || data.message || 'تعذر تنفيذ العملية.'
                );
            }

            return data;
        }


        async function freshFeed(tableId = null, withItems = false) {

            const controller = new AbortController();

            const timer = setTimeout(
                ()=>controller.abort(),
                12000
            );

            try {


                const url = new URL(
                    modal.dataset.feed,
                    location.href
                );

                if (tableId !== null) {
                    url.searchParams.set('table_id',String(tableId));
                }

                if (withItems && tableId !== null) {
                    url.searchParams.set('with_items','1');
                }

                const data = await json(
                    url.href,
                    {signal:controller.signal}
                );


                if (
                    Number(data.location_id)!==locationId
                    || !Array.isArray(data.tables)
                ) {

                    throw new Error(
                        'تعذر مطابقة بيانات الفرع.'
                    );
                }

                return data;

            } catch(error) {

                if (error.name==='AbortError') {

                    throw new Error(
                        'الاتصال بطيء. اضغط تحديث لإعادة المحاولة.'
                    );
                }

                throw error;

            } finally {

                clearTimeout(timer);
            }
        }

        async function post(url,payload) {
            return json(url,{
                method:'POST',
                headers:{'Content-Type':'application/json'},
                body:JSON.stringify({
                    location_id:locationId,
                    ...payload
                })
            });
        }

        function renderGrid() {

            grid.replaceChildren();

            const occupied = tables.filter(t=>t.occupied).length;

            modal.querySelector('[data-count="total"]').textContent = tables.length;
            modal.querySelector('[data-count="free"]').textContent = tables.length-occupied;
            modal.querySelector('[data-count="busy"]').textContent = occupied;

            tables.forEach(table=>{

                const card = button('',()=>{
                    if (selected !== table.id) {
                        detailSnapshot = null;
                    }

                    selected = table.id;
                    renderGrid();
                    renderDetail();
                    // TISH-AUTO-TABLE-ITEMS-V3
                    if (table.occupied && table.account_url) {
                        readItemDetails(table);
                    }
                },'t4032-card');

                if (table.occupied) {
                    card.classList.add(
                        isReview(table)
                            ? 'review'
                            : table.due_cents > 0
                                ? 'due'
                                : 'settled'
                    );
                }

                card.classList.toggle('selected',table.id===selected);

                card.append(
                    element('span',String(table.number),'t4032-number'),
                    element('strong',table.name),
                    element('small',state(table)),
                    element(
                        'span',
                        table.occupied
                            ? money(table.total_cents)
                            : table.capacity+' مقاعد',
                        'money'
                    )
                );

                if (table.occupied) {
                    card.append(element(
                        'small',
                        'المتبقي: '+money(table.due_cents)
                    ));
                }

                grid.append(card);
            });
        }

        function refreshOrders() {
            window.dispatchEvent(
                new CustomEvent('tish:order-popup-closed')
            );
            window.dispatchEvent(new CustomEvent('tish:account-refresh'));
        }

        modal.querySelector('[data-merge-tables]')?.addEventListener('click',()=>{
            if (busy) return;
            if (!window.tishOpenTableMerge) {
                say('حدّث صفحة الكاشير لتحميل نافذة دمج الطاولات.');
                return;
            }
            if (window.tishOpenTableMerge()) modal.close();
        });

        transferPicker?.addEventListener('click',async ()=>{
            if (busy || stale) {
                say('انتظر تحديث بيانات الطاولات قبل النقل.');
                return;
            }

            const choices = tables.flatMap(table=>table.orders
                .filter(order=>order.transfer_url)
                .map(order=>({table,order})));
            if (!choices.length) {
                window.tishPosNotice('لا يوجد طلب متاح للنقل. يمكنك نقل طلب صالة محفوظ من الكاشير بحالة مسودة أو مؤكد.');
                return;
            }

            const index = await window.tishPosAskChoice({
                title:'اختر الطلب المراد نقله',
                choices:choices.map(({table,order})=>
                    table.name+' — '+order.number+' — '+money(order.total_cents))
            });
            if (index===null) return;

            const {table,order} = choices[index];
            // The hall keeps polling while the order list is open.
            const current = currentSession(table);
            if (busy || stale || !current?.orders.some(o=>o.id===order.id && o.transfer_url)) {
                say('تغيّر الطلب. حدّث البيانات وأعد اختياره.');
                return;
            }
            selected = current.id;
            detailSnapshot = null;
            renderGrid();
            renderDetail(order.id);
        });

        function transferForm(table,order,container) {

            const old = container.querySelector('.t4032-transfer');

            if (old) {
                old.remove();
                return;
            }

            const form = element('form',undefined,'t4032-transfer');

            const destination = element('select');
            destination.required = true;
            destination.setAttribute('aria-label','الطاولة الجديدة');

            destination.append(new Option('اختر الطاولة الجديدة',''));

            const canJoin = transferPicker.dataset.occupied==='1';
            const destinations = tables.filter(t=>t.id!==table.id && (!t.occupied || canJoin));
            if (!destinations.length) {
                window.tishPosNotice('لا توجد طاولة أخرى متاحة للنقل.');
                return;
            }
            destinations.forEach(t=>{
                destination.append(new Option(
                    t.name + (t.occupied ? ' — مشغولة':' — متاحة'),
                    String(t.id)
                ));
            });

            const reason = element('textarea');
            reason.setAttribute('aria-label','سبب نقل الطلب');
            reason.placeholder = 'سبب نقل الطلب (8 أحرف على الأقل)';
            reason.minLength = 8;
            reason.maxLength = 300;
            reason.required = true;
            reason.rows = 2;

            const label = element('label');
            const accept = element('input');
            accept.type = 'checkbox';
            label.hidden = true;
            destination.addEventListener('change',()=>{
                accept.checked = false;
                label.hidden = !destinations.find(t=>t.id===Number(destination.value))?.occupied;
            });

            label.append(
                accept,
                document.createTextNode(
                    ' أوافق على ضم الطلب للجلسة الحالية إذا كانت الطاولة مشغولة.'
                )
            );

            const submit = element('button','تأكيد نقل الطلب','primary');
            submit.type = 'submit';

            form.append(destination,reason,label,submit);

            form.addEventListener('submit',async event=>{

                event.preventDefault();

                if (busy || stale) {
                    say('حدّث البيانات قبل تنفيذ النقل.');
                    return;
                }

                const target = destinations.find(
                    t=>t.id===Number(destination.value)
                );

                if (!target || !form.reportValidity()) return;

                const stillCurrent = () => currentSession(target)
                    && currentSession(table)?.orders.some(o=>
                        o.id===order.id && o.transfer_url===order.transfer_url);
                if (!stillCurrent()) {
                    say('تغيّرت حالة الطاولات. أعد اختيار الطلب والوجهة.');
                    return;
                }

                if (target.occupied && !accept.checked) {
                    say('يجب تأكيد النقل إلى طاولة مشغولة.');
                    return;
                }

                if (!await window.tishPosAsk(
                    'نقل '+order.number+' إلى '+target.name+'؟'
                )) return;

                if (busy || stale || !form.isConnected || !stillCurrent()) {
                    say('تغيرت البيانات. راجعها ثم أعد النقل.');
                    return;
                }

                busy = true;
                submit.disabled = true;

                try {

                    await post(order.transfer_url,{
                        restaurant_table_id:target.id,
                        reason:reason.value.trim(),
                        accept_occupied:target.occupied && accept.checked
                    });

                    form.remove();
                    selected = target.id;

                    say('تم نقل الطلب بنجاح.');
                    refreshOrders();

                } catch(error) {
                    say(error.message);
                } finally {
                    busy = false;
                    submit.disabled = false;
                    await load(true);
                }
            });

            container.append(form);
            destination.focus();
        }

        async function closeTable(table) {

            if (busy || stale || !table.close_url) return;

            const accepted = await window.tishPosAsk(
                'هل تؤكد مغادرة الضيوف وإخلاء '+table.name+' بعد تسوية الحساب؟'
            );

            if (!accepted || busy) return;

            busy = true;

            try {

                const result = await post(table.close_url,{
                    expected_session_id:table.session_id,
                    guests_departed:true
                });

                say(result.message);
                refreshOrders();

            } catch(error) {
                say(error.message);
            } finally {
                busy = false;
                await load(true);
            }
        }


        // TISH-DIRECT-TABLE-ORDER-V510576

        async function returnToPicker(table) {

            if (busy || stale || refreshing) {
                say('حدّث حالة الطاولات قبل فتح الطلب.');
                return;
            }

            if (
                typeof window.tishStartTableOrderV510576
                !== 'function'
            ) {
                say('حدّث صفحة الكاشير لتحميل واجهة الطلبات الجديدة.');
                return;
            }

            busy = true;

            try {

                const data = await freshFeed(table.id);

                const current = data.tables.find(
                    t => Number(t.id) === Number(table.id)
                );

                if (
                    !current
                    || Number(data.location_id) !== locationId
                ) {
                    throw new Error('الطاولة غير متاحة في هذا الفرع.');
                }

                if (
                    current.occupied !== table.occupied
                    || current.session_id !== table.session_id
                ) {
                    throw new Error(
                        'تغيرت حالة الطاولة. حدّث البيانات وحاول مجدداً.'
                    );
                }

                modal.close();

                const picker =
                    document.getElementById('tishTablePicker');

                if (picker?.open) {

                    picker.querySelector('.ttp-close')?.click();

                    if (picker.open) {
                        modal.showModal();

                        throw new Error(
                            'أكمل العملية الحالية في نافذة الطاولات أولاً.'
                        );
                    }
                }

                const started =
                    await window.tishStartTableOrderV510576(
                        current.id
                    );

                if (!started) {

                    if (!modal.open) {
                        modal.showModal();
                    }

                    say('لم يتم فتح طلب جديد.');

                    return;
                }

                console.info(
                    'TISH_DIRECT_TABLE_ORDER_V510576',
                    {
                        table_id:current.id,
                        table_name:current.name,
                        occupied:current.occupied
                    }
                );

            } catch(error) {

                if (!modal.open) {
                    modal.showModal();
                }

                say(error.message);

            } finally {

                busy = false;

                if (modal.open) {
                    await load(true);
                }
            }
        }


        async function readSingleAccount(table) {

            const data = await freshFeed(table.id,true);

            if (data.tables.length !== 1) {
                throw new Error('تعذر قراءة حساب الطاولة المحددة.');
            }

            const current = data.tables[0];

            if (
                current.id !== table.id
                || !current.occupied
                || current.session_id !== table.session_id
            ) {
                throw new Error(
                    'تغيرت جلسة الطاولة. حدّث البيانات أولًا.'
                );
            }

            // Update only the selected table.
            // Never replace the full dining room grid.

            tables = tables.map(t=>
                t.id===current.id ? {
                    ...current,
                    orders:current.orders.map(o=>({
                        ...o,
                        items:null
                    }))
                } : t
            );

            return {
                table:current,
                generatedAt:data.generated_at
            };
        }

        async function readItemDetails(table) {

            if (busy) return;

            busy = true;

            say('جاري قراءة تفاصيل الطاولة...');

            try {

                const result = await readSingleAccount(table);

                if (selected === table.id) {
                    detailSnapshot = result;
                    say('');
                }

            } catch(error) {
                say(error.message);
            } finally {
                busy = false;
                renderGrid();
                renderDetail();
            }
        }


        // TISH-COMPACT-BILL-V40361

        async function printFreshAccount(table) {

            if (busy) return;
            busy=true;

            let frame=null;
            const abort=new AbortController();
            const timer=setTimeout(()=>abort.abort(),12000);

            say('جاري تجهيز الكشف...');

            try {

                const width=modal.querySelector('[data-bill-width]')?.value==='58'?58:80;

                const url=new URL(modal.dataset.feed,location.href);
                url.searchParams.set('table_id',table.id);
                url.searchParams.set('expected_session_id',table.session_id);
                url.searchParams.set('compact_bill','1');
                url.searchParams.set('width',width);

                const response=await fetch(url.href,{
                    credentials:'same-origin',
                    cache:'no-store',
                    signal:abort.signal,
                    headers:{
                        Accept:'text/html',
                        'X-Requested-With':'XMLHttpRequest'
                    }
                });

                if(!response.ok)throw new Error(
                    'تعذر تجهيز الكشف. تحقق من الجلسة والصلاحية.'
                );

                const html=await response.text();

                if(!html.includes('data-document="table-bill"')){
                    throw new Error('استجابة الطباعة غير صالحة.');
                }

                clearTimeout(timer);

                if(printFrame)printFrame.remove();

                frame=document.createElement('iframe');
                frame.title='كشف حساب الطاولة';
                frame.setAttribute('sandbox','allow-same-origin allow-modals');
                Object.assign(frame.style,{
                    position:'fixed',left:'-10000px',top:'0',
                    width:width+'mm',height:'200mm',border:'0'
                });

                printFrame=frame;

                await new Promise((resolve,reject)=>{
                    const timeout=setTimeout(
                        ()=>reject(new Error('تعذر تحميل الكشف.')),12000
                    );
                    frame.addEventListener('load',()=>{
                        clearTimeout(timeout);
                        resolve();
                    },{once:true});
                    frame.srcdoc=html;
                    document.body.appendChild(frame);
                });

                const doc=frame.contentDocument;
                const receipt=doc?.querySelector('[data-document="table-bill"]');

                if(!receipt)throw new Error('كشف الحساب غير متاح.');

                if(doc.fonts?.ready){
                    await Promise.race([
                        doc.fonts.ready,
                        new Promise(r=>setTimeout(r,1200))
                    ]);
                }


                // TISH-COMPACT-TABLE-PRINT-V50970

                const compactCss=doc.createElement('style');

                compactCss.textContent=`
                    html, body {
                        width: ${width}mm !important;
                        height: auto !important;
                        min-height: 0 !important;
                        max-height: none !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        background: #fff !important;
                        color: #000 !important;
                        overflow: visible !important;
                    }

                    [data-document="table-bill"] {
                        width: ${width === 58 ? 46 : 64}mm !important;
                        max-width: ${width === 58 ? 46 : 64}mm !important;
                        height: auto !important;
                        min-height: 0 !important;
                        max-height: none !important;
                        margin: 0 auto !important;
                        padding: 0.5mm 0 !important;
                        box-sizing: border-box !important;
                        font-size: ${width === 58 ? 10 : 11}px !important;
                        line-height: 1.15 !important;
                        border: 0 !important;
                        box-shadow: none !important;
                        overflow: visible !important;
                    }

                    [data-document="table-bill"] header,
                    [data-document="table-bill"] footer,
                    [data-document="table-bill"] section {
                        min-height: 0 !important;
                        height: auto !important;
                        padding-top: 1px !important;
                        padding-bottom: 1px !important;
                        margin-top: 1px !important;
                        margin-bottom: 1px !important;
                    }

                    [data-document="table-bill"] h1 {
                        font-size: 16px !important;
                        line-height: 1.2 !important;
                        margin: 1px 0 !important;
                    }

                    [data-document="table-bill"] h2,
                    [data-document="table-bill"] h3 {
                        font-size: 13px !important;
                        line-height: 1.2 !important;
                        margin: 1px 0 !important;
                    }

                    [data-document="table-bill"] p {
                        margin: 1px 0 !important;
                    }

                    [data-document="table-bill"] img {
                        max-height: 10mm !important;
                        max-width: 20mm !important;
                        object-fit: contain !important;
                    }

                    [data-document="table-bill"] table {
                        width: 100% !important;
                        border-collapse: collapse !important;
                        margin: 1px 0 !important;
                    }

                    [data-document="table-bill"] td,
                    [data-document="table-bill"] th {
                        padding: 1px 1px !important;
                        line-height: 1.15 !important;
                        vertical-align: top !important;
                        font-size: inherit !important;
                    }

                    [data-document="table-bill"] hr {
                        margin: 1px 0 !important;
                    }

                    [data-document="table-bill"] tr {
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }

                    @media print {
                        html, body {
                            width: 100% !important;
                            height: auto !important;
                            margin: 0 !important;
                            padding: 0 !important;
                        }

                        [data-document="table-bill"] {
                            box-shadow: none !important;
                        }
                    }
                `;

                doc.head.append(compactCss);

                const printWindow=frame.contentWindow;

                // Allow the compact layout to settle before measuring.
                await new Promise(resolve => {
                    printWindow.requestAnimationFrame(() => {
                        printWindow.requestAnimationFrame(resolve);
                    });
                });

                const rect=receipt.getBoundingClientRect();

                const contentPx=Math.max(
                    rect.height,
                    receipt.scrollHeight
                );

                if (!Number.isFinite(contentPx) || contentPx <= 0) {
                    throw new Error('تعذر تحديد ارتفاع كشف الحساب.');
                }

                const h=Math.max(
                    25,
                    Math.ceil(contentPx * 25.4 / 96) + 2
                );

                frame.style.height=h+'mm';

                const css=doc.createElement('style');

                css.textContent=
                    '@page{size:auto;margin:0}';

                doc.head.append(css);

                console.info('TISH_TABLE_PRINT_V50970',{
                    width_mm:width,
                    content_height_mm:
                        Math.round(contentPx*25.4/96),
                    paper_height_mm:h
                });


                const win=frame.contentWindow;

                win.addEventListener('afterprint',()=>{
                    frame.remove();
                    if(printFrame===frame)printFrame=null;
                },{once:true});

                win.focus();
                win.print();
                say('');

            }catch(error){

                if(frame)frame.remove();
                if(printFrame===frame)printFrame=null;

                say(error.name==='AbortError'
                    ?'الاتصال بطيء. حاول مجددًا.'
                    :error.message);

            }finally{
                clearTimeout(timer);
                busy=false;
                renderDetail();
            }
        }

        function renderDetail(transferOrderId = null) {

            const table = tables.find(t=>t.id===selected);

            detail.replaceChildren();

            if (!table) {
                detail.append(element(
                    'p','اختر طاولة لعرض حسابها وطلباتها.'
                ));
                return;
            }

            detail.append(
                element('h3',table.name+' — '+state(table))
            );

            if (table.group_name) {
                detail.append(element(
                    'small','مجموعة: '+table.group_name
                ));
            }

            if (!table.occupied) {

                detail.append(
                    element('p','الطاولة جاهزة لاستقبال طلب جديد.'),
                    button('+ تسجيل طلب جديد على الطاولة',()=>{
                        returnToPicker(table);
                    },'primary')
                );

                return;
            }

            detail.append(element(
                'small',
                'عدد الضيوف: '+table.guests+
                ' | الطلبات المفتوحة: '+table.open_orders
            ));

            const balances = element('div',undefined,'t4032-balances');

            [
                ['الإجمالي',table.total_cents],
                ['المدفوع',table.paid_cents],
                [table.settlement_enabled
                    ? 'المتبقي المالي'
                    : 'المتبقي',table.due_cents],

                ...(table.settlement_enabled ? [
                    ['الآجل المعتمد',table.approved_credit_cents || 0],
                    ['غير المسوّى',table.unsettled_cents || 0]
                ] : [])
            ].forEach(([name,value])=>{
                const cell = element('div');
                cell.append(
                    element('small',name),
                    element('b',money(value))
                );
                balances.append(cell);
            });

            detail.append(balances);

            const actions = element('div',undefined,'t4032-actions');

            actions.append(
                button('+ تسجيل طلب إضافي مستقل',()=>{
                    returnToPicker(table);
                },'primary')
            );


            if (table.account_url) {

                const print = button(
                    'طباعة كشف الحساب',
                    ()=>printFreshAccount(table)
                );

                print.disabled = busy;

                actions.append(print);


                const details = button(
                    'تفاصيل الأصناف',
                    ()=>readItemDetails(table)
                );

                details.disabled = busy;

                actions.append(details);

            }


            if (table.close_url) {

                const close = button('إخلاء الطاولة',()=>{
                    closeTable(table);
                });

                close.disabled = stale || busy;

                actions.append(close);

            } else {

                actions.append(element(
                    'small',
                    'الإخلاء متاح بعد إكمال الطلبات وتسوية الحساب وبالصلاحية المطلوبة.'
                ));
            }

            detail.append(actions);

            if (isReview(table)) {
                detail.append(element(
                    'p',
                    'توجد بيانات حساب أو دفعة تحتاج مراجعة.'
                ));
            }

            table.orders.forEach(order=>{

                const row = element('article',undefined,'t4032-order');
                const heading = element('div',undefined,'t4032-order-head');

                const statusLabels = {
                    draft:'مسودة',
                    confirmed:'مؤكد',
                    completed:'مكتمل',
                    cancelled:'ملغى'
                };

                heading.append(
                    element('strong',order.number),
                    element(
                        'span',
                        (statusLabels[order.status] || order.status)
                        +' | '+money(order.total_cents)
                    )
                );

                row.append(
                    heading,
                    element(
                        'small',
                        'المتبقي: '+money(order.due_cents)
                    )
                );

                // TISH-TABLE-SETTLEMENT-V510568R2
                if (
                    table.settlement_enabled
                    && Number(order.approved_credit_cents || 0) > 0
                ) {
                    row.append(element(
                        'small',
                        'آجل معتمد: '+money(order.approved_credit_cents)
                    ));
                }

                if (order.invoice_number) {

                    row.append(element(
                        'small',
                        'الفاتورة: '+order.invoice_number
                    ));
                }


                if (
                    detailSnapshot
                    && detailSnapshot.table.id===table.id
                    && detailSnapshot.table.session_id===table.session_id
                ) {

                    const snapshotOrder =
                        detailSnapshot.table.orders.find(
                            o=>o.id===order.id
                        );

                    if (
                        snapshotOrder
                        && Number(snapshotOrder.total_cents)
                            === Number(order.total_cents)
                    ) {

                        if (Array.isArray(snapshotOrder.items)) {

                            const items=element(
                                'div',undefined,'t4034-items'
                            );

                            for (const item of snapshotOrder.items) {

                                const itemRow=element(
                                    'div',undefined,'t4034-item'
                                );

                                itemRow.append(
                                    element(
                                        'span',
                                        item.name+' × '+item.quantity
                                    ),
                                    element(
                                        'b',
                                        money(item.total_cents)
                                    )
                                );

                                items.append(itemRow);
                            }

                            row.append(items);

                        } else {

                            row.append(element(
                                'small',
                                'تفاصيل الأصناف غير متاحة بالصلاحية الحالية.'
                            ));
                        }

                    } else {

                        row.append(element(
                            'small',
                            'تغير الطلب — اضغط تفاصيل الأصناف للتحديث.'
                        ));
                    }
                }

                const controls = element('div',undefined,'t4032-actions');

                // TISH-TABLE-SETTLEMENT-V510570
                if (order.settlement_url && !stale) {

                    const settlement = element(
                        'a','تسجيل على حساب عميل'
                    );

                    settlement.href = order.settlement_url;
                    settlement.target = '_blank';
                    settlement.rel = 'noopener noreferrer';

                    controls.append(settlement);
                }

                if (order.details_url) {
                    controls.append(action(
                        'إدارة الطلب والمدفوعات',
                        order.details_url
                    ));
                }

                if (order.amend_url) {
                    controls.append(action(
                        'تعديل الأصناف',
                        order.amend_url
                    ));
                }

                if (order.collect_url) {

                    const collect = element(
                        'button',
                        'تحصيل دفعة'
                    );

                    collect.type = 'button';

                    // Reuse the existing POS collection handler.

                    collect.dataset.tishTransfer = order.collect_url;
                    collect.dataset.location = String(locationId);
                    collect.disabled = stale;

                    controls.append(collect);
                }

                if (transferPicker && order.transfer_url) {
                    controls.append(button(
                        'نقل الطلب',
                        ()=>transferForm(table,order,row)
                    ));
                }

                row.append(controls);
                detail.append(row);
                if (transferPicker && order.transfer_url && order.id===transferOrderId) {
                    transferForm(table,order,row);
                }
            });

            if (!table.orders.length) {
                detail.append(element(
                    'p','لا توجد طلبات مسجلة في الجلسة.'
                ));
            }
        }

        async function load(force=false,prefetch=false) {

            if (
                refreshing || busy
                || (!modal.open && !prefetch)
            ) return;

            refreshing = true;

            try {

                const data = await freshFeed();

                if (Number(data.location_id)!==locationId) {
                    throw new Error('رد الفرع غير مطابق.');
                }

                tables = data.tables;
                lastFetchedAt = data.generated_at;
                stale = false;

                const signature = JSON.stringify(tables);

                const editing = !!detail.querySelector('.t4032-transfer');

                if (force || signature!==lastSignature) {

                    if (!tables.some(t=>t.id===selected)) {
                        selected = null;
                    }

                    renderGrid();

                    // Never replace an open transfer form
                    // during automatic polling.

                    if (!editing) {
                        renderDetail();
                        lastSignature = signature;
                        const activeTable = tables.find(
                            t => t.id === selected
                        );

                        if (
                            modal.open &&
                            activeTable?.occupied &&
                            activeTable.account_url &&
                            !busy
                        ) {
                            await readItemDetails(activeTable);
                        }
                    }
                }

                modal.querySelector('[data-updated]').textContent =
                    'متصل — آخر تحديث الآن';

            } catch(error) {

                stale = true;

                modal.querySelector('[data-updated]').textContent =
                    'تعذر التحديث — البيانات قديمة';

                say(error.message);

                if (!detail.querySelector('.t4032-transfer')) {
                    renderDetail();
                }

            } finally {
                refreshing = false;
            }
        }

        function open(source,insidePicker=false) {

            opener = source;
            fromPicker = insidePicker;
            detailSnapshot = null;
            lastSignature = '';
            stale = true;

            if (!modal.open) modal.showModal();

            say('');
            modal.querySelector('.t4032-body').scrollTop = 0;

            if (tables.length) {

                renderGrid();
                renderDetail();

                modal.querySelector('[data-updated]').textContent =
                    'آخر بيانات محفوظة — جاري التحقق...';

            } else {

                grid.replaceChildren();

                detail.textContent =
                    'جاري تحميل بيانات الصالة...';
            }

            load(true);
        }


        
        // TISH-DIRECT-ACTIONS-V100

        window.tishPrintTableV100 = async function(table){

            if(busy)return;

            await printFreshAccount(table);
        };

        window.tishCloseTableV100 = async function(table){

            if(busy || stale || !table.close_url)return;

            await closeTable(table);
        };

        window.tishOpenTableAccountV4033 = function(url,source) {


            if (source?.dataset?.t4033FullAccount==='1') {
                return false;
            }

            const match = url.pathname.match(
                /^\/restaurant\/(?:pos\/)?tables\/(\d+)\/account\/?$/
            );

            if (!match) return false;

            const requestedLocation = url.searchParams.get(
                'location_id'
            );

            if (
                requestedLocation
                && Number(requestedLocation)!==locationId
            ) return false;

            // Do not intercept explicit print or export routes.

            for (const key of url.searchParams.keys()) {
                if (key!=='location_id') return false;
            }

            selected = Number(match[1]);

            open(source,false);

            if (tables.some(t=>t.id===selected)) {
                renderDetail();
            }

            return true;
        };

        // One lightweight prefetch per page load.
        // Polling continues only while the modal is open.

        function prefetchTables() {

            if (!document.hidden && !tables.length) {
                load(false,true);
            }
        }

        if ('requestIdleCallback' in window) {

            window.requestIdleCallback(
                prefetchTables,
                {timeout:2500}
            );

        } else {

            setTimeout(prefetchTables,1500);
        }

        modal.querySelectorAll('[data-close]').forEach(node=>{
            node.addEventListener('click',()=>{
                if (!busy) modal.close();
            });
        });

        modal.querySelector('[data-refresh]')
            .addEventListener('click',()=>load(true));

        modal.addEventListener('cancel',event=>{
            if (busy) event.preventDefault();
        });

        window.addEventListener(
            'tish:order-popup-closed',
            ()=>load(true)
        );

        window.setInterval(()=>{
            if (modal.open) load();
        },8000);

        // Always provide a stable launch button
        // in the cashier itself.

        const quickbar = document.querySelector(
            '.rb-pos-header-actions'
        );

        if (quickbar && !document.getElementById('t4032Launch')) {

            const launch = button(
                'إدارة الصالة',
                ()=>open(launch,false),
                't4032-launch'
            );

            launch.id = 't4032Launch';

            // Tables are one tap away in the strip; the full hall is a side tool.
            (document.querySelector('.rb-pos-more-tools-items') || quickbar).append(launch);

            // TISH-HIDE-TABLE-SHORTCUT-V4037
            const oldTableShortcut =
                document.getElementById('rbTableOrderBtn');

            if (oldTableShortcut) {
                oldTableShortcut.hidden = true;
                oldTableShortcut.tabIndex = -1;
                oldTableShortcut.setAttribute(
                    'aria-hidden','true'
                );
            }
        }

        // Integrate with the existing live table picker
        // without replacing its choice / merge logic.

        function mountPickerButton() {

            if (document.getElementById('t4032PickerLaunch')) {
                return true;
            }

            const headings = Array.from(
                document.querySelectorAll('h1,h2,h3,h4,strong,span,div')
            ).filter(node=>
                !node.childElementCount
                && node.textContent.trim()==='طاولات المطعم'
                && !modal.contains(node)
            );

            if (headings.length!==1) return false;

            const heading = headings[0];

            const parent = heading.parentElement;

            if (!parent) return false;

            const launch = button(
                'إدارة الحسابات والطاولات',
                ()=>open(launch,true),
                't4032-launch'
            );

            launch.id = 't4032PickerLaunch';
            launch.style.marginTop = '6px';

            parent.append(launch);

            return true;
        }

        if (!mountPickerButton()) {

            const observer = new MutationObserver(()=>{

                if (mountPickerButton()) {
                    observer.disconnect();
                }
            });

            observer.observe(document.body,{
                childList:true,
                subtree:true
            });
        }
    }

    if (document.readyState==='loading') {
        document.addEventListener('DOMContentLoaded',boot,{once:true});
    } else {
        boot();
    }
})();

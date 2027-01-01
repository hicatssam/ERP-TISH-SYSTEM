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

        const body = modal.querySelector('.t4032-body');
        const search = modal.querySelector('[data-table-search]');
        const filters = modal.querySelectorAll('[data-filter]');
        const listButton = modal.querySelector('[data-list]');
        let filter = 'total';
        const paper = modal.querySelector('[data-paper]');
        let activeOrderId = null;
        let inlineEditor = null;

        const locationId = Number(modal.dataset.location);
        const csrf = modal.dataset.csrf;

        let tables = [];
        let selected = null;
        let busy = false;
        let refreshing = false;
        let lastSignature = '';
        let lastDetailSignature = '';
        let stale = true;

        // TISH-FAST-TABLE-CENTER-V40.3.3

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

        function normalize(value) {
            return String(value ?? '').toLowerCase().trim()
                .replace(/[٠-٩]/g, digit=>String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit)));
        }

        function matchesTable(table, filter, query) {
            if (filter==='free' && table.occupied || filter==='busy' && !table.occupied) return false;
            if (!query) return true;
            return [table.name, table.number, table.group_name].some(v=>normalize(v).includes(query))
                || table.orders.some(o=>[o.number,o.invoice_number].some(v=>normalize(v).includes(query)));
        }

        function resetSearch() {
            filter = 'total';
            search.value = '';
        }

        function mayLeaveTransfer() {
            const form=detail.querySelector('.t4032-transfer');
            if (!form) return true;
            form.scrollIntoView({block:'nearest'});
            say('أكمل النقل أو اضغط تراجع أولًا.');
            return false;
        }

        // Keep the selected order stable even if a global cashier shortcut fires.
        function lockEditor(form,locked) {
            for (const node of modal.querySelectorAll(
                '.t4032-head,.t4032-hall,.t4032-title,.t4032-tabs,.t4032-dock,.t4032-line,.t4032-options'
            )) node.inert=locked;
            modal.classList.toggle('t4032-editing',locked);
            if (locked) form.querySelector('button:not(:disabled)')?.focus({preventScroll:true});
        }

        // Do not route cashier keyboard shortcuts behind the open hall.
        modal.addEventListener('keydown',event=>event.stopPropagation());
        search.addEventListener('input',renderGrid);
        filters.forEach(node=>node.addEventListener('click',()=>{
            filter = node.dataset.filter;
            renderGrid();
        }));
        listButton.addEventListener('click',()=>{
            if (busy || !mayLeaveTransfer()) return;
            selected = null;
            activeOrderId = null;
            detailSnapshot = null;
            resetSearch();
            renderGrid();
            renderDetail();
            search.focus();
        });

        function renderGrid() {
            const focused = grid.contains(document.activeElement)
                ? document.activeElement.dataset.hallId : null;
            grid.replaceChildren();
            const occupied = tables.filter(t=>t.occupied).length;
            modal.querySelector('[data-count="total"]').textContent = tables.length;
            modal.querySelector('[data-count="free"]').textContent = tables.length-occupied;
            modal.querySelector('[data-count="busy"]').textContent = occupied;
            filters.forEach(node=>node.setAttribute('aria-pressed',String(node.dataset.filter===filter)));

            const query = normalize(search.value);
            const visible = tables.filter(t=>matchesTable(t,filter,query));
            if (!visible.length) grid.append(element('p',tables.length
                ? 'لا توجد نتائج. جرّب رقمًا آخر أو اختر الكل.' : 'لا توجد طاولات في الفرع.'));

            visible.forEach(table=>{
                const card = button('',()=>{
                    if (busy || !mayLeaveTransfer()) return;
                    if (selected !== table.id) {
                        detailSnapshot = null;
                        activeOrderId = null;
                    }
                    say('');
                    selected = table.id;
                    lastDetailSignature = JSON.stringify(table);
                    renderGrid();
                    renderDetail();
                    detail.scrollTop = 0;
                    if (table.occupied && table.account_url) readItemDetails(table);
                },'t4032-card');
                card.dataset.hallId = String(table.id);
                card.setAttribute('aria-pressed',String(table.id===selected));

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

                const caption=isReview(table) ? state(table)
                    : table.occupied && table.due_cents>0 ? 'متبقي '+money(table.due_cents)
                    : table.occupied ? state(table) : 'متاحة · '+table.capacity+' مقاعد';
                card.append(element('strong',table.name),
                    element('small',caption+(table.group_name?' · مجموعة':'')));
                grid.append(card);
                if (card.dataset.hallId===focused) card.focus({preventScroll:true});
            });
        }

        function refreshOrders() {
            window.dispatchEvent(
                new CustomEvent('tish:order-popup-closed')
            );
            window.dispatchEvent(new CustomEvent('tish:account-refresh'));
        }

        modal.querySelector('[data-merge-tables]')?.addEventListener('click',()=>{
            if (busy || !mayLeaveTransfer()) return;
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
            resetSearch();
            renderGrid();
            renderDetail(order.id);
        });

        function transferForm(table,order,container) {
            if (busy || stale) {
                say('انتظر تحديث بيانات الطاولة قبل النقل.');
                return;
            }

            const old = container.querySelector('.t4032-transfer');

            if (old) {
                old.remove();
                say('');
                load(true);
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

            const cancel=button('تراجع',()=>{
                if (busy) return;
                form.remove();
                say('');
                load(true);
            });
            form.append(destination,reason,label,submit,cancel);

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
                    activeOrderId = order.id;
                    detailSnapshot = null;
                    resetSearch();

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

            const scroll=container.querySelector('.t4032-scroll');
            scroll.prepend(form);
            scroll.scrollTop=0;
            destination.focus();
        }

        async function closeTable(table) {

            if (busy || stale || !table.close_url || !mayLeaveTransfer()) return;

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

            if (!mayLeaveTransfer()) return;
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


        async function readSingleAccount(table,updateGrid=true) {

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

            if (updateGrid) tables = tables.map(t=>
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

            detailSnapshot=null;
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

            if (busy || !mayLeaveTransfer()) return;
            busy=true;

            let frame=null;
            const abort=new AbortController();
            const timer=setTimeout(()=>abort.abort(),12000);

            say('جاري تجهيز الكشف...');

            try {

                const width=paper.querySelector('[data-bill-width]').value==='58'?58:80;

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


        function icon(name) {
            const paths = {
                more:'M5 12h.1M12 12h.1M19 12h.1',
                down:'M6 9l6 6 6-6',
                open:'M14 5l-7 7 7 7',
                print:'M6 9V3h12v6 M6 17H3V9h18v8h-3M6 14h12v7H6zM17 11.5h1',
                move:'M3 7h18l-4-4M21 17H3l4 4'
            };
            const svg = document.createElementNS('http://www.w3.org/2000/svg','svg');
            const path = document.createElementNS(svg.namespaceURI,'path');
            svg.setAttribute('viewBox','0 0 24 24');
            svg.setAttribute('aria-hidden','true');
            path.setAttribute('d',paths[name]);
            path.setAttribute('stroke','currentColor');
            path.setAttribute('fill','none');
            path.setAttribute('stroke-linecap','round');
            path.setAttribute('stroke-width',name==='more' ? '4' : '1.8');
            svg.append(path);
            return svg;
        }

        function selectedOrder(table, requestedId) {
            return table.orders.find(o=>o.id===requestedId)
                || table.orders.find(o=>o.due_cents>0)
                || table.orders[0];
        }

        function sameBill(a,b) {
            return !!a && !!b && a.id===b.id && a.status===b.status
                && a.total_cents===b.total_cents && a.paid_cents===b.paid_cents
                && a.due_cents===b.due_cents && a.amend_url===b.amend_url;
        }

        // The server distinguishes a whole queued cancellation from a served return.
        function editMode(table,order,item) {
            if (!order?.amend_url || !Number.isSafeInteger(item.order_item_id)
                || item.quantity<=0 || item.total_cents<=0 || item.is_complimentary
                || item.discount_cents>0 || order.has_hospitality_items || isReview(table)) return null;
            const options=order.return;
            if (options && !options.blocked && options.url
                && Math.round(options.total*100)===order.total_cents
                && Math.round(options.paid*100)===order.paid_cents) return 'prepared';
            if (!options && order.can_cancel_line && item.queued && order.status==='confirmed'
                && order.paid_cents===0 && order.items.length>1) return 'queued';
            return null;
        }

        function estimateChange(order,item,quantity) {
            const round = n=>Math.round((n+Number.EPSILON)*100)/100;
            const line = item.total_cents/100;
            const reduction = round(line-round(line*quantity/item.quantity));
            const total = round(order.total_cents/100-reduction);
            const refund = round(Math.max(0,order.paid_cents/100-total));
            return {reduction,total,refund};
        }

        function pendingWork(order) {
            if (order.append_url && window.tishDraftSummaryV97?.(order.append_url)) return true;
            try {
                const path = order.append_url ? new URL(order.append_url,location.href).pathname
                    : '/restaurant/pos/orders/'+order.id+'/append-item';
                return !!sessionStorage.getItem('tish-hospitality-v1:'+path);
            } catch (_) { return true; }
        }

        function editLine(table,order,item,trigger) {
            if (busy || refreshing || stale || inlineEditor || detail.querySelector('.t4032-transfer')) {
                say('أكمل العملية الحالية أو حدّث الحساب قبل التعديل.');
                return;
            }
            if (table.orders.some(pendingWork)) {
                say('احفظ الإضافات أو عالج العملية المعلقة أولًا.');
                return;
            }
            const mode=editMode(table,order,item);
            if (!mode) return;
            const queued=mode==='queued';
            const endpoint=new URL(queued ? order.amend_url : order.return.url,location.href);
            if (endpoint.origin!==location.origin) return;
            const form=modal.querySelector('[data-line-editor]').content.firstElementChild.cloneNode(true);
            const {quantity,reason,approved,refunded}=form.elements;
            const submit=form.querySelector('[type=submit]');
            const abort=form.querySelector('[data-abort]');
            const problem=form.querySelector('[role=alert]');
            const presets=form.querySelectorAll('.t4032-presets button');
            const steps=form.querySelectorAll('[data-step]');
            const units=Number(item.quantity);
            const title=queued ? 'تأكيد إلغاء الصنف' : 'تأكيد التعديل';
            let preset='', attempt=null;
            quantity.max=String(units);
            quantity.value=queued ? '0' : String(units);
            quantity.readOnly=queued;
            form.querySelector('[data-note]').textContent=queued
                ? 'إلغاء السطر كاملًا قبل التحضير. ستتحدّث الفاتورة والمطبخ والمخزون.'
                : 'تبقى تكلفة التحضير مسجلة.'+(order.return.completes
                    ? ' سيكتمل الطلب عند الإرجاع وأي إضافة لاحقة تحتاج طلبًا جديدًا.' : '');
            const getReason=()=>reason.hidden ? preset : reason.value.trim();

            function sync(reset=false) {
                if (busy || attempt) return;
                if (reset) approved.checked=refunded.checked=false;
                const next=quantity.valueAsNumber;
                const valid=quantity.validity.valid && next>=0 && next<=units;
                const {reduction,total,refund}=estimateChange(order,item,valid ? next : units);
                steps.forEach(node=>node.disabled=queued || (node.dataset.step==='1' ? next>=units : next<=0));
                form.querySelector('[data-difference]').textContent='خصم '+money(reduction*100)+' · الإجمالي الجديد';
                form.querySelector('[data-result]').textContent=money(total*100);
                const box=form.querySelector('[data-refund]');
                box.hidden=refund<=0 || !order.return?.can_refund;
                box.querySelector('span').textContent='أؤكد إعادة '+money(refund*100)+' نقدًا للزبون';
                const warning=total<=0 || (next===0 && order.items.length===1)
                    ? 'إلغاء آخر صنف يتم من إدارة الطلب.'
                    : refund>0 && !order.return?.can_refund ? 'يلزم موظف مخوّل بردّ المبلغ.' : '';
                problem.textContent=warning;
                submit.textContent=title;
                submit.disabled=stale || !valid || reduction<=0 || !!warning || !approved.checked
                    || getReason().length<8 || (refund>0 && !refunded.checked);
            }

            steps.forEach(node=>node.addEventListener('click',()=>{
                quantity.value=String(Math.min(units,Math.max(0,
                    Math.round((Number(quantity.value)+Number(node.dataset.step))*1000)/1000)));
                sync(true);
            }));
            presets.forEach(node=>node.addEventListener('click',()=>{
                presets.forEach(other=>other.setAttribute('aria-pressed',String(other===node)));
                reason.hidden=!node.hasAttribute('data-custom');
                if (reason.hidden) reason.value='';
                preset=reason.hidden ? node.textContent : '';
                if (!reason.hidden) reason.focus();
                sync(true);
            }));
            form.addEventListener('input',e=>sync(e.target===quantity || e.target===reason));

            function finish() {
                inlineEditor=null;
                lockEditor(form,false);
                form.remove();
                trigger.setAttribute('aria-expanded','false');
                trigger.focus({preventScroll:true});
            }
            async function discard() {
                if (busy) return;
                if (attempt && !await window.tishPosAsk(
                    'لم تتأكد نتيجة الحفظ. هل تريد مغادرة التعديل ومراجعة الفاتورة قبل أي محاولة أخرى؟'
                )) return;
                if (!form.isConnected || busy) return;
                finish();
                say('');
                if (attempt || stale) {
                    detailSnapshot=null;
                    stale=true;
                    renderDetail();
                    load(true);
                }
            }

            abort.addEventListener('click',discard);
            form.addEventListener('submit',async event=>{
                event.preventDefault();
                if (busy || submit.disabled || !form.reportValidity() || (!attempt && stale)) return;
                const next=quantity.valueAsNumber;
                const {refund}=estimateChange(order,item,next);
                busy=true;
                submit.disabled=abort.disabled=true;
                submit.textContent='جارٍ التحقق…';
                problem.textContent='';
                const inputs=form.querySelectorAll('input,textarea,.t4032-presets button,[data-step]');
                inputs.forEach(n=>n.disabled=true);
                let saved=false, changed=false;
                try {
                    if (!attempt) {
                        const {table:live}=await readSingleAccount(table,false);
                        const current=live.orders.find(o=>o.id===order.id);
                        const line=current?.items?.find(i=>i.order_item_id===item.order_item_id);
                        if (!sameBill(order,current) || !line || line.quantity!==item.quantity
                            || line.total_cents!==item.total_cents || editMode(live,current,line)!==mode
                            || !!current.return?.completes!==!!order.return?.completes
                            || (refund>0 && !current.return?.can_refund) || live.orders.some(pendingWork)) {
                            changed=true;
                            throw Error('تغيّر الحساب أو حالة المطبخ. ارجع وحدّث الحساب قبل التعديل.');
                        }
                        attempt={
                            operation:'amend',amend_key:crypto.randomUUID(),
                            amend_item_id:item.order_item_id,expected_quantity:units,new_quantity:next,
                            expected_total:order.total_cents/100,amend_reason:getReason(),
                            amend_preparation:mode,amend_confirmed:approved.checked,
                            complete_order:!!order.return?.completes,expected_refund:refund,
                            refund_cash_confirmed:refund>0 && refunded.checked
                        };
                    }
                    // Retain this exact body and key until the server acknowledges the write.
                    submit.textContent='جارٍ الحفظ…';
                    const response=await fetch(endpoint.href,{
                        method:'POST',credentials:'same-origin',cache:'no-store',
                        headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                        body:JSON.stringify(attempt),signal:AbortSignal.timeout(20000)
                    });
                    const data=await response.json();
                    if (!response.ok || data.ok!==true) {
                        if (response.status>=400 && response.status<500) attempt=null;
                        throw Error(Object.values(data.errors||{}).flat()[0]||data.message||'تعذر تعديل الصنف.');
                    }
                    saved=true;
                } catch (error) {
                    if (!attempt) {
                        inputs.forEach(n=>n.disabled=false);
                        approved.checked=refunded.checked=false;
                    }
                    problem.textContent=attempt
                        ? 'لم تصل نتيجة الحفظ. أعد المحاولة بنفس العملية ولا تكرر ردّ المبلغ.' : error.message;
                } finally {
                    busy=false;
                    if (saved) {
                        finish();
                        detailSnapshot=null;
                        stale=true;
                        renderDetail();
                        refreshOrders();
                    } else {
                        abort.disabled=false;
                        submit.textContent=attempt ? 'إعادة المحاولة' : title;
                        submit.disabled=!attempt;
                        if (changed) stale=true;
                        if (!attempt) {
                            const message=problem.textContent;
                            sync();
                            problem.textContent=message;
                        }
                    }
                }
            });
            inlineEditor={form,discard};
            trigger.after(form);
            say('');
            lockEditor(form,true);
            trigger.setAttribute('aria-expanded','true');
            sync();
            trigger.parentNode.scrollIntoView({block:'nearest'});
        }


        function renderItems(table,order,scroll) {
            const header=element('div',undefined,'t4032-line-top t4032-cols');
            const editable=order.items.some(item=>editMode(table,order,item));
            header.append(element('span',editable ? 'الصنف · اضغط للتعديل' : order.amend_url ? 'الصنف · اضغط للمتابعة' : 'الأصناف'),element('span','المجموع'));
            scroll.append(header);
            for (const item of order.items) {
                const row=element('div',undefined,'t4034-item');
                const mode=editMode(table,order,item);
                let line;
                if (mode) {
                    line=button('',()=>editLine(table,order,item,line),'t4032-line');
                } else if (order.amend_url && Number.isSafeInteger(item.order_item_id)) {
                    // Keep direct access to the authorized full form and its history.
                    line=action('',order.amend_url.split('#')[0]+'#tish-amend-'+item.order_item_id);
                    line.className='t4032-line';
                    line.title='متابعة الصنف في تفاصيل الطلب';
                } else {
                    line=element('div',undefined,'t4032-line');
                }
                line.dataset.lineId=item.order_item_id;
                const name=element('span',item.name,'t4032-name');
                const info=[item.variant_name,...(item.modifiers||[]),item.is_complimentary?'ضيافة':''].filter(Boolean);
                if (info.length) name.append(element('small',info.join(' + ')));
                const price=element('bdi',money(item.total_cents));
                price.dir='ltr';
                line.append(element('bdi',String(item.quantity),'t4032-qty'),name,price);
                if (mode) {
                    line.setAttribute('aria-expanded','false');
                    line.append(icon('down'));
                } else if (line.tagName==='A') {
                    line.append(icon('open'));
                }
                row.append(line);
                scroll.append(row);
            }
        }

        function renderDetail(transferOrderId = null) {
            if (inlineEditor) return;
            const table=tables.find(t=>t.id===selected);
            if (detail.contains(paper)) {
                paper.hidden=true;
                modal.append(paper);
            }
            detail.replaceChildren();
            body.classList.toggle('has-table',Boolean(table));
            detail.hidden=listButton.hidden=!table;
            if (!table) return;

            const order=selectedOrder(table,transferOrderId ?? activeOrderId);
            activeOrderId=order?.id ?? null;
            const multi=table.orders.length>1;
            const snapshot=detailSnapshot?.table;
            const saved=snapshot?.id===table.id && snapshot.session_id===table.session_id
                ? snapshot.orders.find(o=>o.id===order?.id) : null;
            const full=sameBill(order,saved) ? saved : null;
            const title=element('div',undefined,'t4032-title');
            const info=element('div');
            const heading=element('h3',table.name);
            const kitchen={queued:'بانتظار التحضير',preparing:'قيد التحضير',ready:'جاهز',
                served:'تم التقديم',completed:'مكتمل',cancelled:'ملغى'};
            const stages=(order?.kitchen_statuses||[]).map(key=>kitchen[key]).filter(Boolean);
            heading.append(element('span',!isReview(table) && stages.length ? stages.join('، ') : state(table),'t4032-tag'));
            info.append(heading);
            if (table.occupied) {
                const sub=element('small');
                if (!multi && order) sub.append(element('bdi',order.number),' · ');
                sub.append('الضيوف '+table.guests+(table.group_name?' · '+table.group_name:''));
                info.append(sub);
            }
            title.append(info);
            detail.append(title);
            const start=button(table.occupied?'+ طلب مستقل':'+ بدء طلب',()=>returnToPicker(table),
                table.occupied?'':'primary');
            start.disabled=stale || busy;
            const canStart=modal.dataset.canStart==='1';
            if (!table.occupied) {
                if (canStart) title.append(start);
                return;
            }

            if (multi) {
                const tabs=element('div',undefined,'t4032-tabs');
                tabs.setAttribute('role','group');
                tabs.setAttribute('aria-label','طلبات الطاولة');
                for (const entry of table.orders) {
                    const tab=button('',()=>{
                        if (busy || !mayLeaveTransfer()) return;
                        activeOrderId=entry.id;
                        renderDetail();
                    });
                    tab.append(element('bdi',entry.number),' · '+money(entry.due_cents));
                    tab.setAttribute('aria-pressed',String(order===entry));
                    tabs.append(tab);
                }
                detail.append(tabs);
                tabs.querySelector('[aria-pressed=true]').scrollIntoView({block:'nearest',inline:'nearest'});
            }

            const row=element('article',undefined,'t4032-order');
            const scroll=element('div',undefined,'t4032-scroll');
            const dock=element('div',undefined,'t4032-dock');
            const controls=element('div',undefined,'t4032-actions');
            const more=element('div',undefined,'t4032-options');
            const secondary=element('div',undefined,'t4032-actions');
            row.append(scroll,dock);
            detail.append(row);

            const balances=element('div',undefined,'t4032-balances');
            for (const [label,value] of [
                ['الإجمالي',table.total_cents],['المدفوع',table.paid_cents],
                [table.settlement_enabled?'المتبقي المالي':'المتبقي',table.due_cents],
                ...(table.settlement_enabled ? [['الآجل المعتمد',table.approved_credit_cents],
                    ['غير المسوّى',table.unsettled_cents]] : [])
            ]) {
                const amount=element('span',label+' ');
                amount.append(element('bdi',money(value)));
                balances.append(amount);
            }
            const simple=order && !multi && !isReview(table) && !table.paid_cents
                && !table.approved_credit_cents && order.collect_url && order.due_cents===table.due_cents
                && order.total_cents===table.total_cents && table.total_cents===table.due_cents
                && (!table.settlement_enabled || table.unsettled_cents===table.due_cents);
            (simple ? more : dock).append(balances);
            if (order) {
                const status={draft:'مسودة',confirmed:'مؤكد',completed:'مكتمل',cancelled:'ملغى'};
                const meta=element('div',undefined,'t4032-balances');
                meta.append(element('bdi',order.number),element('span',status[order.status]||order.status));
                if (order.invoice_number) meta.append(element('bdi',order.invoice_number));
                if (multi) meta.append(element('span','إجمالي الطلب '+money(order.total_cents)),
                    element('span','المدفوع '+money(order.paid_cents)));
                if (order.approved_credit_cents>0) meta.append(element('span','آجل معتمد '+money(order.approved_credit_cents)));
                more.append(meta);
                if (order.details_url) secondary.append(action('الطلب والمدفوعات',order.details_url));
                if (order.amend_url) secondary.append(action('تعديل الأصناف والمتابعة',order.amend_url));
                if (order.settlement_url && !stale) {
                    const settlement=action('تسجيل على حساب عميل',order.settlement_url);
                    settlement.target='_blank';
                    settlement.rel='noopener noreferrer';
                    secondary.append(settlement);
                }
                if (order.collect_url) {
                    const collect=element('button',multi?'تحصيل الطلب':'تحصيل','primary');
                    collect.type='button';
                    collect.append(element('bdi',money(order.due_cents)));
                    collect.dataset.tishTransfer=order.collect_url;
                    collect.dataset.location=String(locationId);
                    collect.disabled=stale;
                    controls.append(collect);
                }
                if (full?.append_url && !isReview(table)) {
                    const append=element('button','+ إضافة صنف');
                    append.type='button';
                    append.dataset.tishAppendUrl=full.append_url;
                    append.disabled=stale || busy;
                    title.append(append);
                }
                if (full?.unified_edit_url && !isReview(table) && typeof window.tishOpenOrderInCart==='function') {
                    const cart=button('تعديل في السلة',async()=>{
                        if (busy || stale || !mayLeaveTransfer()) return;
                        if (table.orders.some(pendingWork)) {
                            say('احفظ الإضافات أو عالج العملية المعلقة أولًا.');
                            return;
                        }
                        busy=true;
                        try {
                            if (await window.tishOpenOrderInCart(full.unified_edit_url,order.id,
                                {id:table.id,name:table.name})) modal.close();
                        } catch (error) {
                            say(error.message || 'تعذر فتح الطلب في السلة.');
                        } finally {
                            busy=false;
                        }
                    });
                    cart.disabled=stale || busy;
                    secondary.append(cart);
                }
            }
            if (canStart) secondary.append(start);
            if (table.account_url) {
                const print=button(multi?'كشف الطاولة':'طباعة',()=>printFreshAccount(table));
                print.prepend(icon('print'));
                print.disabled=busy;
                controls.append(print);
                paper.hidden=false;
                more.append(paper);
            }
            if (transferPicker && order?.transfer_url) {
                const transfer=button('نقل',()=>transferForm(table,order,row));
                transfer.prepend(icon('move'));
                transfer.disabled=stale;
                controls.append(transfer);
            }
            if (table.close_url) {
                const close=button('إخلاء الطاولة',()=>closeTable(table));
                close.disabled=stale || busy;
                (order?.collect_url?secondary:controls).append(close);
            } else {
                more.append(element('small','الإخلاء بعد إكمال الطلبات وتسوية الحساب وبالصلاحية المطلوبة.'));
            }
            more.append(secondary);
            more.hidden=true;
            scroll.append(more);
            const menu=button('المزيد',()=>{
                more.hidden=!more.hidden;
                menu.setAttribute('aria-expanded',String(!more.hidden));
                if (!more.hidden) scroll.scrollTop=0;
            });
            menu.prepend(icon('more'));
            menu.setAttribute('aria-expanded','false');
            controls.append(menu);
            dock.append(controls);

            if (isReview(table)) scroll.append(element('p','توجد بيانات حساب أو دفعة تحتاج مراجعة.'));
            if (!order) {
                scroll.append(element('p','لا توجد طلبات مسجلة في الجلسة.'));
            } else if (full && Array.isArray(full.items)) {
                if (full.return?.blocked) scroll.append(element('p',full.return.blocked));
                renderItems(table,full,scroll);
            } else if (full || !table.account_url) {
                scroll.append(element('p','تفاصيل الأصناف غير متاحة بالصلاحية الحالية.'));
            } else if (!busy && !stale) {
                scroll.append(button('عرض الأصناف',()=>readItemDetails(table)));
            }
            if (transferPicker && order?.transfer_url && order.id===transferOrderId) {
                transferForm(table,order,row);
            }
        }


        async function load(force=false,prefetch=false) {

            if (
                refreshing || busy || inlineEditor
                || (!modal.open && !prefetch)
            ) return;

            refreshing = true;

            try {

                const data = await freshFeed();

                if (Number(data.location_id)!==locationId) {
                    throw new Error('رد الفرع غير مطابق.');
                }

                tables = data.tables;
                const recovered = stale;
                stale = false;

                const signature = JSON.stringify(tables);

                const editing = !!detail.querySelector('.t4032-transfer');

                if (force || recovered || signature!==lastSignature) {

                    if (!tables.some(t=>t.id===selected)) {
                        selected = null;
                    }

                    renderGrid();

                    // Never replace an open transfer form
                    // during automatic polling.

                    const activeTable = tables.find(t=>t.id===selected);
                    const activeSignature = JSON.stringify(activeTable);
                    // Changes to other tables shouldn't reset the order or refetch its lines.
                    if (!editing) lastSignature = signature;
                    if (!editing && (force || recovered || activeSignature!==lastDetailSignature)) {
                        lastDetailSignature = activeSignature;
                        renderDetail();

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

            activeOrderId=null;
            lastDetailSignature = '';
            detailSnapshot = null;
            lastSignature = '';
            stale = true;

            if (!modal.open) modal.showModal();

            say('');
            resetSearch();
            modal.querySelector('[data-return]').title=insidePicker ? 'العودة لاختيار الطاولة' : 'العودة للكاشير';
            detail.scrollTop = 0;
            modal.querySelector('.t4032-hall').scrollTop = 0;

            if (tables.length) {

                renderGrid();
                renderDetail();

                modal.querySelector('[data-updated]').textContent =
                    'آخر بيانات محفوظة — جاري التحقق...';

            } else {

                grid.replaceChildren();

                renderDetail();
                grid.append(element('p','جاري تحميل بيانات الصالة...'));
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


            if (inlineEditor) return true;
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

        modal.addEventListener('cancel',async event=>{
            if (busy || inlineEditor) event.preventDefault();
            if (inlineEditor && !busy && await window.tishPosAsk('هل تريد الرجوع دون حفظ التعديل؟')) {
                await inlineEditor?.discard();
            }
        });

        window.addEventListener(
            'tish:order-popup-closed',
            ()=>load(true)
        );

        document.addEventListener('tish:account-refresh',()=>load(true));
        window.addEventListener('tish:order-collected',()=>load(true));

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
                ()=>{ selected=null; open(launch,false); },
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
                ()=>{ selected=null; open(launch,true); },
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

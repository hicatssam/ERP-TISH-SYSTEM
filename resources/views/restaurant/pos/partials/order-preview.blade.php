{{-- TISH-POS-ORDER-PREVIEW-V289 --}}
<style>
#tishPosOrderPreview{box-sizing:border-box;width:min(860px,calc(100vw - 24px));max-height:min(90dvh,900px);padding:0;border:1px solid #d8dce2;border-radius:18px;background:var(--rb-surface,#fff);color:var(--rb-text,#17202a);box-shadow:0 18px 80px #0005;overflow:hidden;direction:rtl}
#tishPosOrderPreview::backdrop{background:#11182799}
#tishPosOrderPreview:not([open]){display:none!important}
#tishPosOrderPreview[open]{display:flex;flex-direction:column}
#tishPosOrderPreview *{box-sizing:border-box}
#tishPosOrderPreview .topv-bar,#tishPosOrderPreview .topv-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 18px;background:var(--rb-surface,#fff);border-bottom:1px solid var(--rb-border,#e5e7eb);flex:none}
#tishPosOrderPreview .topv-footer{border-top:1px solid var(--rb-border,#e5e7eb);border-bottom:0;flex-wrap:wrap}
#tishPosOrderPreview .topv-body{overflow:auto;overscroll-behavior:contain;padding:18px;min-height:0}
#tishPosOrderPreview .topv-btn{border:1px solid var(--rb-border,#d8dce2);border-radius:9px;padding:9px 14px;font:inherit;font-weight:700;background:transparent;color:inherit;text-decoration:none;cursor:pointer}
#tishPosOrderPreview .topv-primary{background:#98143c;color:white;border-color:#98143c}
#tishPosOrderPreview h2{font-size:1.2rem;margin:3px 0}#tishPosOrderPreview h3{font-size:.95rem;margin:18px 0 9px}
#tishPosOrderPreview .topv-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
#tishPosOrderPreview .topv-status{display:flex;gap:6px;flex-wrap:wrap}
#tishPosOrderPreview .topv-status span{border:1px solid var(--rb-border,#d8dce2);border-radius:20px;padding:5px 10px;font-size:.78rem;font-weight:700}
#tishPosOrderPreview .topv-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin-top:12px}
#tishPosOrderPreview .topv-meta>div,#tishPosOrderPreview .topv-note{border:1px solid var(--rb-border,#e5e7eb);border-radius:10px;padding:10px;overflow-wrap:anywhere}
#tishPosOrderPreview .topv-note{margin-top:10px;white-space:pre-wrap}
#tishPosOrderPreview small{display:block;opacity:.8;font-size:.76rem;line-height:1.6}
#tishPosOrderPreview .topv-table-wrap{overflow:auto;border:1px solid var(--rb-border,#e5e7eb);border-radius:10px}
#tishPosOrderPreview .topv-table{border-collapse:collapse;width:100%;font-size:.83rem}
#tishPosOrderPreview .topv-table th,#tishPosOrderPreview .topv-table td{padding:10px;text-align:start;border-bottom:1px solid var(--rb-border,#e5e7eb);vertical-align:top}
#tishPosOrderPreview .topv-table bdi{white-space:nowrap}
#tishPosOrderPreview .topv-table tr:last-child td{border-bottom:0}
#tishPosOrderPreview .topv-totals{margin:14px 0 0;margin-inline-start:auto;width:min(100%,360px);border:1px solid var(--rb-border,#e5e7eb);border-radius:10px;padding:12px}
#tishPosOrderPreview .topv-totals>div{display:flex;justify-content:space-between;gap:12px;padding:5px 0;font-size:.9rem}
#tishPosOrderPreview .topv-discount{color:#15803d;font-weight:700}
#tishPosOrderPreview .topv-final{font-size:1.08rem!important;border-top:1px solid var(--rb-border,#d8dce2);margin-top:5px;padding-top:10px!important}
@media(max-width:600px){#tishPosOrderPreview .topv-body{padding:12px}#tishPosOrderPreview .topv-bar,#tishPosOrderPreview .topv-footer{padding:10px 12px}#tishPosOrderPreview .topv-table th,#tishPosOrderPreview .topv-table td{padding:8px 6px}}

/* TISH-POS-PREVIEW-CENTER-V2891 */
html body dialog#tishPosOrderPreview[open] {
    position:fixed!important;
    inset:auto!important;
    top:50%!important;
    left:50%!important;
    right:auto!important;
    bottom:auto!important;
    margin:0!important;
    transform:translate(-50%,-50%)!important;
    width:min(860px,calc(100vw - 32px))!important;
    max-width:calc(100vw - 32px)!important;
    height:auto!important;
    max-height:calc(100vh - 32px)!important;
    max-height:calc(100dvh - 32px)!important;
    overflow:hidden!important;
    box-sizing:border-box!important;
}
#tishPosOrderPreview[open] .topv-body {
    flex:1 1 auto;
    min-height:0;
    overflow-y:auto;
    overscroll-behavior:contain;
}
@media(max-width:600px) {
    html body dialog#tishPosOrderPreview[open] {
        width:calc(100vw - 20px)!important;
        max-width:calc(100vw - 20px)!important;
        max-height:calc(100vh - 20px)!important;
        max-height:calc(100dvh - 20px)!important;
        border-radius:12px;
    }
}


/* TISH-POS-PREVIEW-ACTIONS-V2892 */
#tishPosOrderPreview .topv-actions{display:flex;flex-wrap:wrap;gap:8px;padding:12px 0;margin-bottom:8px;border-bottom:1px solid var(--rb-border,#e5e7eb);align-items:center}
#tishPosOrderPreview .topv-actions small{flex-basis:100%}
#tishPosOrderPreview .topv-btn:disabled{opacity:.55;cursor:wait}
#tishPosOrderPreview .topv-notice{padding:9px 18px;border-bottom:1px solid var(--rb-border,#e5e7eb);font-size:.85rem;overflow-wrap:anywhere}
#tishPosOrderPreview .topv-notice[hidden]{display:none}
#tishPosOrderPreview .topv-notice[data-error="1"]{color:#b42318}
html body dialog#tishPosOrderPreview[open].topv-managing{width:min(1180px,calc(100vw - 32px))!important;height:calc(100dvh - 32px)!important;max-height:calc(100dvh - 32px)!important}
#tishPosOrderPreview.topv-managing .topv-body{display:flex;flex-direction:column;gap:8px;padding:10px}
#tishPosOrderPreview .topv-frame{flex:1 1 auto;width:100%;min-height:0;border:1px solid var(--rb-border,#e5e7eb);border-radius:10px;background:white}
#tishPosOrderPreview .topv-manage-nav{display:flex;gap:8px;align-items:center;flex-wrap:wrap}


#tishPosOrderPreview .topv-followup-notes {
    margin-top: 12px;
    padding: 14px;
    border: 1px solid var(--rb-border,#ddd);
    border-radius: 12px;
}
#tishPosOrderPreview .topv-notes-list,
#tishPosOrderPreview .topv-note-form {
    display: grid;
    gap: 9px;
    margin-top: 12px;
}
#tishPosOrderPreview .topv-note-entry {
    padding: 10px;
    border: 1px solid var(--rb-border,#ddd);
    border-radius: 8px;
}
#tishPosOrderPreview .topv-note-entry small {
    display: block;
    opacity: .75;
}
#tishPosOrderPreview .topv-note-entry p {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    margin: 7px 0;
}
#tishPosOrderPreview .topv-note-form textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 10px;
    border: 1px solid var(--rb-border,#ddd);
    border-radius: 8px;
    font: inherit;
    color: inherit;
    background: transparent;
    resize: vertical;
}


/* TISH-POS-PREVIEW-ADDONS-V3 */

#tishPosOrderPreview .topv-addon-list {
    display:grid;
    gap:8px;
    margin-top:10px;
    padding:12px;
    background:rgba(136,19,55,.035);
    border:1px solid rgba(136,19,55,.14);
    border-inline-start:3px solid #881337;
    border-radius:8px;
    min-width:0;
}

#tishPosOrderPreview .topv-addon-heading {
    font-size:.85rem;
    color:#881337;
    margin-bottom:4px;
}

#tishPosOrderPreview .topv-addon-row,
#tishPosOrderPreview .topv-addon-subtotal {
    display:flex;
    justify-content:space-between;
    align-items:baseline;
    gap:10px;
    font-size:.8rem;
    line-height:1.6;
}

#tishPosOrderPreview .topv-addon-name {
    flex:1;
    min-width:0;
    white-space:normal;
    overflow-wrap:anywhere;
}

#tishPosOrderPreview .topv-addon-name bdi,
#tishPosOrderPreview .topv-addon-price {
    white-space:nowrap;
}

#tishPosOrderPreview .topv-addon-price {
    flex-shrink:0;
    font-weight:700;
}

#tishPosOrderPreview .topv-addon-subtotal {
    padding-top:8px;
    margin-top:4px;
    border-top:1px solid rgba(136,19,55,.14);
    font-weight:750;
    color:#881337;
}

#tishPosOrderPreview .topv-addon-hint {
    font-size:.72rem;
    opacity:.75;
}

#tishPosOrderPreview .topv-table td {
    vertical-align:top;
}

@media(max-width:600px) {

    #tishPosOrderPreview .topv-addon-list {
        padding:8px;
        gap:6px;
    }

    #tishPosOrderPreview .topv-addon-row {
        flex-wrap:wrap;
        gap:4px;
    }

}

/* TISH-ORDER-RECEIPT-V7 */

#tishPosOrderPreview .topv-table {
    width:100%;
    table-layout:auto;
}

#tishPosOrderPreview .tish-v7-main-row td {
    font-weight:750;
    background:rgba(136,19,55,.035);
    vertical-align:top;
}

#tishPosOrderPreview .tish-v7-addon-row td {
    font-size:.85rem;
    padding-block:10px;
    vertical-align:middle;
}

#tishPosOrderPreview .tish-v7-addon-row td:first-child {
    padding-inline-start:22px;
    white-space:normal;
    overflow-wrap:anywhere;
}

#tishPosOrderPreview .tish-v7-addon-row td:last-child {
    color:#881337;
    font-weight:700;
}

#tishPosOrderPreview .tish-v7-main-row bdi,
#tishPosOrderPreview .tish-v7-addon-row bdi {
    white-space:nowrap;
    font-variant-numeric:tabular-nums;
}

@media(max-width:600px) {
    #tishPosOrderPreview .tish-v7-addon-row td {
        font-size:.75rem;
        padding:8px 5px;
    }

    #tishPosOrderPreview .tish-v7-addon-row td:first-child {
        padding-inline-start:9px;
    }
}

</style>
<dialog id="tishPosOrderPreview" aria-labelledby="tishPosOrderPreviewTitle">
    <div class="topv-bar"><strong id="tishPosOrderPreviewTitle">تفاصيل الطلب</strong><button type="button" class="topv-btn" data-topv-close aria-label="إغلاق">✕</button></div>
    <div class="topv-notice" data-topv-notice role="status" hidden></div>
    <div class="topv-body" data-topv-body aria-live="polite"></div>
    <div class="topv-footer"><button type="button" class="topv-btn" data-topv-refresh>تحديث التفاصيل</button><a class="topv-btn" data-topv-full href="#" target="_blank" rel="noopener">فتح صفحة الطلب الكاملة</a><button type="button" class="topv-btn topv-primary" data-topv-close>إغلاق</button></div>
</dialog>
<script>
(function(){
    'use strict';
    const dialog=document.getElementById('tishPosOrderPreview');
    if(!dialog || typeof dialog.showModal!=='function' || dialog.dataset.bound) return;
    dialog.dataset.bound='1';
    const body=dialog.querySelector('[data-topv-body]');
    const full=dialog.querySelector('[data-topv-full]');
    const refresh=dialog.querySelector('[data-topv-refresh]');
    const route=new URL(@json(route('orders.show', ['order'=>'__TISH_ORDER__'], false)),location.origin);
    const parts=route.pathname.split('__TISH_ORDER__');
    if(parts.length!==2) return;
    let active=null, controller=null, trigger=null;
    function isOrderLink(url){
        if(url.origin!==location.origin || !url.pathname.startsWith(parts[0]) || !url.pathname.endsWith(parts[1]))return false;
        const key=url.pathname.slice(parts[0].length,parts[1].length ? -parts[1].length : undefined);
        return /^[A-Za-z0-9_-]+$/.test(key) && key!=='create';
    }

    // TISH-POS-FOLLOWUP-NOTES-V29127311
    const notesAllowed = @json(auth()->user()?->isAdmin() || auth()->user()?->can('restaurant_pos.orders.notes.create'));

    const notesRoute = @json(route(
        'restaurant.pos.orders.notes.index',
        ['order' => '__TISH_ORDER__'],
        false
    ));

    const notesCsrf = @json(csrf_token());
    const pendingNotes = new Map();

    function noteElement(tag, text, className) {
        const element = document.createElement(tag);
        if (text !== undefined) element.textContent = text;
        if (className) element.className = className;
        return element;
    }

    async function mountFollowupNotes(url, signal) {
        if (!notesAllowed || signal.aborted || !dialog.open) return;

        const key = url.pathname.slice(
            parts[0].length,
            parts[1].length ? -parts[1].length : undefined
        );

        const endpoint = new URL(
            notesRoute.replace('__TISH_ORDER__', encodeURIComponent(key)),
            location.origin
        );

        if (endpoint.origin !== location.origin) return;

        const panel = noteElement('section', undefined, 'topv-followup-notes');
        panel.append(noteElement('strong', 'ملاحظات الطلب'));
        body.appendChild(panel);

        const info = noteElement('p', 'جار تحميل الملاحظات...');
        panel.appendChild(info);

        try {
            const response = await fetch(endpoint.href, {
                signal,
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {Accept: 'application/json'}
            });

            if (!response.ok) throw new Error('HTTP ' + response.status);

            const data = await response.json();

            if (signal.aborted || !panel.isConnected) return;

            info.remove();

            const list = noteElement('div', undefined, 'topv-notes-list');

            function drawNotes(notes) {
                list.replaceChildren();

                if (!notes.length) {
                    list.append(noteElement('small', 'لا توجد ملاحظات سابقة.'));
                }

                notes.forEach(note => {
                    const entry = noteElement('div', undefined, 'topv-note-entry');

                    entry.append(
                        noteElement('strong', note.author_name),
                        noteElement('small', note.created_at || ''),
                        noteElement('p', note.body),
                        noteElement('small', note.print_on_invoice
                            ? 'تظهر على الفاتورة'
                            : 'ملاحظة داخلية')
                    );

                    list.appendChild(entry);
                });
            }

            let savedNotes = Array.isArray(data.notes) ? data.notes : [];

            drawNotes(savedNotes);
            panel.appendChild(list);

            if (!data.can_add) return;

            const form = noteElement('form', undefined, 'topv-note-form');

            const input = noteElement('textarea');
            input.placeholder = 'اكتب ملاحظة إضافية للطلب...';
            input.maxLength = 1000;
            input.rows = 3;
            input.required = true;
            input.setAttribute('aria-label', 'نص الملاحظة');

            const label = noteElement('label');
            const printable = noteElement('input');

            printable.type = 'checkbox';
            printable.disabled = !data.can_print;

            label.append(
                printable,
                document.createTextNode(' إظهار الملاحظة على الفاتورة الحرارية')
            );

            const save = noteElement(
                'button',
                'حفظ الملاحظة',
                'topv-btn topv-primary'
            );

            save.type = 'submit';

            const feedback = noteElement('small', '');
            feedback.setAttribute('role', 'status');

            form.append(input, label, save, feedback);
            panel.appendChild(form);

            form.addEventListener('submit', async event => {
                event.preventDefault();

                if (save.disabled || !input.value.trim()) return;

                const payload = {
                    body: input.value.trim(),
                    print_on_invoice: printable.checked
                };

                const signature = JSON.stringify(payload);
                const previous = pendingNotes.get(key);

                const token = previous?.signature === signature
                    ? previous.token
                    : crypto.randomUUID();

                pendingNotes.set(key, {signature, token});

                save.disabled = true;
                input.disabled = true;
                printable.disabled = true;

                feedback.textContent = 'جار حفظ الملاحظة...';

                try {
                    const result = await fetch(endpoint.href, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': notesCsrf
                        },
                        body: JSON.stringify({
                            ...payload,
                            request_token: token
                        })
                    });

                    const saved = await result.json();

                    if (!result.ok || !saved.note) {
                        throw new Error(
                            Object.values(saved.errors || {}).flat()[0]
                            || saved.message
                            || 'تعذر حفظ الملاحظة'
                        );
                    }

                    if (pendingNotes.get(key)?.token === token) {
                        pendingNotes.delete(key);
                    }

                    savedNotes = [
                        saved.note,
                        ...savedNotes.filter(n => n.id !== saved.note.id)
                    ];

                    drawNotes(savedNotes);
                    input.value = '';
                    printable.checked = false;
                    feedback.textContent = 'تم حفظ الملاحظة بنجاح.';

                } catch (error) {
                    feedback.textContent = error.message || 'تعذر الاتصال.';
                } finally {
                    save.disabled = false;
                    input.disabled = false;
                    printable.disabled = !data.can_print;
                }
            });

        } catch (error) {
            if (!signal.aborted) {
                info.textContent = 'تعذر تحميل الملاحظات. حدّث التفاصيل.';
            }
        }
    }


    function syncNativeRefundActions(){

        body.querySelector(
            '[data-topv-native-refunds]'
        )?.remove();

        if(!active || !dialog.open
            || dialog.classList.contains('topv-managing')){
            return;
        }

        const matching=[
            ...document.querySelectorAll(
                '#rbServerOrdersList [data-tir-payment]'
            )
        ].filter(button=>{

            try{

                const url=new URL(
                    button.dataset.tirSource,
                    location.origin
                );

                return url.origin===active.origin
                    && url.pathname===active.pathname;

            }catch(error){

                return false;

            }
        });

        if(!matching.length) return;

        const section=document.createElement('section');

        section.dataset.topvNativeRefunds='1';

        section.style.cssText=
            'padding:14px;margin:12px 0;'
            +'border:1px solid #a3124033;'
            +'border-radius:10px';

        const heading=document.createElement('strong');

        heading.textContent='استرداد الدفعات';

        section.append(heading);

        matching.forEach(button=>{

            const entry=button.closest('.tir-entry');

            if(entry){
                section.append(entry.cloneNode(true));
            }else{
                section.append(button.cloneNode(true));
            }

        });

        body.append(section);
    }

    const refundList=document.getElementById(
        'rbServerOrdersList'
    );

    if(refundList){

        new MutationObserver(()=>{

            if(dialog.open){
                syncNativeRefundActions();
            }

        }).observe(refundList,{
            childList:true,
            subtree:true
        });
    }

    document.addEventListener(
        'tish:refund-confirmed',
        ()=>{

            if(dialog.open
                && !dialog.classList.contains('topv-managing')){
                load();
            }

        }
    );

    async function load(){
        if(!active || !dialog.open)return;
        controller?.abort();
        const request=new AbortController();
        controller=request;
        const url=new URL(active.href);
        url.searchParams.set('pos_preview','1');
        body.textContent='جار تحميل تفاصيل الطلب...';
        body.setAttribute('aria-busy','true');
        refresh.disabled=true;
        try{
            const response=await fetch(url.href,{signal:request.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html'}});
            if(!response.ok)throw new Error('HTTP '+response.status);
            const doc=new DOMParser().parseFromString(await response.text(),'text/html');
            const content=doc.querySelector('[data-tish-order-preview]');
            if(!content)throw new Error('Preview unavailable');
            if(request.signal.aborted || !dialog.open)return;
            body.replaceChildren(document.importNode(content,true));

            syncNativeRefundActions();
            void mountFollowupNotes(url, request.signal);
            body.scrollTop=0;
        }catch(error){
            if(request.signal.aborted || !dialog.open)return;
            body.textContent='تعذر تحميل تفاصيل الطلب. جرّب تحديث التفاصيل أو افتح صفحة الطلب الكاملة.';
        }finally{
            if(controller===request){body.removeAttribute('aria-busy');refresh.disabled=false;}
        }
    }
    document.addEventListener('click',function(e){
        if(e.defaultPrevented||e.button!==0||e.ctrlKey||e.metaKey||e.altKey||e.shiftKey||dialog.contains(e.target))return;
        
        // TISH-REFUND-ROUTING-V291274382
        if(e.target.closest(
            // Unpaid orders open in the cart instead of this window.
            '[data-tir-payment],[data-tish-pos-refund],[data-unified-edit-url]'
        )) return;

        const link=e.target.closest('a[href]');
        if(!link||link.hasAttribute('download'))return;
        let url;
        try{url=new URL(link.href,location.href);}catch(_){return;}
        if(!isOrderLink(url))return;
        e.preventDefault();
        e.stopImmediatePropagation();
        trigger=link;
        active=url;
        full.href=url.href;
        // Keep the preview available in the cashier's native fullscreen mode.
        if(!dialog.open){
            const parent=document.fullscreenElement || document.body;
            if(dialog.parentNode!==parent)parent.appendChild(dialog);
            dialog.showModal();
        }
        load();
    },true);

    // TISH-POS-PREVIEW-ACTIONS-V2892
    const notice=dialog.querySelector('[data-topv-notice]');
    let statusBusy=false;
    function message(value,error=false){
        notice.textContent=value||'';
        notice.hidden=!value;
        notice.dataset.error=error?'1':'0';
    }
    function leaveManagement(){
        dialog.classList.remove('topv-managing');
        refresh.disabled=false;
    }
    function manage(url){
        if(statusBusy)return;
        const dest=new URL(url,location.href);
        if(dest.origin!==location.origin)return;
        controller?.abort();
        controller=null;
        dialog.classList.add('topv-managing');
        message('استخدم نموذج النظام الأصلي، ثم ارجع للتفاصيل بعد الحفظ. إذا لم تظهر الصفحة افتحها في تبويب منفصل.');
        refresh.disabled=true;
        const nav=document.createElement('div');
        nav.className='topv-manage-nav';
        const back=document.createElement('button');
        back.type='button';back.className='topv-btn';back.textContent='العودة لتفاصيل الطلب';
        back.addEventListener('click',async()=>{
            if(!await window.tishPosAsk('العودة للتفاصيل؟ تأكد من حفظ أي تغييرات أولًا.'))return;
            if(!nav.isConnected)return;
            leaveManagement();message('');load();
        });
        const fallback=document.createElement('a');
        fallback.className='topv-btn';fallback.href=dest.href;fallback.target='_blank';fallback.rel='noopener';fallback.textContent='فتح النموذج في تبويب منفصل';
        nav.append(back,fallback);
        const frame=document.createElement('iframe');
        frame.className='topv-frame';frame.title='نموذج إدارة الطلب';frame.src=dest.href;
        body.removeAttribute('aria-busy');
        body.replaceChildren(nav,frame);
    }
    dialog.addEventListener('click',async e=>{
        const management=e.target.closest('[data-topv-manage]');
        
        if(management){

            e.preventDefault();

            if(/استرداد|استرجاع/.test(
                management.textContent.trim()
            )){

                syncNativeRefundActions();

                const section=body.querySelector(
                    '[data-topv-native-refunds]'
                );

                const buttons=section
                    ? section.querySelectorAll('[data-tir-payment]')
                    : [];

                if(buttons.length===1){

                    buttons[0].click();

                }else if(buttons.length>1){

                    section.scrollIntoView({
                        block:'nearest',
                        behavior:'smooth'
                    });

                    message('اختر الدفعة المراد استردادها.');

                }else{

                    message(
                        'لا توجد دفعة متاحة للاسترداد ضمن الطلبات المعروضة.',
                        true
                    );
                }

                return;
            }

            manage(management.dataset.topvManage);

            return;
        }

        const button=e.target.closest('[data-topv-status]');
        if(!button || button.disabled || statusBusy)return;
        const action=button.dataset.topvStatus;
        if(!['confirm','complete','serve_complete'].includes(action))return;
        if(!await window.tishPosAsk('هل تريد تنفيذ العملية: '+button.textContent.trim()+'؟'))return;
        if(!button.isConnected || button.disabled || statusBusy)return;
        const dest=new URL(button.dataset.topvUrl,location.href);
        if(dest.origin!==location.origin)return;
        statusBusy=true;
        const controls=[...dialog.querySelectorAll('[data-topv-status],[data-topv-manage],[data-topv-close],[data-topv-refresh]')];
        controls.forEach(c=>c.disabled=true);
        message('جار تنفيذ العملية...');
        try{
            const response=await fetch(dest.href,{method:'POST',credentials:'same-origin',
                headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':button.dataset.topvToken},
                body:JSON.stringify({action})});
            const data=await response.json();
            if(!response.ok || data.ok!==true)throw new Error(Object.values(data.errors||{}).flat()[0]||data.message||'تعذر تنفيذ العملية.');
            message('تم تحديث حالة الطلب بنجاح.');
            await load();
        }catch(error){
            message((error.message||'تعذر الاتصال.')+' حدّث التفاصيل وتحقق من الحالة قبل إعادة المحاولة.',true);
            // Keep action controls locked until a fresh read; avoid blind retry.
            button.disabled=true;
        }finally{
            statusBusy=false;
            dialog.querySelectorAll('[data-topv-close],[data-topv-refresh]').forEach(c=>c.disabled=false);
        }
    });
    dialog.addEventListener('cancel',e=>{if(statusBusy)e.preventDefault();});
    dialog.addEventListener('close',()=>{leaveManagement();message('');});

    dialog.querySelectorAll('[data-topv-close]').forEach(btn=>btn.addEventListener('click',()=>dialog.close()));
    refresh.addEventListener('click',load);
    dialog.addEventListener('close',()=>{
        controller?.abort();
        controller=null;
        active=null;
        refresh.disabled=false;
        body.removeAttribute('aria-busy');
        body.replaceChildren();
        if(trigger?.isConnected)trigger.focus({preventScroll:true});
        trigger=null;
    });
})();
</script>
